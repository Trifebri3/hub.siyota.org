<?php

namespace App\Http\Controllers;

use App\Models\Community;
use App\Models\Event;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class PublicCatalogController extends Controller
{
    public function index(): JsonResponse
    {
        $events = Schema::hasTable('events')
            ? Event::where('status', 'published')
                ->where(function ($q) {
                    $q->whereNull('visibility')->orWhere('visibility', 'public');
                })
                ->orderBy('starts_at')
                ->limit(12)
                ->get()
            : collect();

        $categoryMeta = [
            'volunteer' => ['label' => 'Volunteer', 'cover' => 'photo-tree', 'icon' => 'Trees', 'intent' => 'Menjadi volunteer', 'cta' => 'Minat ikut aksi'],
            'seminar' => ['label' => 'Seminar', 'cover' => 'blue', 'icon' => 'Mic', 'intent' => 'Mengikuti seminar', 'cta' => 'Minat ikut seminar'],
            'lomba' => ['label' => 'Lomba', 'cover' => 'gold', 'icon' => 'Trophy', 'intent' => 'Mengikuti lomba dan challenge', 'cta' => 'Minat ikut lomba'],
            'belajar' => ['label' => 'Belajar', 'cover' => 'photo-workshop', 'icon' => 'BookOpen', 'intent' => 'Mengembangkan kompetensi', 'cta' => 'Mulai belajar'],
            'challenge' => ['label' => 'Challenge', 'cover' => 'dark', 'icon' => 'Flag', 'intent' => 'Mengikuti lomba dan challenge', 'cta' => 'Mulai petualangan'],
            'kolaborasi' => ['label' => 'Kolaborasi', 'cover' => 'gray', 'icon' => 'Handshake', 'intent' => 'Mengembangkan ide bersama', 'cta' => 'Ajukan ide'],
        ];

        $opportunities = $events->map(function (Event $event) use ($categoryMeta) {
            $rawCat = strtolower(trim((string) $event->category));
            $metaKey = match (true) {
                str_contains($rawCat, 'seminar') || str_contains($rawCat, 'webinar') => 'seminar',
                str_contains($rawCat, 'lomba') || str_contains($rawCat, 'kompetisi') => 'lomba',
                str_contains($rawCat, 'belajar') || str_contains($rawCat, 'kursus') || str_contains($rawCat, 'edu') => 'belajar',
                str_contains($rawCat, 'challenge') || str_contains($rawCat, 'misi') || str_contains($rawCat, 'quest') => 'challenge',
                str_contains($rawCat, 'kolaborasi') || str_contains($rawCat, 'ide') => 'kolaborasi',
                default => 'volunteer',
            };
            $meta = $categoryMeta[$metaKey];

            $modeParts = [];
            $modeParts[] = $event->is_online ? 'Online' : ($event->location_name ?: 'Tatap muka');
            if ($event->starts_at) {
                $modeParts[] = $event->starts_at->translatedFormat('d M Y');
            }

            $details = [];
            if ($event->starts_at) {
                $details[] = 'Jadwal: ' . $event->starts_at->translatedFormat('d M Y, H:i') . ' WIB.';
            }
            $details[] = $event->is_online
                ? 'Pelaksanaan secara daring melalui ekosistem YOTA HUB.'
                : 'Lokasi: ' . ($event->location_name ?: 'Akan diinformasikan setelah pendaftaran') . '.';
            $details[] = $event->capacity
                ? 'Kuota tersedia: ' . $event->capacity . ' peserta. Pendaftaran dan verifikasi melalui akun YOTA.'
                : 'Pendaftaran, tiket elektronik, dan rekam kontribusi terhubung langsung dengan akun YOTA.';

            return [
                'id' => (string) $event->id,
                'slug' => $event->slug,
                'name' => $event->title,
                'category' => $meta['label'],
                'mode' => implode(' · ', $modeParts),
                'desc' => Str::limit(strip_tags((string) ($event->description ?: 'Kegiatan kolaborasi dan aksi nyata bersama komunitas YOTA HUB.')), 140),
                'banner_url' => ! empty($event->banner_url)
                    ? (str_starts_with((string) $event->banner_url, '/') ? url((string) $event->banner_url) : (string) $event->banner_url)
                    : null,
                'cover' => $meta['cover'],
                'icon' => $meta['icon'],
                'intent' => $meta['intent'],
                'details' => $details,
                'cta' => $meta['cta'],
                'hub_url' => url('/kegiatan'),
            ];
        })->values();

        return response()->json([
            'synced_at' => now()->toIso8601String(),
            'hub_url' => url('/'),
            'stats' => [
                'published_events' => $opportunities->count(),
                'communities' => Schema::hasTable('communities') ? Community::count() : 0,
            ],
            'opportunities' => $opportunities,
        ]);
    }
}
