<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('entities')) {
            Schema::create('entities', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('legal_name')->nullable();
                $table->string('code', 16)->unique();
                $table->string('country_code', 4)->default('LK'); // LK, AU
                $table->string('country_name')->default('Sri Lanka');
                $table->string('currency', 8)->default('LKR');
                $table->string('timezone')->default('Asia/Colombo');
                $table->string('pay_frequency')->default('monthly'); // monthly, fortnightly, weekly
                $table->string('tax_id')->nullable();
                $table->string('address')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('cost_centres')) {
            Schema::create('cost_centres', function (Blueprint $table) {
                $table->id();
                $table->string('code', 16)->unique(); // 100..900
                $table->string('name');
                $table->text('description')->nullable();
                $table->string('classification')->default('Indirect'); // Direct, Indirect
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('clients')) {
            Schema::create('clients', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('code', 32)->nullable()->unique();
                $table->string('country_code', 4)->default('AU');
                $table->string('state_region')->nullable();
                $table->string('timezone')->default('Australia/Melbourne');
                $table->string('industry')->nullable();
                $table->string('primary_contact_name')->nullable();
                $table->string('primary_contact_email')->nullable();
                $table->string('primary_contact_phone')->nullable();
                $table->boolean('share_lateness_history')->default(false);
                $table->string('status')->default('Active'); // Active, Paused, Ended
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('placements')) {
            Schema::create('placements', function (Blueprint $table) {
                $table->id();
                $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
                $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
                $table->string('role_at_client')->nullable();
                $table->string('client_manager_name')->nullable();
                $table->string('client_manager_email')->nullable();
                $table->string('client_country_code', 4)->default('AU');
                $table->string('client_timezone')->default('Australia/Melbourne');
                $table->json('working_days')->nullable(); // ["Mon","Tue","Wed","Thu","Fri"]
                $table->time('shift_start')->default('09:00');
                $table->time('shift_end')->default('17:00');
                $table->boolean('is_flexible')->default(false);
                $table->string('core_hours')->nullable();
                $table->date('start_date')->nullable();
                $table->date('end_date')->nullable();
                $table->string('status')->default('Active'); // Active, Pending Client, Ended
                $table->boolean('is_primary')->default(true);
                $table->boolean('is_billable')->default(true);
                $table->decimal('hourly_bill_rate', 12, 2)->nullable();
                $table->string('bill_currency', 8)->default('AUD');
                $table->foreignId('cost_centre_id')->nullable()->constrained('cost_centres')->nullOnDelete();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('audit_logs')) {
            Schema::create('audit_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('module', 64);
                $table->string('action', 64); // created, updated, deleted, viewed_sensitive, approved, rejected, signed, exported
                $table->string('auditable_type')->nullable();
                $table->unsignedBigInteger('auditable_id')->nullable();
                $table->string('field_name')->nullable();
                $table->json('old_values')->nullable();
                $table->json('new_values')->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->timestamps();

                $table->index(['module', 'created_at']);
                $table->index(['auditable_type', 'auditable_id']);
            });
        }

        if (!Schema::hasTable('snoozed_alerts')) {
            Schema::create('snoozed_alerts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('alert_key', 191);
                $table->string('category', 64)->nullable();
                $table->string('reason')->nullable();
                $table->timestamp('snoozed_until');
                $table->timestamps();

                $table->unique(['user_id', 'alert_key']);
            });
        }

        if (!Schema::hasTable('announcements')) {
            Schema::create('announcements', function (Blueprint $table) {
                $table->id();
                $table->string('title');
                $table->text('body');
                $table->string('audience')->default('All'); // All, Employees, Leads, LK, AU
                $table->foreignId('entity_id')->nullable()->constrained('entities')->nullOnDelete();
                $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('published_at')->nullable();
                $table->timestamp('expires_at')->nullable();
                $table->boolean('is_pinned')->default(false);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('announcements');
        Schema::dropIfExists('snoozed_alerts');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('placements');
        Schema::dropIfExists('clients');
        Schema::dropIfExists('cost_centres');
        Schema::dropIfExists('entities');
    }
};
