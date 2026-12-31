<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PurgeNonOsData extends Command
{
    protected $signature = 'hub:purge-non-os-data {--force : Jalankan tanpa konfirmasi interaktif}';

    protected $description = 'Mengosongkan seluruh data YOTA HUB kecuali data yang dikirim atau terhubung dari YOTA OS';

    public function handle(): int
    {
        if (! $this->option('force') && ! $this->confirm('Semua data non-OS di YOTA HUB akan dihapus. Lanjutkan?')) {
            $this->info('Dibatalkan.');
            return self::SUCCESS;
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=0;');

        try {
            // 1. Identifikasi ID program & user yang berasal dari YOTA OS
            $osProgramIds = collect();
            $osUserIds = collect();

            if (Schema::hasTable('ecosystem_sync_events')) {
                $osProgramIds = $osProgramIds->merge(
                    DB::table('ecosystem_sync_events')
                        ->where('source_platform', 'os')
                        ->whereNotNull('program_id')
                        ->pluck('program_id')
                );
                $osUserIds = $osUserIds->merge(
                    DB::table('ecosystem_sync_events')
                        ->where('source_platform', 'os')
                        ->whereNotNull('global_user_id')
                        ->pluck('global_user_id')
                );
                DB::table('ecosystem_sync_events')->where('source_platform', '!=', 'os')->delete();
            }

            if (Schema::hasTable('ecosystem_program_mappings')) {
                $osProgramIds = $osProgramIds->merge(
                    DB::table('ecosystem_program_mappings')
                        ->where('os_connected', true)
                        ->pluck('event_id')
                );
                DB::table('ecosystem_program_mappings')->where('os_connected', false)->delete();
            }

            if (Schema::hasTable('user_journey_items')) {
                $osUserIds = $osUserIds->merge(
                    DB::table('user_journey_items')
                        ->where('source_app', 'os')
                        ->pluck('core_user_id')
                );
                DB::table('user_journey_items')->where('source_app', '!=', 'os')->delete();
            }

            if (Schema::hasTable('user_skills_passports')) {
                $osUserIds = $osUserIds->merge(
                    DB::table('user_skills_passports')
                        ->where('source_platform', 'os')
                        ->pluck('core_user_id')
                );
                DB::table('user_skills_passports')->where('source_platform', '!=', 'os')->delete();
            }

            $osProgramIds = $osProgramIds->filter()->unique()->values()->all();
            $osUserIds = $osUserIds->filter()->unique()->values()->all();

            // 2. Sisakan events & configs yang berasal dari OS saja
            if (Schema::hasTable('events')) {
                if (count($osProgramIds) > 0) {
                    DB::table('events')->whereNotIn('id', $osProgramIds)->delete();
                } else {
                    DB::table('events')->truncate();
                }
            }

            if (Schema::hasTable('hub_program_configs')) {
                if (count($osProgramIds) > 0) {
                    DB::table('hub_program_configs')->whereNotIn('event_id', $osProgramIds)->delete();
                } else {
                    DB::table('hub_program_configs')->truncate();
                }
            }

            // 3. Kosongkan seluruh tabel operasional non-OS di HUB
            $tablesToTruncate = [
                'event_registrations',
                'registration_applications',
                'communities',
                'community_members',
                'conversations',
                'conversation_members',
                'messages',
                'user_connections',
                'reports',
                'user_preferences',
                'hub_banners',
                'hub_missions',
                'siaga_checkins',
                'siaga_checklists',
                'siaga_quiz_attempts',
                'hub_works',
                'hub_audit_logs',
            ];

            foreach ($tablesToTruncate as $table) {
                if (Schema::hasTable($table)) {
                    DB::table($table)->truncate();
                }
            }

            // 4. Sisakan akun Super Admin utama dan user yang terikat data OS
            if (Schema::hasTable('hub_users')) {
                $query = DB::table('hub_users')
                    ->where('email', '!=', 'trifebriansah321@gmail.com');

                if (count($osUserIds) > 0) {
                    $query->whereNotIn('core_user_id', $osUserIds);
                }

                $query->delete();
            }
        } finally {
            DB::statement('SET FOREIGN_KEY_CHECKS=1;');
        }

        $this->info('Pembersihan selesai. Hanya data yang berasal dari YOTA OS (dan akun Super Admin utama) yang dipertahankan.');

        return self::SUCCESS;
    }
}
