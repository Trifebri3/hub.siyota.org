<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class HubFeatureToggle extends Model
{
    use HasUuids;

    protected $fillable = [
        'key', 'name', 'description', 'is_enabled', 'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
        ];
    }

    public static function defaults(): array
    {
        return [
            ['key' => 'volunteer_reg', 'name' => 'Volunteer Registration', 'description' => 'Pendaftaran relawan publik & seleksi bertahap', 'is_enabled' => true],
            ['key' => 'event_reg', 'name' => 'Event Registration', 'description' => 'Pendaftaran webinar, seminar, dan lokakarya', 'is_enabled' => true],
            ['key' => 'gamification', 'name' => 'Gamification', 'description' => 'Sistem XP, level kontributor, dan misi harian', 'is_enabled' => true],
            ['key' => 'leaderboard', 'name' => 'Leaderboard', 'description' => 'Papan peringkat partisipasi komunitas', 'is_enabled' => false],
            ['key' => 'merchandise', 'name' => 'Merchandise Redemption', 'description' => 'Penukaran poin dengan merchandise resmi', 'is_enabled' => true],
            ['key' => 'qr_attendance', 'name' => 'QR Attendance', 'description' => 'Presensi kegiatan via pemindaian QR Code', 'is_enabled' => true],
            ['key' => 'geo_attendance', 'name' => 'Geolocation Attendance', 'description' => 'Validasi radius GPS lokasi kegiatan', 'is_enabled' => true],
            ['key' => 'digital_cert', 'name' => 'Digital Certificate', 'description' => 'Penerbitan sertifikat & kredensial terverifikasi', 'is_enabled' => true],
            ['key' => 'public_portfolio', 'name' => 'Public Portfolio', 'description' => 'Rekam jejak karya publik Sobat YOTA', 'is_enabled' => true],
            ['key' => 'ai_reco', 'name' => 'AI Recommendations', 'description' => 'Rekomendasi peluang sesuai minat pengguna', 'is_enabled' => false],
        ];
    }
}
