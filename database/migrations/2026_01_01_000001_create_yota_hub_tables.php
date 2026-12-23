<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hub_users', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('core_user_id')->unique();
            $table->string('yota_id', 30)->unique();
            $table->string('full_name', 150);
            $table->string('email', 190)->index();
            $table->text('avatar_url')->nullable();
            $table->text('bio')->nullable();
            $table->string('region', 120)->nullable();
            $table->json('interests')->nullable();
            $table->string('qr_token', 80)->unique();
            $table->json('membership_summary')->nullable();
            $table->string('account_status', 30)->default('active');
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('user_preferences', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('core_user_id')->unique();
            $table->boolean('nearby_visible')->default(false);
            $table->string('allow_dm_from', 30)->default('connections');
            $table->boolean('show_journey_publicly')->default(false);
            $table->json('notification_settings')->nullable();
            $table->timestamps();
        });

        Schema::create('registration_applications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('core_user_id')->index();
            $table->string('application_type', 30);
            $table->uuid('organization_id')->nullable();
            $table->text('motivation')->nullable();
            $table->json('skills')->nullable();
            $table->string('status', 30)->default('submitted')->index();
            $table->uuid('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('events', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('title', 190);
            $table->string('slug', 190)->unique();
            $table->string('category', 40)->default('event');
            $table->string('visibility', 30)->default('public');
            $table->text('description')->nullable();
            $table->string('location_name', 190)->nullable();
            $table->boolean('is_online')->default(false);
            $table->timestamp('starts_at');
            $table->timestamp('ends_at')->nullable();
            $table->unsignedInteger('capacity')->nullable();
            $table->string('status', 30)->default('published');
            $table->uuid('created_by');
            $table->timestamps();

            $table->index(['status', 'starts_at']);
        });

        Schema::create('event_registrations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('event_id');
            $table->uuid('core_user_id');
            $table->string('status', 30)->default('registered');
            $table->timestamp('checked_in_at')->nullable();
            $table->text('certificate_url')->nullable();
            $table->timestamps();

            $table->unique(['event_id', 'core_user_id']);
            $table->foreign('event_id')->references('id')->on('events')->cascadeOnDelete();
        });

        Schema::create('communities', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name', 150);
            $table->string('slug', 150)->unique();
            $table->string('pillar', 80)->index();
            $table->string('visibility', 30)->default('public');
            $table->text('description')->nullable();
            $table->string('region', 120)->nullable();
            $table->string('status', 30)->default('active');
            $table->uuid('created_by');
            $table->timestamps();
        });

        Schema::create('community_members', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('community_id');
            $table->uuid('core_user_id');
            $table->string('role', 30)->default('member');
            $table->string('status', 30)->default('active');
            $table->timestamp('joined_at')->useCurrent();

            $table->unique(['community_id', 'core_user_id']);
            $table->foreign('community_id')->references('id')->on('communities')->cascadeOnDelete();
        });

        Schema::create('connections', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('requester_core_user_id');
            $table->uuid('addressee_core_user_id');
            $table->string('source', 30)->default('direct');
            $table->string('status', 30)->default('pending');
            $table->timestamps();

            $table->unique(['requester_core_user_id', 'addressee_core_user_id'], 'uq_connections_pair');
        });

        Schema::create('qr_scan_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('scanner_core_user_id')->index();
            $table->uuid('scanned_core_user_id');
            $table->uuid('context_event_id')->nullable();
            $table->timestamp('scanned_at')->useCurrent();
        });

        Schema::create('location_presence', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('core_user_id')->unique();
            $table->decimal('coarse_lat', 6, 3);
            $table->decimal('coarse_lng', 7, 3);
            $table->uuid('event_id')->nullable();
            $table->timestamp('expires_at')->index();
            $table->timestamps();
        });

        Schema::create('conversations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type', 30);
            $table->string('title', 150)->nullable();
            $table->string('context_app', 50)->default('hub');
            $table->uuid('context_id')->nullable();
            $table->uuid('created_by');
            $table->timestamps();

            $table->index(['type', 'context_app', 'context_id']);
        });

        Schema::create('conversation_members', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('conversation_id');
            $table->uuid('core_user_id');
            $table->string('role', 30)->default('member');
            $table->timestamp('joined_at')->useCurrent();
            $table->timestamp('left_at')->nullable();

            $table->unique(['conversation_id', 'core_user_id']);
            $table->foreign('conversation_id')->references('id')->on('conversations')->cascadeOnDelete();
        });

        Schema::create('messages', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('conversation_id');
            $table->uuid('sender_core_user_id');
            $table->uuid('reply_to_message_id')->nullable();
            $table->text('body')->nullable();
            $table->boolean('is_pinned')->default(false);
            $table->json('reactions')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['conversation_id', 'created_at']);
            $table->foreign('conversation_id')->references('id')->on('conversations')->cascadeOnDelete();
        });

        Schema::create('message_attachments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('message_id');
            $table->string('file_name', 255);
            $table->string('mime_type', 120);
            $table->unsignedBigInteger('file_size');
            $table->text('storage_path');
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('message_id')->references('id')->on('messages')->cascadeOnDelete();
        });

        Schema::create('message_reads', function (Blueprint $table) {
            $table->uuid('conversation_id');
            $table->uuid('core_user_id');
            $table->uuid('last_read_message_id')->nullable();
            $table->timestamp('read_at')->useCurrent();

            $table->primary(['conversation_id', 'core_user_id']);
            $table->foreign('conversation_id')->references('id')->on('conversations')->cascadeOnDelete();
        });

        Schema::create('reports', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('reporter_core_user_id');
            $table->string('target_type', 60);
            $table->uuid('target_id');
            $table->string('reason', 120);
            $table->text('details')->nullable();
            $table->string('status', 30)->default('open')->index();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('user_journey_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('core_user_id')->index();
            $table->string('source_app', 50)->default('hub');
            $table->string('category', 60);
            $table->string('title', 190);
            $table->text('description')->nullable();
            $table->timestamp('occurred_at');
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        foreach ([
            'user_journey_items', 'reports', 'message_reads', 'message_attachments',
            'messages', 'conversation_members', 'conversations', 'location_presence',
            'qr_scan_logs', 'connections', 'community_members', 'communities',
            'event_registrations', 'events', 'registration_applications',
            'user_preferences', 'hub_users',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
