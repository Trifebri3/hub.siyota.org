<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hub_feature_toggles')) {
            Schema::create('hub_feature_toggles', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('key', 80)->unique();
                $table->string('name', 120);
                $table->string('description', 255)->nullable();
                $table->boolean('is_enabled')->default(true);
                $table->uuid('updated_by')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('hub_audit_logs')) {
            Schema::create('hub_audit_logs', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('actor_user_id')->nullable();
                $table->string('actor_name', 120);
                $table->string('actor_email', 160)->nullable();
                $table->string('workspace_role', 40)->default('admin');
                $table->string('action', 255);
                $table->string('target_type', 80)->nullable();
                $table->string('target_id', 80)->nullable();
                $table->json('details')->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }

        if (! Schema::hasTable('hub_program_configs')) {
            Schema::create('hub_program_configs', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('event_id')->unique();
                $table->string('division', 100)->nullable();
                $table->string('phase', 80)->default('Fase persiapan');
                $table->string('selection_mode', 40)->default('manual');
                $table->json('reg_fields')->nullable();
                $table->json('journey_steps')->nullable();
                $table->json('onboarding_config')->nullable();
                $table->json('attendance_config')->nullable();
                $table->json('gamification_config')->nullable();
                $table->json('communication_config')->nullable();
                $table->json('certificate_config')->nullable();
                $table->json('team_access')->nullable();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('hub_users')) {
            Schema::table('hub_users', function (Blueprint $table) {
                if (! Schema::hasColumn('hub_users', 'role')) {
                    $table->string('role', 40)->default('member')->after('account_status');
                }
                if (! Schema::hasColumn('hub_users', 'admin_permissions')) {
                    $table->json('admin_permissions')->nullable()->after('role');
                }
                if (! Schema::hasColumn('hub_users', 'assigned_program_ids')) {
                    $table->json('assigned_program_ids')->nullable()->after('admin_permissions');
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('hub_program_configs');
        Schema::dropIfExists('hub_audit_logs');
        Schema::dropIfExists('hub_feature_toggles');
    }
};
