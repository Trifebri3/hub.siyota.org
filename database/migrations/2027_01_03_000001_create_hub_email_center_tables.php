<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hub_email_settings')) {
            Schema::create('hub_email_settings', function (Blueprint $table) {
                $table->id();
                $table->boolean('auto_notify_events')->default(true);
                $table->boolean('auto_notify_programs')->default(true);
                $table->boolean('auto_notify_classes')->default(true);
                $table->boolean('auto_notify_challenges')->default(true);
                $table->string('sender_name', 120)->default('YOTA HUB');
                $table->string('reply_to_email', 160)->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('hub_email_campaigns')) {
            Schema::create('hub_email_campaigns', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('type', 40)->default('manual_broadcast');
                $table->string('badge_label', 60)->nullable();
                $table->string('subject', 200);
                $table->text('body_html');
                $table->string('target_audience', 40)->default('all_users');
                $table->json('target_filter')->nullable();
                $table->string('cta_label', 80)->nullable();
                $table->string('cta_url', 300)->nullable();
                $table->unsignedInteger('total_recipients')->default(0);
                $table->unsignedInteger('sent_count')->default(0);
                $table->unsignedInteger('failed_count')->default(0);
                $table->string('status', 30)->default('sending');
                $table->uuid('created_by_user_id')->nullable();
                $table->string('created_by_name', 120)->nullable();
                $table->timestamp('sent_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('hub_email_logs')) {
            Schema::create('hub_email_logs', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('campaign_id')->nullable()->index();
                $table->string('recipient_email', 160)->index();
                $table->string('recipient_name', 140)->nullable();
                $table->string('subject', 200);
                $table->string('status', 24)->default('sent');
                $table->text('error_message')->nullable();
                $table->timestamp('sent_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('hub_email_logs');
        Schema::dropIfExists('hub_email_campaigns');
        Schema::dropIfExists('hub_email_settings');
    }
};
