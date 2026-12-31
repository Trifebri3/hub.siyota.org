<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hub_banners')) {
            Schema::create('hub_banners', function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->string('badge', 60)->nullable();
                $table->string('title', 160);
                $table->text('subtitle')->nullable();
                $table->string('cta_label', 60)->default('Lihat Detail');
                $table->string('cta_url', 300)->default('/kegiatan');
                $table->string('image_url', 300)->nullable();
                $table->boolean('is_active')->default(true)->index();
                $table->unsignedInteger('sort_order')->default(1);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('siaga_checkins')) {
            Schema::create('siaga_checkins', function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->foreignUuid('hub_user_id')->constrained('hub_users')->cascadeOnDelete();
                $table->date('checkin_date')->index();
                $table->string('status', 30)->default('sudah'); // sudah | belum | perlu_bantuan
                $table->text('notes')->nullable();
                $table->json('bag_checklist')->nullable();
                $table->json('p3k_checklist')->nullable();
                $table->json('home_plan_private')->nullable(); // Privat: tidak masuk ranking, tanpa penalti
                $table->unsignedTinyInteger('quiz_score')->nullable();
                $table->timestamps();

                $table->unique(['hub_user_id', 'checkin_date']);
            });
        }

        if (! Schema::hasTable('hub_missions')) {
            Schema::create('hub_missions', function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->string('title', 160);
                $table->string('category', 30)->default('siaga'); // beranda | jelajah | siaga | komunitas
                $table->unsignedInteger('xp_reward')->default(25);
                $table->string('target_url', 200)->default('/siaga');
                $table->boolean('is_active')->default(true)->index();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('hub_mission_completions')) {
            Schema::create('hub_mission_completions', function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->foreignUuid('hub_user_id')->constrained('hub_users')->cascadeOnDelete();
                $table->foreignUuid('mission_id')->constrained('hub_missions')->cascadeOnDelete();
                $table->date('completed_date')->index();
                $table->timestamps();

                $table->unique(['hub_user_id', 'mission_id', 'completed_date'], 'hub_mission_daily_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('hub_mission_completions');
        Schema::dropIfExists('hub_missions');
        Schema::dropIfExists('siaga_checkins');
        Schema::dropIfExists('hub_banners');
    }
};
