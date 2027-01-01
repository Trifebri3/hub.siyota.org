<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('idea_rooms')) {
            Schema::create('idea_rooms', function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->uuid('program_folder_id')->nullable()->index();
                $table->uuid('creator_user_id')->index();
                $table->string('title', 180);
                $table->string('slug', 190)->unique();
                $table->text('summary');
                $table->string('category', 80)->default('Inovasi Sosial');
                $table->string('stage', 40)->default('ideation');
                $table->string('visibility', 30)->default('public');
                $table->uuid('mentor_user_id')->nullable();
                $table->string('official_collaborator_status', 30)->default('none');
                $table->uuid('approved_by')->nullable();
                $table->timestamp('approved_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('idea_members')) {
            Schema::create('idea_members', function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->uuid('idea_room_id')->index();
                $table->uuid('hub_user_id')->index();
                $table->string('role', 40)->default('collaborator');
                $table->string('membership_status', 30)->default('requested');
                $table->timestamps();
                $table->unique(['idea_room_id', 'hub_user_id']);
            });
        }

        if (! Schema::hasTable('idea_progress_updates')) {
            Schema::create('idea_progress_updates', function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->uuid('idea_room_id')->index();
                $table->uuid('hub_user_id')->index();
                $table->string('title', 180);
                $table->text('notes');
                $table->string('attachment_url', 500)->nullable();
                $table->integer('milestone_pct')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('challenges')) {
            Schema::create('challenges', function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->uuid('program_folder_id')->nullable()->index();
                $table->string('title', 180);
                $table->string('slug', 190)->unique();
                $table->string('challenge_type', 30)->default('challenge');
                $table->text('description');
                $table->json('rules_json')->nullable();
                $table->integer('reward_xp')->default(100);
                $table->integer('reward_points')->default(50);
                $table->timestamp('starts_at')->nullable();
                $table->timestamp('ends_at')->nullable();
                $table->string('status', 30)->default('published');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('challenge_submissions')) {
            Schema::create('challenge_submissions', function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->uuid('challenge_id')->index();
                $table->uuid('hub_user_id')->index();
                $table->string('title', 180);
                $table->text('summary')->nullable();
                $table->string('submission_url', 500)->nullable();
                $table->json('answers_json')->nullable();
                $table->decimal('score', 5, 2)->nullable();
                $table->text('judge_notes')->nullable();
                $table->uuid('judged_by')->nullable();
                $table->string('status', 30)->default('submitted');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('reward_items')) {
            Schema::create('reward_items', function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->string('title', 150);
                $table->text('description')->nullable();
                $table->integer('points_cost')->default(100);
                $table->integer('stock')->default(0);
                $table->string('image_url', 500)->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('reward_redemptions')) {
            Schema::create('reward_redemptions', function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->uuid('reward_item_id')->index();
                $table->uuid('hub_user_id')->index();
                $table->integer('points_spent');
                $table->string('status', 30)->default('requested');
                $table->string('redemption_code', 60)->unique();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('siaga_items')) {
            Schema::create('siaga_items', function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->uuid('hub_user_id')->index();
                $table->string('category', 40);
                $table->string('item_key', 80);
                $table->string('label', 160);
                $table->boolean('is_ready')->default(false);
                $table->text('notes')->nullable();
                $table->timestamp('reminder_at')->nullable();
                $table->boolean('is_private')->default(true);
                $table->timestamps();
                $table->unique(['hub_user_id', 'category', 'item_key']);
            });
        }

        if (! Schema::hasTable('approval_requests')) {
            Schema::create('approval_requests', function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->string('request_type', 60);
                $table->string('target_type', 80);
                $table->uuid('target_id')->index();
                $table->uuid('program_folder_id')->nullable()->index();
                $table->uuid('requested_by')->index();
                $table->string('title', 180);
                $table->json('payload_json')->nullable();
                $table->string('status', 30)->default('pending');
                $table->uuid('reviewed_by')->nullable();
                $table->text('review_notes')->nullable();
                $table->timestamp('reviewed_at')->nullable();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('ecosystem_sync_events')) {
            Schema::table('ecosystem_sync_events', function (Blueprint $table): void {
                if (! Schema::hasColumn('ecosystem_sync_events', 'source_id')) {
                    $table->string('source_id', 120)->nullable()->index();
                }
                if (! Schema::hasColumn('ecosystem_sync_events', 'version')) {
                    $table->unsignedInteger('version')->default(1);
                }
                if (! Schema::hasColumn('ecosystem_sync_events', 'idempotency_key')) {
                    $table->string('idempotency_key', 140)->nullable()->unique();
                }
                if (! Schema::hasColumn('ecosystem_sync_events', 'conflict_status')) {
                    $table->string('conflict_status', 30)->default('none');
                }
                if (! Schema::hasColumn('ecosystem_sync_events', 'conflict_payload_json')) {
                    $table->json('conflict_payload_json')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('approval_requests');
        Schema::dropIfExists('siaga_items');
        Schema::dropIfExists('reward_redemptions');
        Schema::dropIfExists('reward_items');
        Schema::dropIfExists('challenge_submissions');
        Schema::dropIfExists('challenges');
        Schema::dropIfExists('idea_progress_updates');
        Schema::dropIfExists('idea_members');
        Schema::dropIfExists('idea_rooms');
    }
};
