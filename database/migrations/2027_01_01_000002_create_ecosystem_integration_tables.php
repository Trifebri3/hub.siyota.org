<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ecosystem_sync_events')) {
            Schema::create('ecosystem_sync_events', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('idempotency_key', 140)->unique();
                $table->string('source_platform', 20); // os, edu, id, hub
                $table->string('event_type', 80);
                $table->uuid('global_user_id')->nullable()->index();
                $table->uuid('program_id')->nullable()->index();
                $table->json('payload')->nullable();
                $table->string('status', 20)->default('processed'); // pending, processed, failed
                $table->unsignedInteger('attempts')->default(1);
                $table->text('error_message')->nullable();
                $table->timestamp('processed_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('ecosystem_program_mappings')) {
            Schema::create('ecosystem_program_mappings', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('event_id')->unique();
                $table->boolean('os_connected')->default(false);
                $table->string('os_project_id', 80)->nullable();
                $table->string('os_project_name', 160)->nullable();
                $table->boolean('edu_connected')->default(false);
                $table->string('edu_course_id', 80)->nullable();
                $table->string('edu_course_name', 160)->nullable();
                $table->boolean('edu_required_before_impl')->default(true);
                $table->json('sync_categories')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('user_skills_passports')) {
            Schema::create('user_skills_passports', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('core_user_id')->index();
                $table->string('skill_name', 100);
                $table->unsignedInteger('score')->default(0);
                $table->string('source_platform', 20)->default('hub');
                $table->unsignedInteger('verified_count')->default(1);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_skills_passports');
        Schema::dropIfExists('ecosystem_program_mappings');
        Schema::dropIfExists('ecosystem_sync_events');
    }
};
