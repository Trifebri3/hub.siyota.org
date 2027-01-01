<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hub_publications', function (Blueprint $table) {
            if (! Schema::hasColumn('hub_publications', 'scientific_sections')) {
                $table->json('scientific_sections')->nullable()->after('content');
            }
        });
    }

    public function down(): void
    {
        Schema::table('hub_publications', function (Blueprint $table) {
            if (Schema::hasColumn('hub_publications', 'scientific_sections')) {
                $table->dropColumn('scientific_sections');
            }
        });
    }
};
