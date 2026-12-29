<?php

namespace Database\Seeders;

use App\Models\Community;
use App\Models\Conversation;
use App\Models\ConversationMember;
use App\Models\Event;
use App\Models\HubUser;
use App\Models\Message;
use App\Models\UserJourneyItem;
use App\Models\UserPreference;
use Illuminate\Database\Seeder;

class YotaHubDemoSeeder extends Seeder
{
    public function run(): void
    {
        $demoCoreId = '01950000-0000-7000-9000-000000000124';

        $user = HubUser::updateOrCreate(
            ['core_user_id' => $demoCoreId],
            [
                'yota_id' => 'YT-000124',
                'full_name' => 'Raka Pratama',
                'email' => 'raka@siyota.or.id',
                'bio' => 'Penggerak teknologi desa, relawan mitigasi bencana, dan pembelajar aktif di YOTA.',
                'region' => 'Bandung, Jawa Barat',
                'interests' => ['Teknologi', 'Lingkungan', 'Mitigasi Bencana'],
                'qr_token' => 'yota_qr_demo_000124_secure_token',
                'membership_summary' => ['Anggota YOTA', 'Volunteer', 'Pengurus · Divisi Teknologi'],
                'account_status' => 'active',
            ]
        );

        UserPreference::firstOrCreate(
            ['core_user_id' => $user->core_user_id],
            ['nearby_visible' => false, 'allow_dm_from' => 'connections', 'show_journey_publicly' => true]
        );

        // Second opt-in peer for testing "Kawan Terdekat"
        $peerCoreId = '01950000-0000-7000-9000-000000000125';
        HubUser::updateOrCreate(
            ['core_user_id' => $peerCoreId],
            [
                'yota_id' => 'YT-000125',
                'full_name' => 'Nadia Kusuma',
                'email' => 'nadia@siyota.or.id',
                'region' => 'Bandung, Jawa Barat',
                'interests' => ['Lingkungan', 'Pertanian'],
                'qr_token' => 'yota_qr_demo_000125_secure_token',
                'membership_summary' => ['Volunteer YOTA'],
                'account_status' => 'active',
            ]
        );

        UserPreference::updateOrCreate(
            ['core_user_id' => $peerCoreId],
            ['nearby_visible' => true, 'allow_dm_from' => 'everyone', 'show_journey_publicly' => true]
        );

        $events = [
            [
                'title' => 'Rekrutmen Volunteer YOTA Jaga Bencana 2026',
                'slug' => 'rekrutmen-volunteer-yota-jaga-bencana-2026',
                'category' => 'volunteer_recruitment',
                'visibility' => 'public',
                'description' => 'Bergabung bersama tim relawan kesiapsiagaan dan Early Warning System di desa binaan.',
                'location_name' => 'Online & Desa Binaan Jawa Barat',
                'is_online' => true,
                'starts_at' => now()->addDays(3),
                'capacity' => 100,
            ],
            [
                'title' => 'Temu Komunitas YOTA Bandung Raya',
                'slug' => 'temu-komunitas-yota-bandung-raya',
                'category' => 'community',
                'visibility' => 'member_only',
                'description' => 'Ngobrol santai, pemetaan kolaborasi 6 pilar YOTA, dan sesi Kenalan Kawan via QR YOTA ID.',
                'location_name' => 'Ruang Kolaborasi YOTA, Bandung',
                'is_online' => false,
                'starts_at' => now()->addDays(7),
                'capacity' => 50,
            ],
            [
                'title' => 'Pelatihan Dasar Pendampingan Petani (RUMA)',
                'slug' => 'pelatihan-dasar-pendampingan-petani-ruma',
                'category' => 'training',
                'visibility' => 'public',
                'description' => 'Bekal praktik pencatatan lahan, kalender tanam, dan pendampingan kelompok tani.',
                'location_name' => 'Hybrid (Zoom & Tasikmalaya)',
                'is_online' => true,
                'starts_at' => now()->addDays(12),
                'capacity' => 80,
            ],
        ];

        foreach ($events as $event) {
            Event::updateOrCreate(['slug' => $event['slug']], $event + ['status' => 'published', 'created_by' => $demoCoreId]);
        }

        $communities = [
            ['name' => 'YOTA Hijau & Lingkungan', 'slug' => 'yota-lingkungan', 'pillar' => 'Environment', 'visibility' => 'public', 'description' => 'Aksi konservasi, pengelolaan sampah, dan edukasi iklim.'],
            ['name' => 'YOTA Jaga Bencana (EWS)', 'slug' => 'yota-jaga-bencana', 'pillar' => 'Disaster Resilience', 'visibility' => 'member_only', 'description' => 'Relawan mitigasi bencana dan pengembangan Early Warning System.'],
            ['name' => 'YOTA Teknologi & Inovasi', 'slug' => 'yota-teknologi', 'pillar' => 'Technology', 'visibility' => 'public', 'description' => 'Kolaborasi pengembang, desainer, dan inovator digital YOTA.'],
            ['name' => 'YOTA Pendidik & Fasilitator', 'slug' => 'yota-pendidikan', 'pillar' => 'Education', 'visibility' => 'public', 'description' => 'Pengajar, mentor, dan fasilitator kelas YOTA Edu.'],
            ['name' => 'YOTA Pemberdayaan Desa', 'slug' => 'yota-pemberdayaan', 'pillar' => 'Community Development', 'visibility' => 'member_only', 'description' => 'Tim pendampingan KKN, desa binaan, dan pemberdayaan warga.'],
            ['name' => 'YOTA RUMA Pertanian', 'slug' => 'yota-ruma-pertanian', 'pillar' => 'Agriculture', 'visibility' => 'private', 'description' => 'Pendamping lapangan dan kelompok tani binaan YOTA RUMA.'],
        ];

        foreach ($communities as $comm) {
            Community::updateOrCreate(['slug' => $comm['slug']], $comm + ['status' => 'active', 'created_by' => $demoCoreId]);
        }

        if (UserJourneyItem::where('core_user_id', $demoCoreId)->count() === 0) {
            foreach ([
                ['source_app' => 'hub', 'category' => 'volunteer', 'title' => 'Bergabung sebagai Volunteer YOTA', 'description' => 'Diterima pada gelombang relawan teknologi & masyarakat.', 'occurred_at' => now()->subMonths(6)],
                ['source_app' => 'edu', 'category' => 'learning', 'title' => 'Menyelesaikan Kelas Digital Leadership', 'description' => 'Sertifikat terbit melalui YOTA Edu.', 'occurred_at' => now()->subMonths(4)],
                ['source_app' => 'os', 'category' => 'project', 'title' => 'Project Manager — Pembangunan EWS Desa', 'description' => 'Memimpin tim pemasangan sensor peringatan dini banjir.', 'occurred_at' => now()->subMonths(2)],
                ['source_app' => 'ruma', 'category' => 'assistance', 'title' => 'Pendamping Lapangan Program RUMA', 'description' => 'Mendampingi 12 petani dalam pencatatan musim tanam.', 'occurred_at' => now()->subWeeks(3)],
            ] as $item) {
                UserJourneyItem::create($item + ['core_user_id' => $demoCoreId]);
            }
        }

        if (Conversation::count() === 0) {
            $demoConversations = [
                [
                    'type' => 'direct',
                    'title' => 'Nadia Kusuma',
                    'context_app' => 'hub',
                    'messages' => [
                        ['sender' => $peerCoreId, 'body' => 'Halo Raka! Besok jadi datang ke Temu Komunitas Bandung?', 'pinned' => false],
                        ['sender' => $demoCoreId, 'body' => 'Jadi dong Nad! Nanti kita tes QR check-in bareng ya.', 'pinned' => false],
                    ],
                ],
                [
                    'type' => 'community',
                    'title' => 'YOTA Teknologi & Inovasi',
                    'context_app' => 'hub',
                    'messages' => [
                        ['sender' => $peerCoreId, 'body' => 'Selamat datang di ruang diskusi Teknologi & Inovasi YOTA!', 'pinned' => true],
                        ['sender' => $demoCoreId, 'body' => 'Siap kolaborasi bangun ekosistem digital YOTA.', 'pinned' => false],
                    ],
                ],
                [
                    'type' => 'event',
                    'title' => 'Chat Kegiatan: Temu Komunitas Bandung',
                    'context_app' => 'hub',
                    'messages' => [
                        ['sender' => $peerCoreId, 'body' => 'Titik kumpul di Ruang Kolaborasi YOTA pukul 09.00 WIB.', 'pinned' => true],
                    ],
                ],
                [
                    'type' => 'project',
                    'title' => 'Proyek EWS Desa Binaan (YOTA OS)',
                    'context_app' => 'os',
                    'messages' => [
                        ['sender' => $demoCoreId, 'body' => 'Update sensor ketinggian air: pengujian lapangan berjalan lancar.', 'pinned' => false],
                    ],
                ],
            ];

            foreach ($demoConversations as $convData) {
                $conv = Conversation::create([
                    'type' => $convData['type'],
                    'title' => $convData['title'],
                    'context_app' => $convData['context_app'],
                    'created_by' => $demoCoreId,
                ]);

                ConversationMember::create(['conversation_id' => $conv->id, 'core_user_id' => $demoCoreId, 'role' => 'owner']);
                ConversationMember::create(['conversation_id' => $conv->id, 'core_user_id' => $peerCoreId, 'role' => 'member']);

                foreach ($convData['messages'] as $msg) {
                    Message::create([
                        'conversation_id' => $conv->id,
                        'sender_core_user_id' => $msg['sender'],
                        'body' => $msg['body'],
                        'is_pinned' => $msg['pinned'],
                        'reactions' => [],
                    ]);
                }
            }
        }
    }
}
