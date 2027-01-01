<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hub_publications', function (Blueprint $table) {
            $table->string('author_user_id', 36)->change();
            $table->string('author_name', 160)->nullable()->change();
        });

        Schema::table('hub_publication_collaborators', function (Blueprint $table) {
            $table->string('hub_user_id', 36)->change();
        });
    }

    public function down(): void
    {
        // Keep string(36) to avoid truncating UUIDs
    }
};
