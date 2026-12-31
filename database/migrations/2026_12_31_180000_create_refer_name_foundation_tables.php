<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('refer_name_applications', function (Blueprint $table): void {
            $table->id();
            $table->string('application_code')->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('approved_refer_name_id')->nullable();
            $table->string('first_name');
            $table->string('middle_name')->nullable();
            $table->string('last_name');
            $table->string('email')->index();
            $table->string('phone')->nullable();
            $table->string('status', 30)->default('pending');
            $table->text('rejection_reason')->nullable();
            $table->text('changes_request')->nullable();
            $table->timestamp('submitted_at')->useCurrent();
            $table->timestamp('changes_requested_at')->nullable();
            $table->timestamp('resubmitted_at')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('reapplication_enabled')->default(false);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['email', 'status']);
        });

        Schema::create('refer_name_application_reviews', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('application_id')->constrained('refer_name_applications')->cascadeOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('from_status', 30);
            $table->string('to_status', 30);
            $table->text('reason')->nullable();
            $table->timestamp('reviewed_at')->useCurrent();
            $table->timestamps();
            $table->index(['application_id', 'reviewed_at']);
        });

        Schema::create('refer_name_invitations', function (Blueprint $table): void {
            $table->id();
            $table->string('email')->index();
            $table->string('token_hash', 64)->unique();
            $table->timestamp('expires_at');
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('application_id')->nullable()->constrained('refer_name_applications')->nullOnDelete();
            $table->timestamps();
            $table->index(['email', 'expires_at']);
        });

        Schema::create('refer_names', function (Blueprint $table): void {
            $table->id();
            $table->string('refer_code')->unique();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->foreignId('application_id')->nullable()->constrained('refer_name_applications')->nullOnDelete();
            $table->foreignId('category_id')->nullable();
            $table->string('first_name');
            $table->string('middle_name')->nullable();
            $table->string('last_name');
            $table->string('full_name');
            $table->date('date_of_birth')->nullable();
            $table->string('profession')->nullable();
            $table->string('additional_profession')->nullable();
            $table->string('phone')->nullable();
            $table->string('email');
            $table->string('profile_photo_path')->nullable();
            $table->string('signature_path')->nullable();
            $table->string('original_cv_path')->nullable();
            $table->text('additional_information')->nullable();
            $table->text('profile_notes')->nullable();
            $table->string('account_status', 30)->default('inactive');
            $table->unsignedTinyInteger('profile_completion')->default(0);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['account_status', 'full_name']);
        });

        Schema::create('refer_name_account_statuses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('refer_name_id')->constrained('refer_names')->cascadeOnDelete();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('previous_status', 30);
            $table->string('new_status', 30);
            $table->text('reason')->nullable();
            $table->timestamp('changed_at')->useCurrent();
            $table->timestamps();
            $table->index(['refer_name_id', 'changed_at']);
        });

        Schema::create('refer_name_addresses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('refer_name_id')->constrained('refer_names')->cascadeOnDelete();
            $table->string('type', 20);
            $table->string('house')->nullable();
            $table->string('building')->nullable();
            $table->string('floor')->nullable();
            $table->string('flat')->nullable();
            $table->string('village')->nullable();
            $table->string('post_office')->nullable();
            $table->string('police_station')->nullable();
            $table->string('district')->nullable();
            $table->string('area')->nullable();
            $table->string('postal_code')->nullable();
            $table->json('custom_fields')->nullable();
            $table->timestamps();
            $table->unique(['refer_name_id', 'type']);
        });

        Schema::create('refer_name_experiences', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('refer_name_id')->constrained('refer_names')->cascadeOnDelete();
            $table->string('organization_name');
            $table->string('designation')->nullable();
            $table->string('employment_type')->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->boolean('currently_working')->default(false);
            $table->text('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('refer_name_educations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('refer_name_id')->constrained('refer_names')->cascadeOnDelete();
            $table->string('institution_name');
            $table->string('degree')->nullable();
            $table->string('field_of_study')->nullable();
            $table->unsignedSmallInteger('passing_year')->nullable();
            $table->text('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('refer_name_achievements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('refer_name_id')->constrained('refer_names')->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->date('award_date')->nullable();
            $table->string('issuing_organization')->nullable();
            $table->string('certificate_path')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('refer_name_skills', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('refer_name_id')->constrained('refer_names')->cascadeOnDelete();
            $table->string('skill_name');
            $table->string('proficiency_level')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('refer_name_interests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('refer_name_id')->constrained('refer_names')->cascadeOnDelete();
            $table->string('interest_name');
            $table->text('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('refer_name_languages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('refer_name_id')->constrained('refer_names')->cascadeOnDelete();
            $table->string('language_name');
            $table->string('proficiency_level')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('refer_name_activities', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('refer_name_id')->constrained('refer_names')->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('refer_name_documents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('refer_name_id')->constrained('refer_names')->cascadeOnDelete();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('document_type', 50);
            $table->string('title');
            $table->string('file_path');
            $table->string('original_filename');
            $table->string('mime_type')->nullable();
            $table->unsignedBigInteger('size')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['refer_name_id', 'document_type']);
        });

        Schema::create('patient_refer_name_assignments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
            $table->foreignId('refer_name_id')->constrained('refer_names')->cascadeOnDelete();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('revoked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('assigned_at')->useCurrent();
            $table->timestamp('revoked_at')->nullable();
            $table->text('assignment_reason')->nullable();
            $table->text('revocation_reason')->nullable();
            $table->timestamps();
            $table->index(['patient_id', 'revoked_at']);
            $table->index(['refer_name_id', 'revoked_at']);
        });

        Schema::create('patient_referrals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
            $table->string('referral_source', 30);
            $table->foreignId('refer_name_id')->nullable()->constrained('refer_names')->nullOnDelete();
            $table->string('referrer_name')->nullable();
            $table->string('referrer_email')->nullable();
            $table->string('referrer_phone')->nullable();
            $table->foreignId('social_media_id')->nullable()->constrained('social_media')->nullOnDelete();
            $table->string('social_media_platform_snapshot')->nullable();
            $table->date('referral_date');
            $table->text('details')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['patient_id', 'referral_date']);
            $table->index(['referral_source', 'referral_date']);
        });

        Schema::create('dynamic_field_categories', function (Blueprint $table): void {
            $table->id();
            $table->string('entity_type', 30);
            $table->string('internal_key');
            $table->json('name');
            $table->json('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['entity_type', 'internal_key']);
        });

        Schema::create('dynamic_field_groups', function (Blueprint $table): void {
            $table->id();
            $table->string('entity_type', 30);
            $table->foreignId('category_id')->nullable()->constrained('dynamic_field_categories')->nullOnDelete();
            $table->string('internal_key');
            $table->json('label');
            $table->json('description')->nullable();
            $table->boolean('repeatable')->default(true);
            $table->boolean('is_active')->default(true);
            $table->json('conditional_rules')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['entity_type', 'internal_key']);
        });

        Schema::create('dynamic_field_definitions', function (Blueprint $table): void {
            $table->id();
            $table->string('entity_type', 30);
            $table->foreignId('category_id')->nullable()->constrained('dynamic_field_categories')->nullOnDelete();
            $table->foreignId('group_id')->nullable()->constrained('dynamic_field_groups')->nullOnDelete();
            $table->string('internal_key');
            $table->json('labels');
            $table->json('descriptions')->nullable();
            $table->json('placeholders')->nullable();
            $table->json('help_text')->nullable();
            $table->string('field_type', 30);
            $table->boolean('is_required')->default(false);
            $table->boolean('is_active')->default(true);
            $table->json('default_value')->nullable();
            $table->json('validation_rules')->nullable();
            $table->decimal('min_value', 20, 4)->nullable();
            $table->decimal('max_value', 20, 4)->nullable();
            $table->json('conditional_rules')->nullable();
            $table->json('permissions')->nullable();
            $table->boolean('public_api_visible')->default(false);
            $table->boolean('public_api_approved')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['entity_type', 'category_id', 'internal_key'], 'dfd_entity_category_key_unique');
        });

        Schema::create('dynamic_field_options', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('field_id')->constrained('dynamic_field_definitions')->cascadeOnDelete();
            $table->string('internal_value');
            $table->json('labels');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['field_id', 'internal_value']);
        });

        Schema::create('dynamic_field_group_fields', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('group_id')->constrained('dynamic_field_groups')->cascadeOnDelete();
            $table->foreignId('field_id')->constrained('dynamic_field_definitions')->cascadeOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['group_id', 'field_id']);
        });

        Schema::create('dynamic_field_values', function (Blueprint $table): void {
            $table->id();
            $table->string('entity_type', 30);
            $table->unsignedBigInteger('entity_id');
            $table->foreignId('field_id')->constrained('dynamic_field_definitions')->restrictOnDelete();
            $table->json('value')->nullable();
            $table->timestamps();
            $table->index(['entity_type', 'entity_id']);
            $table->unique(['entity_type', 'entity_id', 'field_id']);
        });

        Schema::create('dynamic_field_group_values', function (Blueprint $table): void {
            $table->id();
            $table->string('entity_type', 30);
            $table->unsignedBigInteger('entity_id');
            $table->foreignId('group_id')->constrained('dynamic_field_groups')->restrictOnDelete();
            $table->unsignedInteger('item_index')->default(0);
            $table->json('values');
            $table->timestamps();
            $table->index(['entity_type', 'entity_id', 'group_id']);
        });

        Schema::create('dynamic_field_definition_versions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('field_id')->constrained('dynamic_field_definitions')->cascadeOnDelete();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->json('previous_configuration')->nullable();
            $table->json('new_configuration');
            $table->text('reason')->nullable();
            $table->timestamp('changed_at')->useCurrent();
            $table->timestamps();
        });

        Schema::create('notification_templates', function (Blueprint $table): void {
            $table->id();
            $table->string('event_key')->unique();
            $table->json('subject');
            $table->json('content');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('refer_name_applications', function (Blueprint $table): void {
            $table->foreign('approved_refer_name_id')->references('id')->on('refer_names')->nullOnDelete();
        });

        Schema::table('refer_names', function (Blueprint $table): void {
            $table->foreign('category_id')->references('id')->on('dynamic_field_categories')->nullOnDelete();
        });

        Schema::table('patients', function (Blueprint $table): void {
            $table->foreignId('registered_refer_name_id')->nullable()->after('id')->constrained('refer_names')->nullOnDelete();
            $table->string('registration_status', 20)->default('completed')->after('is_active');
        });

        Schema::table('treatment_cases', function (Blueprint $table): void {
            $table->foreignId('refer_name_id')->nullable()->after('patient_id')->constrained('refer_names')->nullOnDelete();
            $table->index('refer_name_id');
        });
    }

    public function down(): void
    {
        Schema::table('treatment_cases', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('refer_name_id');
        });
        Schema::table('patients', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('registered_refer_name_id');
            $table->dropColumn('registration_status');
        });
        foreach ([
            'notification_templates', 'dynamic_field_definition_versions',
            'dynamic_field_group_values', 'dynamic_field_values',
            'dynamic_field_group_fields', 'dynamic_field_options',
            'dynamic_field_definitions', 'dynamic_field_groups', 'dynamic_field_categories',
            'patient_referrals', 'patient_refer_name_assignments', 'refer_name_documents',
            'refer_name_activities', 'refer_name_languages', 'refer_name_interests',
            'refer_name_skills', 'refer_name_achievements', 'refer_name_educations',
            'refer_name_experiences', 'refer_name_addresses', 'refer_name_account_statuses',
            'refer_names', 'refer_name_invitations', 'refer_name_application_reviews',
            'refer_name_applications',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
