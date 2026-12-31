<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('events') && ! Schema::hasColumn('events', 'banner_url')) {
            Schema::table('events', function (Blueprint $table) {
                $table->string('banner_url', 300)->nullable()->after('description');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('events') && Schema::hasColumn('events', 'banner_url')) {
            Schema::table('events', function (Blueprint $table) {
                $table->dropColumn('banner_url');
            });
        }
    }
};
