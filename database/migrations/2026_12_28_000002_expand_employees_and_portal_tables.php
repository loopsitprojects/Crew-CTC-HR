<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $cols = [
                'entity_id' => fn () => $table->foreignId('entity_id')->nullable()->constrained('entities')->nullOnDelete(),
                'cost_centre_id' => fn () => $table->foreignId('cost_centre_id')->nullable()->constrained('cost_centres')->nullOnDelete(),
                'client_id' => fn () => $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete(),
                // Profile & Identity
                'first_name' => fn () => $table->string('first_name')->nullable(),
                'middle_name' => fn () => $table->string('middle_name')->nullable(),
                'last_name' => fn () => $table->string('last_name')->nullable(),
                'name_with_initials' => fn () => $table->string('name_with_initials')->nullable(),
                'preferred_name' => fn () => $table->string('preferred_name')->nullable(),
                'pronouns' => fn () => $table->string('pronouns')->nullable(),
                'nationality' => fn () => $table->string('nationality')->nullable()->default('Sri Lankan'),
                'headline' => fn () => $table->string('headline')->nullable(),
                'linkedin_url' => fn () => $table->string('linkedin_url')->nullable(),
                // Contact
                'client_email' => fn () => $table->string('client_email')->nullable(),
                'whatsapp_number' => fn () => $table->string('whatsapp_number')->nullable(),
                'alternative_phone' => fn () => $table->string('alternative_phone')->nullable(),
                'address_line_1' => fn () => $table->string('address_line_1')->nullable(),
                'address_line_2' => fn () => $table->string('address_line_2')->nullable(),
                'city' => fn () => $table->string('city')->nullable(),
                'district_state' => fn () => $table->string('district_state')->nullable(),
                'province' => fn () => $table->string('province')->nullable(),
                'postcode' => fn () => $table->string('postcode')->nullable(),
                'country' => fn () => $table->string('country')->nullable()->default('Sri Lanka'),
                'postal_address' => fn () => $table->text('postal_address')->nullable(),
                'timezone' => fn () => $table->string('timezone')->nullable()->default('Asia/Colombo'),
                // ID & Tax / Statutory (AU + LK)
                'id_type' => fn () => $table->string('id_type')->nullable(), // NIC_OLD, NIC_NEW, Passport
                'id_issue_date' => fn () => $table->date('id_issue_date')->nullable(),
                'id_expiry_date' => fn () => $table->date('id_expiry_date')->nullable(),
                'passport_number' => fn () => $table->string('passport_number')->nullable(),
                'passport_country' => fn () => $table->string('passport_country')->nullable(),
                'passport_expiry_date' => fn () => $table->date('passport_expiry_date')->nullable(),
                'tfn_encrypted' => fn () => $table->text('tfn_encrypted')->nullable(),
                'super_fund_name' => fn () => $table->string('super_fund_name')->nullable(),
                'bsb_code' => fn () => $table->string('bsb_code', 16)->nullable(),
                'bank_account_encrypted' => fn () => $table->text('bank_account_encrypted')->nullable(),
                'bank_last_four' => fn () => $table->string('bank_last_four', 8)->nullable(),
                'bank_updated_at' => fn () => $table->timestamp('bank_updated_at')->nullable(),
                'bank_verified_by_phone' => fn () => $table->boolean('bank_verified_by_phone')->default(false),
                'pay_currency' => fn () => $table->string('pay_currency', 8)->default('LKR'),
                'pay_frequency' => fn () => $table->string('pay_frequency', 24)->default('monthly'),
                // Employment Lifecycle
                'employment_type' => fn () => $table->string('employment_type', 32)->default('Full-time'), // Full-time, Part-time, Contract, Casual, Intern
                'employment_status' => fn () => $table->string('employment_status', 32)->default('Active'), // Active, On leave, Serving notice, Terminated
                'grade_level' => fn () => $table->string('grade_level')->nullable(),
                'work_arrangement' => fn () => $table->string('work_arrangement', 32)->default('Office'), // Office, Remote, Hybrid
                'office_site' => fn () => $table->string('office_site')->nullable()->default('Colombo office'),
                'rehire_date' => fn () => $table->date('rehire_date')->nullable(),
                'continuous_service_date' => fn () => $table->date('continuous_service_date')->nullable(),
                'probation_end_date' => fn () => $table->date('probation_end_date')->nullable(),
                'probation_outcome' => fn () => $table->string('probation_outcome')->nullable(),
                'confirmation_date' => fn () => $table->date('confirmation_date')->nullable(),
                'notice_period_days' => fn () => $table->integer('notice_period_days')->default(30),
                'standard_hours_per_week' => fn () => $table->decimal('standard_hours_per_week', 5, 2)->default(40),
                'overtime_eligible' => fn () => $table->boolean('overtime_eligible')->default(true),
                'track_attendance' => fn () => $table->boolean('track_attendance')->default(true),
                'salary_effective_date' => fn () => $table->date('salary_effective_date')->nullable(),
                'hourly_rate' => fn () => $table->decimal('hourly_rate', 12, 2)->nullable(),
                // Access / Preferences / Skills / Onboarding
                'access_card_number' => fn () => $table->string('access_card_number')->nullable(),
                'access_card_signed_at' => fn () => $table->timestamp('access_card_signed_at')->nullable(),
                'english_proficiency' => fn () => $table->string('english_proficiency')->nullable(),
                'cv_path' => fn () => $table->string('cv_path')->nullable(),
                'video_intro_url' => fn () => $table->string('video_intro_url')->nullable(),
                'notification_channels' => fn () => $table->json('notification_channels')->nullable(),
                'preferred_language' => fn () => $table->string('preferred_language', 16)->default('en'),
                'onboarding_status' => fn () => $table->string('onboarding_status', 32)->default('Complete'), // Pending, In progress, Submitted, Complete
                'onboarding_step' => fn () => $table->integer('onboarding_step')->default(1),
                'onboarding_completed_at' => fn () => $table->timestamp('onboarding_completed_at')->nullable(),
                'exit_date' => fn () => $table->date('exit_date')->nullable(),
            ];

            foreach ($cols as $name => $def) {
                if (!Schema::hasColumn('employees', $name)) {
                    $def();
                }
            }
        });

        // Dual-country holidays support
        Schema::table('holidays', function (Blueprint $table) {
            if (!Schema::hasColumn('holidays', 'country_code')) {
                $table->string('country_code', 4)->default('LK')->after('type'); // LK, AU, BOTH
            }
            if (!Schema::hasColumn('holidays', 'closure_side')) {
                $table->string('closure_side', 32)->default('LK')->after('country_code'); // LK, AU, BOTH
            }
        });

        // Users: MFA, invite tokens, Client Manager link
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'mfa_enabled')) {
                $table->boolean('mfa_enabled')->default(false);
            }
            if (!Schema::hasColumn('users', 'mfa_secret_encrypted')) {
                $table->text('mfa_secret_encrypted')->nullable();
            }
            if (!Schema::hasColumn('users', 'invite_token')) {
                $table->string('invite_token', 100)->nullable()->unique();
            }
            if (!Schema::hasColumn('users', 'invite_expires_at')) {
                $table->timestamp('invite_expires_at')->nullable();
            }
            if (!Schema::hasColumn('users', 'client_id')) {
                $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
            }
            if (!Schema::hasColumn('users', 'microsoft_id')) {
                $table->string('microsoft_id')->nullable();
            }
        });

        // Employee profile satellite tables
        if (!Schema::hasTable('employee_emergency_contacts')) {
            Schema::create('employee_emergency_contacts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
                $table->string('name');
                $table->string('relationship');
                $table->string('phone');
                $table->string('alternative_phone')->nullable();
                $table->string('email')->nullable();
                $table->text('address')->nullable();
                $table->unsignedTinyInteger('priority')->default(1);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('employee_nominees')) {
            Schema::create('employee_nominees', function (Blueprint $table) {
                $table->id();
                $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
                $table->string('benefit_type'); // Gratuity, EPF, Insurance, Dependant
                $table->string('name');
                $table->string('relationship');
                $table->decimal('share_percent', 5, 2)->default(100);
                $table->date('date_of_birth')->nullable();
                $table->string('nic_or_id')->nullable();
                $table->boolean('is_dependant')->default(false);
                $table->boolean('hr_approved')->default(false);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('employee_educations')) {
            Schema::create('employee_educations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
                $table->string('qualification');
                $table->string('institution');
                $table->string('field_of_study')->nullable();
                $table->unsignedSmallInteger('year_completed')->nullable();
                $table->string('evidence_path')->nullable();
                $table->boolean('is_verified')->default(false);
                $table->foreignId('verified_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('verified_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('employee_skills')) {
            Schema::create('employee_skills', function (Blueprint $table) {
                $table->id();
                $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
                $table->string('skill_name');
                $table->string('category')->default('Skill'); // Skill, Tool, Industry
                $table->string('proficiency')->default('Intermediate'); // Beginner, Intermediate, Advanced, Expert
                $table->decimal('years_experience', 4, 1)->nullable();
                $table->boolean('client_approved')->default(false);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('employee_work_histories')) {
            Schema::create('employee_work_histories', function (Blueprint $table) {
                $table->id();
                $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
                $table->string('employer');
                $table->string('job_title');
                $table->date('start_date')->nullable();
                $table->date('end_date')->nullable();
                $table->string('referee_name')->nullable();
                $table->date('reference_check_date')->nullable();
                $table->string('reference_outcome')->nullable();
                $table->text('reference_notes')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('employee_background_checks')) {
            Schema::create('employee_background_checks', function (Blueprint $table) {
                $table->id();
                $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
                $table->string('check_type'); // Police clearance, Qualification check, Identity check
                $table->date('issued_date')->nullable();
                $table->date('expiry_date')->nullable();
                $table->string('outcome')->default('Pending'); // Pending, Clear, Flagged
                $table->string('evidence_path')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('employee_documents')) {
            Schema::create('employee_documents', function (Blueprint $table) {
                $table->id();
                $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
                $table->string('doc_type'); // Offer letter, Contract, NDA, IP assignment, Policy, NIC scan, Passport scan, Tax cert, Other
                $table->string('title');
                $table->string('version')->nullable();
                $table->string('file_path')->nullable();
                $table->date('issued_date')->nullable();
                $table->date('signed_date')->nullable();
                $table->date('expiry_date')->nullable();
                $table->boolean('requires_signature')->default(false);
                $table->text('signature_data')->nullable();
                $table->boolean('is_verified')->default(false);
                $table->foreignId('verified_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('employee_consents')) {
            Schema::create('employee_consents', function (Blueprint $table) {
                $table->id();
                $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
                $table->string('consent_type'); // privacy, share_profile_client, photo_use, marketing_use
                $table->boolean('granted')->default(false);
                $table->string('policy_version')->default('v1.0');
                $table->timestamp('granted_at')->nullable();
                $table->timestamp('withdrawn_at')->nullable();
                $table->timestamps();

                $table->unique(['employee_id', 'consent_type']);
            });
        }

        if (!Schema::hasTable('employee_exit_records')) {
            Schema::create('employee_exit_records', function (Blueprint $table) {
                $table->id();
                $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
                $table->date('exit_date');
                $table->string('exit_type'); // Resigned, Terminated, Contract ended
                $table->text('reason')->nullable();
                $table->boolean('eligible_for_rehire')->default(true);
                $table->boolean('exit_interview_completed')->default(false);
                $table->string('final_pay_status')->default('Pending'); // Pending, Calculated, Approved, Paid
                $table->string('asset_recovery_status')->default('Pending'); // Pending, Complete
                $table->date('closed_at')->nullable();
                $table->date('retention_until')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('employee_salary_histories')) {
            Schema::create('employee_salary_histories', function (Blueprint $table) {
                $table->id();
                $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
                $table->decimal('base_salary', 15, 2);
                $table->string('currency', 8)->default('LKR');
                $table->string('pay_frequency', 24)->default('monthly');
                $table->date('effective_date');
                $table->string('reason')->nullable();
                $table->foreignId('changed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('profile_change_requests')) {
            Schema::create('profile_change_requests', function (Blueprint $table) {
                $table->id();
                $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
                $table->string('section'); // legal_name, id, tax, banking, nominees
                $table->string('field_name');
                $table->text('old_value')->nullable();
                $table->text('new_value')->nullable();
                $table->text('reason')->nullable();
                $table->string('document_path')->nullable();
                $table->string('status')->default('submitted'); // submitted, in_review, approved, rejected
                $table->boolean('phone_verified')->default(false);
                $table->foreignId('reviewed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->text('review_comment')->nullable();
                $table->timestamp('reviewed_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('letter_requests')) {
            Schema::create('letter_requests', function (Blueprint $table) {
                $table->id();
                $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
                $table->string('letter_type'); // Employment confirmation, Salary certificate, Visa letter, Other
                $table->string('addressed_to')->nullable();
                $table->text('purpose')->nullable();
                $table->string('status')->default('Pending'); // Pending, Issued, Rejected
                $table->string('file_path')->nullable();
                $table->foreignId('issued_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('issued_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('letter_requests');
        Schema::dropIfExists('profile_change_requests');
        Schema::dropIfExists('employee_salary_histories');
        Schema::dropIfExists('employee_exit_records');
        Schema::dropIfExists('employee_consents');
        Schema::dropIfExists('employee_documents');
        Schema::dropIfExists('employee_background_checks');
        Schema::dropIfExists('employee_work_histories');
        Schema::dropIfExists('employee_skills');
        Schema::dropIfExists('employee_educations');
        Schema::dropIfExists('employee_nominees');
        Schema::dropIfExists('employee_emergency_contacts');
    }
};
