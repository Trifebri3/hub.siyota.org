<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('program_folders')) {
            Schema::create('program_folders', function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->string('code', 40)->unique();
                $table->string('name', 150);
                $table->string('slug', 160)->unique();
                $table->text('description')->nullable();
                $table->string('owner_name', 120)->nullable();
                $table->string('status', 30)->default('active');
                $table->json('settings_json')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('folder_role_assignments')) {
            Schema::create('folder_role_assignments', function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->uuid('hub_user_id')->index();
                $table->uuid('program_folder_id')->index();
                $table->string('role_name', 60)->default('program_admin');
                $table->json('permissions_json')->nullable();
                $table->uuid('granted_by')->nullable();
                $table->timestamps();
                $table->unique(['hub_user_id', 'program_folder_id']);
            });
        }

        if (Schema::hasTable('events')) {
            Schema::table('events', function (Blueprint $table): void {
                if (! Schema::hasColumn('events', 'program_folder_id')) {
                    $table->uuid('program_folder_id')->nullable()->after('id')->index();
                }
                if (! Schema::hasColumn('events', 'selection_mode')) {
                    $table->string('selection_mode', 30)->default('auto')->after('status');
                }
                if (! Schema::hasColumn('events', 'form_schema_json')) {
                    $table->json('form_schema_json')->nullable()->after('selection_mode');
                }
                if (! Schema::hasColumn('events', 'credential_template_id')) {
                    $table->uuid('credential_template_id')->nullable()->after('form_schema_json');
                }
            });
        }

        if (Schema::hasTable('event_registrations') && ! Schema::hasColumn('event_registrations', 'ticket_code')) {
            Schema::table('event_registrations', function (Blueprint $table): void {
                $table->string('ticket_code', 80)->nullable()->unique()->after('core_user_id');
            });
        }

        if (! Schema::hasTable('event_form_fields')) {
            Schema::create('event_form_fields', function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->uuid('event_id')->index();
                $table->string('field_key', 80);
                $table->string('label', 160);
                $table->string('field_type', 40)->default('text');
                $table->boolean('required')->default(true);
                $table->string('auto_sync_key', 60)->nullable();
                $table->json('options_json')->nullable();
                $table->integer('sort_order')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('event_checkpoints')) {
            Schema::create('event_checkpoints', function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->uuid('event_id')->index();
                $table->string('name', 140);
                $table->string('code', 60);
                $table->integer('sequence')->default(1);
                $table->boolean('requires_qr')->default(true);
                $table->boolean('requires_geotag')->default(false);
                $table->decimal('geotag_lat', 10, 7)->nullable();
                $table->decimal('geotag_lng', 10, 7)->nullable();
                $table->integer('geotag_radius_m')->default(150);
                $table->boolean('allow_manual_exception')->default(true);
                $table->timestamp('starts_at')->nullable();
                $table->timestamp('ends_at')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('checkpoint_checkins')) {
            Schema::create('checkpoint_checkins', function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->uuid('event_id')->index();
                $table->uuid('checkpoint_id')->index();
                $table->uuid('registration_id')->index();
                $table->uuid('hub_user_id')->index();
                $table->string('method', 30)->default('qr');
                $table->string('status', 40)->default('checked_in');
                $table->decimal('lat', 10, 7)->nullable();
                $table->decimal('lng', 10, 7)->nullable();
                $table->text('manual_reason')->nullable();
                $table->uuid('scanned_by')->nullable();
                $table->timestamp('checked_in_at');
                $table->timestamps();
                $table->unique(['checkpoint_id', 'registration_id']);
            });
        }

        if (! Schema::hasTable('certificate_templates')) {
            Schema::create('certificate_templates', function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->uuid('program_folder_id')->nullable()->index();
                $table->uuid('event_id')->nullable()->index();
                $table->string('name', 150);
                $table->string('template_type', 20)->default('pdf');
                $table->string('background_url', 500)->nullable();
                $table->json('layout_json')->nullable();
                $table->string('status', 30)->default('draft');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('issued_credentials')) {
            Schema::create('issued_credentials', function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->uuid('hub_user_id')->index();
                $table->uuid('event_id')->nullable()->index();
                $table->uuid('template_id')->nullable();
                $table->string('credential_number', 80)->unique();
                $table->string('title', 180);
                $table->string('issuer_name', 140)->default('Yayasan Yota Wujudkan Asa');
                $table->string('source_system', 30)->default('hub');
                $table->string('source_id', 120)->nullable();
                $table->timestamp('issued_at');
                $table->string('verification_hash', 120);
                $table->json('metadata_json')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('issued_credentials');
        Schema::dropIfExists('certificate_templates');
        Schema::dropIfExists('checkpoint_checkins');
        Schema::dropIfExists('event_checkpoints');
        Schema::dropIfExists('event_form_fields');
        Schema::dropIfExists('folder_role_assignments');
        Schema::dropIfExists('program_folders');
    }
};
