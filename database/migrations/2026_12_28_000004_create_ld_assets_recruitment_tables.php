<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ==================== 7. L&D MODULE ====================
        if (!Schema::hasTable('courses')) {
            Schema::create('courses', function (Blueprint $table) {
                $table->id();
                $table->string('course_code', 32)->unique(); // CRS00001
                $table->string('title');
                $table->text('description')->nullable();
                $table->string('provider_type', 24)->default('Internal'); // Internal, External
                $table->string('provider_name')->nullable();
                $table->string('format', 40)->default('Online self-paced'); // Online self-paced, Live online, In person, Video + quiz
                $table->decimal('duration_hours', 5, 2)->default(1);
                $table->string('category', 40)->default('Compliance'); // Compliance, Role skill, Tool or software, Soft skill, Leadership
                $table->boolean('is_mandatory')->default(false);
                $table->string('applies_to', 32)->default('everyone'); // everyone, employees, contractors, role, client, entity
                $table->string('applies_to_value')->nullable();
                $table->string('recurrence', 24)->default('yearly'); // one_off, yearly, biennial
                $table->unsignedSmallInteger('requirement_year')->nullable();
                $table->string('content_url')->nullable();
                $table->string('content_file_path')->nullable();
                $table->unsignedTinyInteger('quiz_pass_mark')->nullable();
                $table->decimal('cost', 12, 2)->default(0);
                $table->string('currency', 8)->default('LKR');
                $table->boolean('issues_certificate')->default(true);
                $table->string('status', 24)->default('Active'); // Active, Archived
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('course_assignments')) {
            Schema::create('course_assignments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
                $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
                $table->unsignedSmallInteger('requirement_year')->default(2026);
                $table->date('due_date')->nullable();
                $table->foreignId('assigned_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('reason', 40)->default('Mandatory'); // Mandatory, Role path, Appraisal action, PIP, Client requirement, Self-requested
                $table->string('status', 24)->default('Not started'); // Not started, In progress, Done, Overdue, Exempt, Cancelled
                $table->string('exempt_reason')->nullable();
                $table->date('completed_at')->nullable();
                $table->unsignedTinyInteger('quiz_score')->nullable();
                $table->decimal('hours_logged', 5, 2)->default(0);
                $table->string('certificate_path')->nullable();
                $table->boolean('hr_verified')->default(false);
                $table->foreignId('verified_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('verified_at')->nullable();
                $table->timestamp('last_reminded_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('training_requests')) {
            Schema::create('training_requests', function (Blueprint $table) {
                $table->id();
                $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
                $table->foreignId('requested_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('course_name');
                $table->string('provider')->nullable();
                $table->string('format', 40)->default('Live online');
                $table->string('dates_label')->nullable();
                $table->decimal('duration_hours', 5, 2)->default(4);
                $table->decimal('cost', 12, 2)->default(0);
                $table->string('currency', 8)->default('LKR');
                $table->text('reason')->nullable();
                $table->string('goal_link')->nullable();
                $table->string('lead_endorsement', 32)->nullable(); // Supports, Does not support
                $table->text('lead_comment')->nullable();
                $table->string('status', 32)->default('Waiting on HR'); // Draft, Waiting on lead, Waiting on HR, Approved, Declined, Completed
                $table->foreignId('decided_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->text('decision_reason')->nullable();
                $table->timestamp('decided_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('training_budgets')) {
            Schema::create('training_budgets', function (Blueprint $table) {
                $table->id();
                $table->foreignId('entity_id')->nullable()->constrained('entities')->nullOnDelete();
                $table->unsignedSmallInteger('year');
                $table->string('currency', 8)->default('LKR');
                $table->decimal('annual_budget', 14, 2)->default(0);
                $table->decimal('spent_amount', 14, 2)->default(0);
                $table->decimal('committed_amount', 14, 2)->default(0);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('certifications')) {
            Schema::create('certifications', function (Blueprint $table) {
                $table->id();
                $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
                $table->string('name');
                $table->string('issuing_body')->nullable();
                $table->string('credential_id')->nullable();
                $table->date('issue_date')->nullable();
                $table->date('expiry_date')->nullable(); // null = No expiry
                $table->string('evidence_path')->nullable();
                $table->boolean('is_verified')->default(false);
                $table->foreignId('verified_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('verified_at')->nullable();
                $table->boolean('required_for_role')->default(false);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('learning_paths')) {
            Schema::create('learning_paths', function (Blueprint $table) {
                $table->id();
                $table->string('role_name');
                $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
                $table->text('description')->nullable();
                $table->json('course_ids')->nullable();
                $table->unsignedSmallInteger('target_days')->default(60);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('self_learning_hours')) {
            Schema::create('self_learning_hours', function (Blueprint $table) {
                $table->id();
                $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
                $table->date('learning_date');
                $table->string('topic');
                $table->decimal('hours', 5, 2);
                $table->string('evidence_path')->nullable();
                $table->string('status', 24)->default('Pending'); // Pending, Approved, Rejected
                $table->foreignId('approved_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        // ==================== 8. ASSET MANAGEMENT ====================
        if (!Schema::hasTable('assets')) {
            Schema::create('assets', function (Blueprint $table) {
                $table->id();
                $table->string('asset_tag', 32)->unique(); // CTC-LT-0231
                $table->string('category', 32)->default('Laptop'); // Laptop, Phone, Headset, Monitor, Access card, Accessory
                $table->string('type_code', 8)->default('LT');
                $table->string('make')->nullable();
                $table->string('model');
                $table->string('serial_number')->nullable();
                $table->string('owned_by', 32)->default('CTC'); // CTC, Client, Employee (BYOD)
                $table->foreignId('entity_id')->nullable()->constrained('entities')->nullOnDelete();
                $table->foreignId('cost_centre_id')->nullable()->constrained('cost_centres')->nullOnDelete();
                $table->foreignId('assigned_employee_id')->nullable()->constrained('employees')->nullOnDelete();
                $table->string('assigned_label')->nullable(); // Store room, Repair shop, Former employee
                $table->string('reserved_for_name')->nullable();
                $table->date('reserved_for_start_date')->nullable();
                $table->date('status_since_date')->nullable();
                $table->string('since_context')->nullable();
                $table->string('status', 32)->default('In stock'); // In stock, Reserved, Assigned, Awaiting signature, In repair, Not returned, Lost, Disposed
                $table->date('purchase_date')->nullable();
                $table->string('supplier')->nullable();
                $table->decimal('cost', 12, 2)->default(0);
                $table->string('currency', 8)->default('LKR');
                $table->string('invoice_path')->nullable();
                $table->date('warranty_expiry_date')->nullable();
                $table->string('condition', 24)->default('Good'); // New, Good, Fair, Damaged
                $table->string('location')->default('Colombo office');
                $table->json('specs')->nullable();
                $table->boolean('encryption_on')->default(false);
                $table->boolean('mdm_enrolled')->default(false);
                $table->boolean('antivirus_installed')->default(false);
                $table->boolean('data_wiped')->default(false);
                $table->date('data_wiped_at')->nullable();
                $table->boolean('byod_checklist_confirmed')->default(false);
                $table->timestamp('byod_confirmed_at')->nullable();
                $table->text('signature_data')->nullable();
                $table->timestamp('signed_at')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('asset_events')) {
            Schema::create('asset_events', function (Blueprint $table) {
                $table->id();
                $table->foreignId('asset_id')->constrained('assets')->cascadeOnDelete();
                $table->foreignId('employee_id')->nullable()->constrained('employees')->nullOnDelete();
                $table->string('event_type', 40); // assigned, signed, returned, repair_started, repair_closed, recovery_contact, reminder_sent, disposed, status_change
                $table->string('old_status')->nullable();
                $table->string('new_status')->nullable();
                $table->string('method')->nullable(); // Email, Phone, WhatsApp, In person
                $table->text('notes')->nullable();
                $table->decimal('cost', 12, 2)->nullable();
                $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('software_licences')) {
            Schema::create('software_licences', function (Blueprint $table) {
                $table->id();
                $table->string('software_name');
                $table->string('plan')->nullable();
                $table->unsignedSmallInteger('total_seats')->default(1);
                $table->unsignedSmallInteger('used_seats')->default(0);
                $table->date('renewal_date')->nullable();
                $table->decimal('cost_per_seat', 10, 2)->default(0);
                $table->string('currency', 8)->default('USD');
                $table->string('billing_frequency', 24)->default('Monthly');
                $table->string('account_owner')->nullable();
                $table->foreignId('cost_centre_id')->nullable()->constrained('cost_centres')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('software_licence_assignments')) {
            Schema::create('software_licence_assignments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('software_licence_id')->constrained('software_licences')->cascadeOnDelete();
                $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
                $table->date('assigned_at')->nullable();
                $table->timestamps();

                $table->unique(['software_licence_id', 'employee_id'], 'sla_lic_emp_unique');
            });
        }

        // ==================== 9. RECRUITMENT (REAL DB TABLES) ====================
        if (!Schema::hasTable('job_vacancies')) {
            Schema::create('job_vacancies', function (Blueprint $table) {
                $table->id();
                $table->string('title');
                $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
                $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
                $table->string('employment_type', 32)->default('Full-time');
                $table->string('arrangement', 32)->default('Hybrid');
                $table->string('status', 24)->default('On track'); // On track, At risk, Filled, Draft, Closed
                $table->string('stage_summary')->nullable();
                $table->date('opened_date')->nullable();
                $table->date('target_start_date')->nullable();
                $table->text('description')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('candidates')) {
            Schema::create('candidates', function (Blueprint $table) {
                $table->id();
                $table->foreignId('job_vacancy_id')->nullable()->constrained('job_vacancies')->nullOnDelete();
                $table->string('name');
                $table->string('email')->nullable();
                $table->string('phone')->nullable();
                $table->string('role_applied')->nullable();
                $table->string('stage', 32)->default('Applied'); // Applied, Screened, English test passed, CTC interview, Client interview, Offer, Placed, Ready to place, Rejected
                $table->string('english_score', 16)->nullable(); // C1, B2+, B2
                $table->string('availability')->nullable(); // Available now, 2 weeks notice, 1 month notice
                $table->string('source', 40)->nullable(); // Referral, LinkedIn, topjobs.lk, CTC website
                $table->string('cv_path')->nullable();
                $table->string('video_intro_url')->nullable();
                $table->date('offer_expires_at')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('candidate_interviews')) {
            Schema::create('candidate_interviews', function (Blueprint $table) {
                $table->id();
                $table->foreignId('candidate_id')->constrained('candidates')->cascadeOnDelete();
                $table->foreignId('job_vacancy_id')->nullable()->constrained('job_vacancies')->nullOnDelete();
                $table->string('interview_type', 40)->default('CTC interview'); // Screening, CTC interview, Client interview, Panel
                $table->dateTime('scheduled_at');
                $table->string('timezone')->default('Asia/Colombo');
                $table->string('interviewer_names')->nullable();
                $table->string('status', 24)->default('Scheduled'); // Scheduled, Completed, Feedback overdue, Cancelled
                $table->text('feedback')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('candidate_interviews');
        Schema::dropIfExists('candidates');
        Schema::dropIfExists('job_vacancies');
        Schema::dropIfExists('software_licence_assignments');
        Schema::dropIfExists('software_licences');
        Schema::dropIfExists('asset_events');
        Schema::dropIfExists('assets');
        Schema::dropIfExists('self_learning_hours');
        Schema::dropIfExists('learning_paths');
        Schema::dropIfExists('certifications');
        Schema::dropIfExists('training_budgets');
        Schema::dropIfExists('training_requests');
        Schema::dropIfExists('course_assignments');
        Schema::dropIfExists('courses');
    }
};
