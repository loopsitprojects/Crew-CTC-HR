<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Shift patterns (per client, dual TZ, break rules, holiday calendar)
        if (!Schema::hasTable('shift_patterns')) {
            Schema::create('shift_patterns', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
                $table->string('timezone')->default('Australia/Melbourne');
                $table->json('working_days')->nullable(); // ["Mon","Tue","Wed","Thu","Fri"]
                $table->time('start_time')->default('09:00');
                $table->time('end_time')->default('17:00');
                $table->boolean('is_flexible')->default(false);
                $table->string('core_hours')->nullable();
                $table->decimal('daily_hours_target', 4, 2)->default(8);
                $table->string('shift_type', 24)->default('day'); // day, evening, night, split, on-call
                $table->boolean('break_paid')->default(false);
                $table->unsignedSmallInteger('break_minutes')->default(60);
                $table->unsignedTinyInteger('breaks_per_shift')->default(1);
                $table->decimal('min_hours_before_break', 4, 2)->default(4);
                $table->decimal('shift_allowance_amount', 10, 2)->default(0);
                $table->string('holiday_calendar', 16)->default('BOTH'); // LK, AU, BOTH
                $table->unsignedSmallInteger('grace_minutes')->default(5);
                $table->decimal('max_daily_hours', 4, 2)->default(12);
                $table->decimal('max_weekly_hours', 5, 2)->default(45);
                $table->decimal('min_rest_hours', 4, 2)->default(11);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        // Expand attendances for UTC, dual TZ, method, device, break, category, missed clock-out
        Schema::table('attendances', function (Blueprint $table) {
            $cols = [
                'placement_id' => fn () => $table->foreignId('placement_id')->nullable()->constrained('placements')->nullOnDelete(),
                'shift_pattern_id' => fn () => $table->foreignId('shift_pattern_id')->nullable()->constrained('shift_patterns')->nullOnDelete(),
                'clock_in_method' => fn () => $table->string('clock_in_method', 32)->default('web'), // web, mobile, biometric, manual
                'clock_in_device' => fn () => $table->string('clock_in_device')->nullable(),
                'clock_in_location' => fn () => $table->string('clock_in_location')->nullable(),
                'client_timezone' => fn () => $table->string('client_timezone')->nullable(),
                'employee_timezone' => fn () => $table->string('employee_timezone')->nullable(),
                'billing_date' => fn () => $table->date('billing_date')->nullable(),
                'time_category' => fn () => $table->string('time_category', 40)->default('client_work'), // client_work, client_ot, ctc_training, bench, leave, public_holiday
                'is_billable' => fn () => $table->boolean('is_billable')->default(true),
                'break_minutes' => fn () => $table->unsignedSmallInteger('break_minutes')->default(0),
                'is_edited' => fn () => $table->boolean('is_edited')->default(false),
                'missed_clock_out' => fn () => $table->boolean('missed_clock_out')->default(false),
                'auto_closed_at' => fn () => $table->timestamp('auto_closed_at')->nullable(),
                'manual_approval_status' => fn () => $table->string('manual_approval_status', 24)->nullable(), // pending, approved, rejected
            ];
            foreach ($cols as $name => $def) {
                if (!Schema::hasColumn('attendances', $name)) {
                    $def();
                }
            }
        });

        // Timesheets (weekly billing / monthly payroll, locking & adjustment flow)
        if (!Schema::hasTable('timesheets')) {
            Schema::create('timesheets', function (Blueprint $table) {
                $table->id();
                $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
                $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
                $table->string('period_type', 16)->default('monthly'); // weekly, monthly
                $table->date('period_start');
                $table->date('period_end');
                $table->decimal('total_hours', 6, 2)->default(0);
                $table->decimal('billable_hours', 6, 2)->default(0);
                $table->decimal('overtime_hours', 6, 2)->default(0);
                $table->decimal('internal_hours', 6, 2)->default(0);
                $table->decimal('bench_hours', 6, 2)->default(0);
                $table->string('status', 24)->default('Draft'); // Draft, Submitted, Approved, Locked
                $table->foreignId('approved_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('submitted_at')->nullable();
                $table->timestamp('approved_at')->nullable();
                $table->timestamp('locked_at')->nullable();
                $table->boolean('is_adjustment')->default(false);
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        // Expand overtime_records for pre-approval & billable flags
        if (Schema::hasTable('overtime_records')) {
            Schema::table('overtime_records', function (Blueprint $table) {
                if (!Schema::hasColumn('overtime_records', 'client_id')) {
                    $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
                }
                if (!Schema::hasColumn('overtime_records', 'is_billable')) {
                    $table->boolean('is_billable')->default(false);
                }
                if (!Schema::hasColumn('overtime_records', 'is_pre_approved')) {
                    $table->boolean('is_pre_approved')->default(false);
                }
                if (!Schema::hasColumn('overtime_records', 'client_approved')) {
                    $table->boolean('client_approved')->default(false);
                }
                if (!Schema::hasColumn('overtime_records', 'trigger_type')) {
                    $table->string('trigger_type', 32)->default('daily'); // daily, weekly, rest_day, public_holiday
                }
                if (!Schema::hasColumn('overtime_records', 'take_as_lieu')) {
                    $table->boolean('take_as_lieu')->default(false);
                }
            });
        }

        // Expand leave_requests for client link & approval timestamp
        if (Schema::hasTable('leave_requests')) {
            Schema::table('leave_requests', function (Blueprint $table) {
                if (!Schema::hasColumn('leave_requests', 'client_id')) {
                    $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
                }
                if (!Schema::hasColumn('leave_requests', 'approved_by_user_id')) {
                    $table->foreignId('approved_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                }
                if (!Schema::hasColumn('leave_requests', 'approved_at')) {
                    $table->timestamp('approved_at')->nullable();
                }
                if (!Schema::hasColumn('leave_requests', 'is_fdv_leave')) {
                    $table->boolean('is_fdv_leave')->default(false); // Hidden on payslips
                }
            });
        }

        // Ensure Parental (PL), Bereavement (BL), No-pay (NP) leave types exist
        $defaults = [
            ['code' => 'PARENTAL', 'name' => 'Parental Leave', 'days' => 10, 'description' => 'Parental leave (PL)'],
            ['code' => 'BEREAVEMENT', 'name' => 'Bereavement Leave', 'days' => 3, 'description' => 'Bereavement / compassionate leave (BL)'],
            ['code' => 'NO_PAY', 'name' => 'No-pay Leave', 'days' => 0, 'description' => 'Unpaid leave (NP)'],
        ];
        foreach ($defaults as $lt) {
            if (!DB::table('leave_types')->where('code', $lt['code'])->exists()) {
                DB::table('leave_types')->insert([
                    'name' => $lt['name'],
                    'code' => $lt['code'],
                    'days' => $lt['days'],
                    'description' => $lt['description'],
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        // Expand payrolls for multi-entity, director approval separation, variance, off-cycle
        if (Schema::hasTable('payrolls')) {
            Schema::table('payrolls', function (Blueprint $table) {
                $pCols = [
                    'entity_id' => fn () => $table->foreignId('entity_id')->nullable()->constrained('entities')->nullOnDelete(),
                    'currency' => fn () => $table->string('currency', 8)->default('LKR'),
                    'pay_frequency' => fn () => $table->string('pay_frequency', 24)->default('monthly'),
                    'run_type' => fn () => $table->string('run_type', 24)->default('regular'), // regular, final_pay, correction, bonus
                    'pay_date' => fn () => $table->date('pay_date')->nullable(),
                    'attendance_lock_date' => fn () => $table->date('attendance_lock_date')->nullable(),
                    'send_for_approval_by' => fn () => $table->date('send_for_approval_by')->nullable(),
                    'approved_by_user_id' => fn () => $table->foreignId('approved_by_user_id')->nullable()->constrained('users')->nullOnDelete(),
                    'approved_at' => fn () => $table->timestamp('approved_at')->nullable(),
                    'is_locked' => fn () => $table->boolean('is_locked')->default(false),
                    'variance_pct' => fn () => $table->decimal('variance_pct', 6, 2)->nullable(),
                    'variance_reason' => fn () => $table->text('variance_reason')->nullable(),
                    'employer_cost_total' => fn () => $table->decimal('employer_cost_total', 15, 2)->default(0),
                    'notes' => fn () => $table->text('notes')->nullable(),
                ];
                foreach ($pCols as $name => $def) {
                    if (!Schema::hasColumn('payrolls', $name)) {
                        $def();
                    }
                }
            });
        }

        // Expand payslips for payment status, costing, variance
        if (Schema::hasTable('payslips')) {
            Schema::table('payslips', function (Blueprint $table) {
                $psCols = [
                    'cost_centre_id' => fn () => $table->foreignId('cost_centre_id')->nullable()->constrained('cost_centres')->nullOnDelete(),
                    'client_id' => fn () => $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete(),
                    'payment_status' => fn () => $table->string('payment_status', 24)->default('pending'), // pending, sent, paid, failed
                    'bank_changed_flag' => fn () => $table->boolean('bank_changed_flag')->default(false),
                    'variance_flag' => fn () => $table->boolean('variance_flag')->default(false),
                    'variance_reason' => fn () => $table->text('variance_reason')->nullable(),
                    'employer_cost' => fn () => $table->decimal('employer_cost', 15, 2)->default(0),
                    'published_at' => fn () => $table->timestamp('published_at')->nullable(),
                ];
                foreach ($psCols as $name => $def) {
                    if (!Schema::hasColumn('payslips', $name)) {
                        $def();
                    }
                }
            });
        }

        // Statutory remittances & returns (LK: EPF/ETF/APIT, AU: STP/Super/PAYG/EOY)
        if (!Schema::hasTable('statutory_returns')) {
            Schema::create('statutory_returns', function (Blueprint $table) {
                $table->id();
                $table->foreignId('entity_id')->nullable()->constrained('entities')->nullOnDelete();
                $table->foreignId('payroll_id')->nullable()->constrained('payrolls')->nullOnDelete();
                $table->string('country_code', 4)->default('LK');
                $table->string('return_type', 40); // EPF, ETF, APIT, APIT_ANNUAL, STP, SUPER, PAYG, EOY_FINAL
                $table->string('period_label');
                $table->date('due_date');
                $table->decimal('amount', 15, 2)->default(0);
                $table->string('currency', 8)->default('LKR');
                $table->string('status', 24)->default('due'); // due, paid, lodged
                $table->string('reference_number')->nullable();
                $table->timestamp('settled_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('statutory_returns');
        Schema::dropIfExists('timesheets');
        Schema::dropIfExists('shift_patterns');
    }
};
