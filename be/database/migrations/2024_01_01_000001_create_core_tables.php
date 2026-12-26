<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->string('role')->default('staff');
            $table->string('campus')->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('login_attempts')->default(0);
            $table->timestamp('locked_until')->nullable();
            $table->integer('state_version')->default(1);
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('user_name')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->string('action');
            $table->string('target_table');
            $table->string('target_id')->nullable();
            $table->jsonb('before_data')->nullable();
            $table->jsonb('after_data')->nullable();
            $table->timestamp('created_at');
        });

        Schema::create('mail_logs', function (Blueprint $table) {
            $table->id();
            $table->string('from_address');
            $table->jsonb('to_addresses');
            $table->jsonb('cc_addresses')->nullable();
            $table->string('subject');
            $table->text('body');
            $table->string('status')->default('sent');
            $table->text('error')->nullable();
            $table->string('sent_by')->nullable();
            $table->string('related_type')->nullable();
            $table->string('related_id')->nullable();
            $table->timestamp('created_at');
        });

        Schema::create('option_groups', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('state_version')->default(1);
            $table->timestamps();
        });

        Schema::create('option_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('group_id');
            $table->string('code');
            $table->string('label');
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->boolean('is_default')->default(false);
            $table->integer('state_version')->default(1);
            $table->timestamps();
            $table->foreign('group_id')->references('id')->on('option_groups')->onDelete('cascade');
        });

        Schema::create('workflows', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('module');
            $table->boolean('is_active')->default(true);
            $table->integer('state_version')->default(1);
            $table->timestamps();
        });

        Schema::create('workflow_states', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('workflow_id');
            $table->string('code');
            $table->string('label');
            $table->string('tone')->default('neutral');
            $table->string('kind')->default('normal');
            $table->integer('sort_order')->default(0);
            $table->timestamps();
            $table->foreign('workflow_id')->references('id')->on('workflows')->onDelete('cascade');
        });

        Schema::create('workflow_transitions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('workflow_id');
            $table->string('from_state');
            $table->string('to_state');
            $table->string('action');
            $table->string('actor_role')->nullable();
            $table->text('condition')->nullable();
            $table->timestamps();
            $table->foreign('workflow_id')->references('id')->on('workflows')->onDelete('cascade');
        });

        Schema::create('business_flows', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->jsonb('lanes')->nullable();
            $table->jsonb('steps')->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('state_version')->default(1);
            $table->timestamps();
        });

        Schema::create('server_settings', function (Blueprint $table) {
            $table->id();
            $table->string('kind');
            $table->string('name');
            $table->string('host');
            $table->integer('port');
            $table->string('protocol')->default('none');
            $table->string('username')->nullable();
            $table->text('password_encrypted')->nullable();
            $table->string('from_address')->nullable();
            $table->string('from_name')->nullable();
            $table->string('base_path')->nullable();
            $table->jsonb('options')->nullable();
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->integer('state_version')->default(1);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('server_settings');
        Schema::dropIfExists('business_flows');
        Schema::dropIfExists('workflow_transitions');
        Schema::dropIfExists('workflow_states');
        Schema::dropIfExists('workflows');
        Schema::dropIfExists('option_items');
        Schema::dropIfExists('option_groups');
        Schema::dropIfExists('mail_logs');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('users');
    }
};