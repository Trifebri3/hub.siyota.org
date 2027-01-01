<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hub_publications', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('author_user_id')->index();
            $table->uuid('core_user_id')->nullable()->index();
            $table->string('author_name', 160);
            $table->string('author_yota_id', 40)->nullable();
            $table->string('kind', 32)->default('opini'); // berita | opini | artikel_umum
            $table->boolean('is_official')->default(false);
            $table->string('source_type', 24)->default('none'); // event | project | none
            $table->string('source_id', 80)->nullable();
            $table->string('source_title', 255)->nullable();
            $table->string('title', 255);
            $table->string('summary', 500)->nullable();
            $table->longText('content');
            $table->string('banner_url', 500)->nullable();
            $table->string('status', 32)->default('draft'); // draft | pending_review | needs_revision | approved | rejected
            $table->text('reviewer_notes')->nullable();
            $table->string('reviewed_by', 120)->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('public_slug', 255)->nullable();
            $table->string('public_url', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('hub_publication_collaborators', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hub_publication_id')->constrained('hub_publications')->cascadeOnDelete();
            $table->unsignedBigInteger('hub_user_id')->index();
            $table->string('role', 32)->default('co_author');
            $table->string('status', 24)->default('accepted');
            $table->timestamps();
            $table->unique(['hub_publication_id', 'hub_user_id'], 'hub_pub_collab_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hub_publication_collaborators');
        Schema::dropIfExists('hub_publications');
    }
};
