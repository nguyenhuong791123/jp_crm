<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('user_code', 20)->unique();
            $table->string('google_id', 255)->nullable()->unique();
            $table->string('last_name_kanji', 20);
            $table->string('first_name_kanji', 20);
            $table->string('last_name_kana', 30);
            $table->string('first_name_kana', 30);
            $table->string('email', 255)->unique();
            $table->string('phone', 20)->nullable();
            $table->string('role', 30)->default('staff');
            $table->string('branch_id', 50)->nullable();
            $table->string('job_title', 50)->nullable();
            $table->string('department', 50)->nullable();
            $table->string('status', 30)->default('invited');
            $table->boolean('mfa_enabled')->default(false);
            $table->timestamp('last_login_at')->nullable();
            $table->timestamp('invited_at')->nullable();
            $table->unsignedBigInteger('invited_by')->nullable();
            $table->string('invitation_token', 64)->nullable();
            $table->timestamp('invitation_expires_at')->nullable();
            $table->timestamp('first_login_at')->nullable();
            $table->integer('login_failure_count')->default(0);
            $table->boolean('account_locked')->default(false);
            $table->json('extra_permissions')->nullable();
            $table->boolean('notify_email')->default(true);
            $table->boolean('notify_in_app')->default(true);
            $table->string('locale', 10)->default('ja');
            $table->string('timezone', 50)->default('Asia/Tokyo');
            $table->text('admin_note')->nullable();
            $table->string('avatar_url', 500)->nullable();
            $table->integer('state_version')->default(1);
            $table->timestamps();
        });

        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->string('student_code', 20)->unique();
            $table->string('legacy_id_v2', 50)->nullable();
            $table->string('last_name', 20);
            $table->string('first_name', 20);
            $table->string('last_name_kana', 30);
            $table->string('first_name_kana', 30);
            $table->string('last_name_roman', 40)->nullable();
            $table->string('first_name_roman', 40)->nullable();
            $table->date('date_of_birth');
            $table->string('gender', 20)->nullable();
            $table->string('school_grade', 30);
            $table->string('attending_school', 100)->nullable();
            $table->string('course', 100)->nullable();
            $table->string('class_id', 100)->nullable();
            $table->string('school_branch', 50)->nullable();
            $table->unsignedBigInteger('primary_instructor_id')->nullable();
            $table->unsignedBigInteger('sub_instructor_id')->nullable();
            $table->date('enrollment_start_date')->nullable();
            $table->string('contract_number', 30)->nullable();
            $table->string('current_level', 50)->nullable();
            $table->integer('monthly_fee')->default(0);
            $table->string('billing_cycle', 30)->nullable();
            $table->string('discount_note', 100)->nullable();
            $table->text('short_term_goal')->nullable();
            $table->text('long_term_goal')->nullable();
            $table->json('study_purpose')->nullable();
            $table->text('learning_notes')->nullable();
            $table->string('guardian_name', 40)->nullable();
            $table->string('guardian_relation', 20)->nullable();
            $table->string('phone_primary', 20)->nullable();
            $table->string('phone_secondary', 20)->nullable();
            $table->string('guardian_email', 254)->nullable();
            $table->string('line_contact', 20)->nullable();
            $table->string('postal_code', 10)->nullable();
            $table->string('prefecture', 20)->nullable();
            $table->string('address_line1', 100)->nullable();
            $table->string('address_line2', 100)->nullable();
            $table->string('privacy_consent_status', 30)->nullable();
            $table->date('privacy_consent_date')->nullable();
            $table->boolean('deletion_request')->default(false);
            $table->text('remarks')->nullable();
            $table->string('status', 30)->default('trial_applied');
            $table->float('attendance_rate')->nullable();
            $table->date('last_lesson_date')->nullable();
            $table->integer('state_version')->default(1);
            $table->timestamps();
        });

        Schema::create('guardians', function (Blueprint $table) {
            $table->id();
            $table->string('guardian_code', 30)->unique();
            $table->string('last_name', 50);
            $table->string('first_name', 50);
            $table->string('last_name_kana', 50);
            $table->string('first_name_kana', 50);
            $table->string('relationship', 30)->nullable();
            $table->string('language', 30)->nullable();
            $table->string('school', 50)->nullable();
            $table->string('phone_primary', 20)->nullable();
            $table->string('phone_secondary', 20)->nullable();
            $table->string('email_primary', 255)->nullable();
            $table->string('email_secondary', 255)->nullable();
            $table->string('postal_code', 10)->nullable();
            $table->string('prefecture', 20)->nullable();
            $table->string('address_line1', 200)->nullable();
            $table->string('address_line2', 100)->nullable();
            $table->string('contact_hours', 100)->nullable();
            $table->string('contact_preference', 30)->nullable();
            $table->boolean('line_linked')->default(false);
            $table->string('consent_status', 30)->default('registered');
            $table->string('consent_method', 50)->nullable();
            $table->date('consent_date')->nullable();
            $table->unsignedBigInteger('consent_staff_id')->nullable();
            $table->string('consent_document_location', 200)->nullable();
            $table->date('deletion_requested_at')->nullable();
            $table->unsignedBigInteger('deletion_staff_id')->nullable();
            $table->text('deletion_reason')->nullable();
            $table->boolean('legal_retention_checked')->default(false);
            $table->text('notes')->nullable();
            $table->text('internal_memo')->nullable();
            $table->string('legacy_id_suitecrm', 100)->nullable();
            $table->string('legacy_id_v2', 100)->nullable();
            $table->unsignedBigInteger('registered_by')->nullable();
            $table->integer('state_version')->default(1);
            $table->timestamps();
        });

        Schema::create('guardian_students', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('guardian_id');
            $table->unsignedBigInteger('student_id');
            $table->boolean('is_primary')->default(false);
            $table->timestamps();
            $table->unique(['guardian_id', 'student_id']);
        });

        Schema::create('course_transitions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('student_id');
            $table->integer('transition_number')->default(1);
            $table->date('transition_date');
            $table->string('from_course', 100)->nullable();
            $table->string('to_course', 100)->nullable();
            $table->string('from_class', 100)->nullable();
            $table->string('to_class', 100)->nullable();
            $table->text('reason')->nullable();
            $table->string('processed_by', 50)->nullable();
            $table->timestamps();
        });

        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('student_id');
            $table->date('lesson_date');
            $table->string('lesson_name', 100)->nullable();
            $table->string('status', 20)->default('present');
            $table->string('absence_reason', 200)->nullable();
            $table->date('makeup_date')->nullable();
            $table->timestamps();
        });

        Schema::create('test_scores', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('student_id');
            $table->string('test_name', 100);
            $table->date('test_date');
            $table->float('score')->nullable();
            $table->float('max_score')->nullable();
            $table->float('deviation_score')->nullable();
            $table->text('comment')->nullable();
            $table->timestamps();
        });

        Schema::create('workflows', function (Blueprint $table) {
            $table->id();
            $table->string('code', 100)->unique();
            $table->string('name', 100);
            $table->string('module', 100);
            $table->boolean('is_active')->default(true);
            $table->integer('state_version')->default(1);
            $table->timestamps();
        });

        Schema::create('workflow_states', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('workflow_id');
            $table->string('code', 50);
            $table->string('label', 100);
            $table->string('tone', 30)->default('neutral');
            $table->string('kind', 30)->default('normal');
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('workflow_transitions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('workflow_id');
            $table->string('from_state', 50);
            $table->string('to_state', 50);
            $table->string('action', 100);
            $table->string('actor_role', 50);
            $table->text('condition')->nullable();
            $table->timestamps();
        });

        Schema::create('business_flows', function (Blueprint $table) {
            $table->id();
            $table->string('code', 100)->unique();
            $table->string('name', 100);
            $table->text('description')->nullable();
            $table->json('lanes')->nullable();
            $table->json('steps')->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('state_version')->default(1);
            $table->timestamps();
        });

        Schema::create('option_groups', function (Blueprint $table) {
            $table->id();
            $table->string('code', 100)->unique();
            $table->string('name', 100);
            $table->string('description', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('state_version')->default(1);
            $table->timestamps();
        });

        Schema::create('option_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('group_id');
            $table->string('code', 100);
            $table->string('label', 200);
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->boolean('is_default')->default(false);
            $table->integer('state_version')->default(1);
            $table->timestamps();
        });

        Schema::create('server_settings', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 20);
            $table->string('name', 100);
            $table->string('host', 255)->nullable();
            $table->integer('port')->nullable();
            $table->string('protocol', 20)->nullable();
            $table->string('username', 255)->nullable();
            $table->text('password_encrypted')->nullable();
            $table->string('from_address', 255)->nullable();
            $table->string('from_name', 100)->nullable();
            $table->string('base_path', 500)->nullable();
            $table->json('options')->nullable();
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->integer('state_version')->default(1);
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('user_name', 60)->nullable();
            $table->string('action', 50);
            $table->string('target_type', 100)->nullable();
            $table->unsignedBigInteger('target_id')->nullable();
            $table->string('target_label', 200)->nullable();
            $table->json('before_data')->nullable();
            $table->json('after_data')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('mail_logs', function (Blueprint $table) {
            $table->id();
            $table->string('from_address', 255)->nullable();
            $table->json('to_addresses')->nullable();
            $table->json('cc_addresses')->nullable();
            $table->string('subject', 500)->nullable();
            $table->text('body')->nullable();
            $table->string('status', 20)->default('sent');
            $table->text('error')->nullable();
            $table->unsignedBigInteger('sent_by')->nullable();
            $table->string('related_type', 100)->nullable();
            $table->unsignedBigInteger('related_id')->nullable();
            $table->timestamps();
        });

        // Laravelキュー用テーブル
        Schema::create('jobs', function (Blueprint $table) {
            $table->id();
            $table->string('queue')->index();
            $table->longText('payload');
            $table->unsignedTinyInteger('attempts');
            $table->unsignedInteger('reserved_at')->nullable();
            $table->unsignedInteger('available_at');
            $table->unsignedInteger('created_at');
        });

        Schema::create('failed_jobs', function (Blueprint $table) {
            $table->id();
            $table->string('uuid')->unique();
            $table->text('connection');
            $table->text('queue');
            $table->longText('payload');
            $table->longText('exception');
            $table->timestamp('failed_at')->useCurrent();
        });

        Schema::create('job_batches', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('name');
            $table->integer('total_jobs');
            $table->integer('pending_jobs');
            $table->integer('failed_jobs');
            $table->longText('failed_job_ids');
            $table->mediumText('options')->nullable();
            $table->integer('cancelled_at')->nullable();
            $table->integer('created_at');
            $table->integer('finished_at')->nullable();
        });

        // セッション・キャッシュ用テーブル
        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });

        Schema::create('cache', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->mediumText('value');
            $table->integer('expiration');
        });

        Schema::create('cache_locks', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->string('owner');
            $table->integer('expiration');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cache_locks');
        Schema::dropIfExists('cache');
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('job_batches');
        Schema::dropIfExists('failed_jobs');
        Schema::dropIfExists('jobs');
        Schema::dropIfExists('mail_logs');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('server_settings');
        Schema::dropIfExists('option_items');
        Schema::dropIfExists('option_groups');
        Schema::dropIfExists('business_flows');
        Schema::dropIfExists('workflow_transitions');
        Schema::dropIfExists('workflow_states');
        Schema::dropIfExists('workflows');
        Schema::dropIfExists('test_scores');
        Schema::dropIfExists('attendances');
        Schema::dropIfExists('course_transitions');
        Schema::dropIfExists('guardian_students');
        Schema::dropIfExists('guardians');
        Schema::dropIfExists('students');
        Schema::dropIfExists('users');
    }
};