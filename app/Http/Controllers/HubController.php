<?php

namespace App\Http\Controllers;

use App\Models\Community;
use App\Models\CommunityMember;
use App\Models\Connection;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\HubBanner;
use App\Models\HubMission;
use App\Models\HubMissionCompletion;
use App\Models\HubUser;
use App\Models\LocationPresence;
use App\Models\RegistrationApplication;
use App\Models\SiagaCheckin;
use App\Models\UserJourneyItem;
use App\Models\UserSkillsPassport;
use App\Models\UserPreference;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

class HubController extends Controller
{
    public function home(Request $request): Response|RedirectResponse
    {
        $user = $request->user();
        if (! $user) {
            return redirect()->route('hub.login');
        }

        $banners = Schema::hasTable('hub_banners')
            ? HubBanner::where('is_active', true)->orderBy('sort_order')->get()
            : collect();

        $missions = Schema::hasTable('hub_missions')
            ? HubMission::where('is_active', true)->get()
            : collect();

        $completedMissionIds = ($user && Schema::hasTable('hub_mission_completions'))
            ? HubMissionCompletion::where('hub_user_id', $user->id)
                ->where('completed_date', now()->toDateString())
                ->pluck('mission_id')
                ->all()
            : [];

        $todaySiaga = ($user && Schema::hasTable('siaga_checkins'))
            ? SiagaCheckin::where('hub_user_id', $user->id)
                ->where('checkin_date', now()->toDateString())
                ->first()
            : null;

        $journeyCount = $user ? UserJourneyItem::where('core_user_id', $user->core_user_id)->count() : 0;
        $xpTotal = ($journeyCount * 50) + (count($completedMissionIds) * 25);

        return Inertia::render('Beranda', [
            'upcomingEvents' => Event::where('status', 'published')
                ->orderBy('starts_at')
                ->limit(4)
                ->get(),
            'featuredCommunities' => Community::where('status', 'active')
                ->limit(4)
                ->get(),
            'banners' => $banners,
            'missions' => $missions->map(fn ($m) => [
                ...$m->toArray(),
                'completed_today' => in_array($m->id, $completedMissionIds, true),
            ]),
            'todaySiaga' => $todaySiaga,
            'xpSummary' => [
                'xp' => $xpTotal,
                'level' => max(1, (int) floor($xpTotal / 150) + 1),
                'next_level_xp' => ((int) floor($xpTotal / 150) + 1) * 150,
            ],
            'ecosystemApps' => [
                ['code' => 'hub', 'name' => 'YOTA Hub', 'desc' => 'Profil & komunitas', 'url' => config('yota.apps.hub')],
                ['code' => 'edu', 'name' => 'YOTA Edu', 'desc' => 'Kelas & sertifikat', 'url' => config('yota.apps.edu')],
                ['code' => 'os', 'name' => 'YOTA OS', 'desc' => 'Proyek & lapangan', 'url' => config('yota.apps.os')],
                ['code' => 'ruma', 'name' => 'YOTA RUMA', 'desc' => 'Pendampingan tani', 'url' => config('yota.apps.ruma')],
            ],
            'stats' => [
                'activeEvents' => Event::where('status', 'published')->count(),
                'communities' => Community::where('status', 'active')->count(),
                'journeyCount' => $journeyCount,
            ],
            'latestApplication' => $user
                ? RegistrationApplication::where('core_user_id', $user->core_user_id)->latest()->first()
                : null,
        ]);
    }

    public function activities(Request $request): Response
    {
        $user = $request->user();
        $myRegistrations = $user
            ? EventRegistration::where('core_user_id', $user->core_user_id)
                ->get()
                ->keyBy('event_id')
            : collect();

        $events = Event::where('status', 'published')
            ->orderBy('starts_at')
            ->get()
            ->map(function (Event $event) use ($myRegistrations) {
                $reg = $myRegistrations->get($event->id);

                return [
                    ...$event->toArray(),
                    'my_status' => $reg?->status,
                    'checked_in_at' => $reg?->checked_in_at,
                ];
            });

        $eduBase = rtrim((string) config('yota.apps.edu', 'https://edu.siyota.or.id'), '/');
        $eduSeminars = \Illuminate\Support\Facades\Cache::remember('hub_edu_free_seminars', 60, function () use ($eduBase) {
            try {
                $resp = \Illuminate\Support\Facades\Http::acceptJson()->timeout(3)->get($eduBase.'/api/public/free-seminars');

                return $resp->successful() ? ($resp->json('data') ?? []) : [];
            } catch (\Throwable $e) {
                return [];
            }
        });

        return Inertia::render('Kegiatan', [
            'events' => $events,
            'eduSeminars' => $eduSeminars,
            'eduBaseUrl' => $eduBase,
        ]);
    }

    public function enrollEduSeminar(Request $request, string $productId): \Symfony\Component\HttpFoundation\Response|RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null, 401);

        $eduBase = rtrim((string) config('yota.apps.edu', 'https://edu.siyota.or.id'), '/');

        try {
            $resp = \Illuminate\Support\Facades\Http::withHeaders([
                'X-Ecosystem-Key' => (string) env('ECOSYSTEM_SYNC_KEY', 'siyota-ecosystem-sync'),
            ])
                ->acceptJson()
                ->timeout(8)
                ->post($eduBase.'/api/public/free-seminars/enroll', [
                    'product_id' => $productId,
                    'core_user_id' => $user->core_user_id,
                ]);

            if ($resp->successful()) {
                UserJourneyItem::firstOrCreate(
                    [
                        'core_user_id' => $user->core_user_id,
                        'source_app' => 'edu',
                        'title' => (string) $request->input('title', 'Seminar / Kelas Live Gratis YOTA EDU'),
                    ],
                    [
                        'category' => 'Seminar & Kelas EDU',
                        'description' => 'Terdaftar melalui gerbang YOTA HUB ke YOTA EDU.',
                        'occurred_at' => now(),
                    ]
                );

                $targetUrl = (string) ($resp->json('edu_url') ?? $eduBase.'/pembelajaran-saya');

                if ($request->header('X-Inertia')) {
                    return Inertia::location($targetUrl);
                }

                return redirect()->away($targetUrl);
            }

            return back()->with('flash_error', $resp->json('message') ?? 'Gagal mendaftar kelas ke YOTA EDU.');
        } catch (\Throwable $e) {
            return back()->with('flash_error', 'Tidak dapat terhubung ke server YOTA EDU saat ini.');
        }
    }

    public function communities(Request $request): Response
    {
        $user = $request->user();
        $myMemberships = $user
            ? CommunityMember::where('core_user_id', $user->core_user_id)
                ->get()
                ->keyBy('community_id')
            : collect();

        $memberCounts = CommunityMember::where('status', 'active')
            ->selectRaw('community_id, count(*) as total')
            ->groupBy('community_id')
            ->pluck('total', 'community_id');

        $communities = Community::where('status', 'active')
            ->orderBy('pillar')
            ->get()
            ->map(function (Community $comm) use ($myMemberships, $memberCounts) {
                $member = $myMemberships->get($comm->id);

                return [
                    ...$comm->toArray(),
                    'my_status' => $member?->status,
                    'member_count' => (int) ($memberCounts[$comm->id] ?? 0),
                ];
            });

        return Inertia::render('Komunitas', [
            'communities' => $communities,
        ]);
    }

    public function discover(Request $request): Response
    {
        $user = $request->user();
        $preference = $user
            ? UserPreference::firstOrCreate(['core_user_id' => $user->core_user_id])
            : null;

        $nearbyPeers = [];
        $connections = [];

        if ($user) {
            $blockedIds = Connection::where('status', 'blocked')
                ->where(function ($q) use ($user) {
                    $q->where('requester_core_user_id', $user->core_user_id)
                        ->orWhere('addressee_core_user_id', $user->core_user_id);
                })
                ->get()
                ->flatMap(fn (Connection $c) => [$c->requester_core_user_id, $c->addressee_core_user_id])
                ->reject(fn (string $id) => $id === $user->core_user_id)
                ->values()
                ->all();

            if ($preference?->nearby_visible) {
                $nearbyPeers = HubUser::query()
                    ->where('core_user_id', '!=', $user->core_user_id)
                    ->whereNotIn('core_user_id', $blockedIds)
                    ->whereHas('preference', fn ($q) => $q->where('nearby_visible', true))
                    ->limit(10)
                    ->get(['id', 'core_user_id', 'yota_id', 'full_name', 'region', 'interests', 'membership_summary'])
                    ->map(fn (HubUser $peer) => [
                        'core_user_id' => $peer->core_user_id,
                        'full_name' => $peer->full_name,
                        'region' => $peer->region ?? 'Sekitar Anda',
                        'interests' => $peer->interests ?? [],
                        'badges' => $peer->membership_summary ?? ['Anggota YOTA'],
                        'approx_distance' => 'sekitar 2 km',
                    ]);
            }

            $rawConnections = Connection::where('status', '!=', 'blocked')
                ->where(function ($q) use ($user) {
                    $q->where('requester_core_user_id', $user->core_user_id)
                        ->orWhere('addressee_core_user_id', $user->core_user_id);
                })
                ->latest()
                ->get();

            $peerIds = $rawConnections
                ->map(fn (Connection $c) => $c->requester_core_user_id === $user->core_user_id
                    ? $c->addressee_core_user_id
                    : $c->requester_core_user_id)
                ->unique()
                ->values();

            $peersById = HubUser::whereIn('core_user_id', $peerIds)->get()->keyBy('core_user_id');

            $connections = $rawConnections->map(function (Connection $c) use ($user, $peersById) {
                $isIncoming = $c->addressee_core_user_id === $user->core_user_id;
                $otherId = $isIncoming ? $c->requester_core_user_id : $c->addressee_core_user_id;
                $other = $peersById->get($otherId);

                return [
                    'id' => $c->id,
                    'status' => $c->status,
                    'source' => $c->source,
                    'is_incoming' => $isIncoming,
                    'peer_name' => $other?->full_name ?? 'Pengguna YOTA',
                    'peer_yota_id' => $other?->yota_id ?? '',
                ];
            });
        }

        return Inertia::render('Temukan', [
            'nearbyVisible' => (bool) ($preference?->nearby_visible ?? false),
            'nearbyPeers' => $nearbyPeers,
            'connections' => $connections,
        ]);
    }

    public function toggleNearbyVisibility(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null, 401);

        $validated = $request->validate([
            'visible' => ['required', 'boolean'],
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        UserPreference::updateOrCreate(
            ['core_user_id' => $user->core_user_id],
            ['nearby_visible' => $validated['visible']]
        );

        if ($validated['visible'] && isset($validated['lat'], $validated['lng'])) {
            LocationPresence::updateOrCreate(
                ['core_user_id' => $user->core_user_id],
                [
                    'coarse_lat' => round((float) $validated['lat'], 3),
                    'coarse_lng' => round((float) $validated['lng'], 3),
                    'expires_at' => now()->addHours(2),
                ]
            );
        } elseif (! $validated['visible']) {
            LocationPresence::where('core_user_id', $user->core_user_id)->delete();
        }

        return back();
    }

    public function messages(): Response
    {
        return Inertia::render('Pesan', [
            'channels' => [
                ['id' => 'dm', 'label' => 'Pesan Pribadi', 'unread' => 1],
                ['id' => 'community', 'label' => 'Grup Komunitas', 'unread' => 2],
                ['id' => 'event', 'label' => 'Chat Kegiatan', 'unread' => 0],
                ['id' => 'project', 'label' => 'Ruang Proyek (OS)', 'unread' => 0],
            ],
        ]);
    }

    public function profile(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('Profil', [
            'journey' => $user
                ? UserJourneyItem::where('core_user_id', $user->core_user_id)
                    ->orderByDesc('occurred_at')
                    ->get()
                : [],
            'preference' => $user
                ? UserPreference::firstOrCreate(['core_user_id' => $user->core_user_id])
                : null,
            'applications' => $user
                ? RegistrationApplication::where('core_user_id', $user->core_user_id)->latest()->get()
                : [],
        ]);
    }

    public function missions(Request $request): Response
    {
        $user = $request->user();

        $missions = Schema::hasTable('hub_missions')
            ? HubMission::where('is_active', true)->orderByDesc('xp_reward')->get()
            : collect();

        $completedMissionIds = ($user && Schema::hasTable('hub_mission_completions'))
            ? HubMissionCompletion::where('hub_user_id', $user->id)
                ->where('completed_date', now()->toDateString())
                ->pluck('mission_id')
                ->all()
            : [];

        $xpTotal = $user && Schema::hasTable('hub_mission_completions')
            ? (int) HubMissionCompletion::where('hub_user_id', $user->id)
                ->join('hub_missions', 'hub_missions.id', '=', 'hub_mission_completions.mission_id')
                ->sum('hub_missions.xp_reward')
            : 0;

        return Inertia::render('Misi', [
            'missions' => $missions->map(fn ($m) => [
                ...$m->toArray(),
                'completed_today' => in_array($m->id, $completedMissionIds, true),
            ]),
            'xpSummary' => [
                'xp' => $xpTotal,
                'level' => max(1, (int) floor($xpTotal / 150) + 1),
                'next_level_xp' => ((int) floor($xpTotal / 150) + 1) * 150,
            ],
        ]);
    }

    public function completeMission(Request $request, HubMission $mission): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null, 401);

        if (Schema::hasTable('hub_mission_completions')) {
            HubMissionCompletion::firstOrCreate([
                'hub_user_id' => $user->id,
                'mission_id' => $mission->id,
                'completed_date' => now()->toDateString(),
            ]);
        }

        return back()->with('status', 'Misi berhasil diselesaikan dan XP tercatat.');
    }

    public function works(Request $request): Response
    {
        $user = $request->user();

        $works = $user
            ? UserJourneyItem::where('core_user_id', $user->core_user_id)
                ->orderByDesc('occurred_at')
                ->get()
            : collect();

        return Inertia::render('RuangKarya', [
            'works' => $works,
        ]);
    }

    public function storeWork(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null, 401);

        $validated = $request->validate([
            'title' => ['required', 'string', 'min:3', 'max:150'],
            'category' => ['required', 'string', 'max:60'],
            'description' => ['required', 'string', 'min:10', 'max:1000'],
        ], [
            'title.required' => 'Judul karya atau gagasan wajib diisi.',
            'description.required' => 'Deskripsi singkat wajib diisi.',
        ]);

        UserJourneyItem::create([
            'core_user_id' => $user->core_user_id,
            'source_app' => 'hub',
            'category' => $validated['category'],
            'title' => trim($validated['title']),
            'description' => trim($validated['description']),
            'occurred_at' => now(),
        ]);

        return back()->with('status', 'Karya dan gagasan Anda berhasil ditambahkan ke portofolio.');
    }

    public function adventureMap(Request $request): Response|RedirectResponse
    {
        $user = $request->user();
        if (! $user) {
            return redirect()->route('auth.login');
        }

        $journeyItems = Schema::hasTable('user_journey_items')
            ? UserJourneyItem::where('core_user_id', $user->core_user_id)
                ->orderByDesc('occurred_at')
                ->limit(12)
                ->get()
            : collect();

        $journeyCount = Schema::hasTable('user_journey_items')
            ? UserJourneyItem::where('core_user_id', $user->core_user_id)->count()
            : 0;
        $missionCount = Schema::hasTable('hub_mission_completions')
            ? HubMissionCompletion::where('hub_user_id', $user->id)->count()
            : 0;
        $siagaCount = Schema::hasTable('siaga_checkins')
            ? SiagaCheckin::where('hub_user_id', $user->id)->count()
            : 0;
        $eventsAttended = Schema::hasTable('event_registrations')
            ? EventRegistration::where('core_user_id', $user->core_user_id)->where('status', 'checked_in')->count()
            : 0;

        $xpTotal = ($journeyCount * 50) + ($missionCount * 25) + ($siagaCount * 15);
        $level = max(1, (int) floor($xpTotal / 150) + 1);
        $nextLevelXp = $level * 150;

        $tiers = [
            ['level' => 1, 'name' => 'Explorer', 'subtitle' => 'Green Explorer', 'min_xp' => 0, 'desc' => 'Memulai perjalanan aksi dan mengenal ekosistem YOTA HUB.'],
            ['level' => 2, 'name' => 'Builder', 'subtitle' => 'Impact Builder', 'min_xp' => 150, 'desc' => 'Aktif mengikuti kegiatan, misi harian, dan cek kesiapsiagaan.'],
            ['level' => 3, 'name' => 'Ranger', 'subtitle' => 'Resilience Ranger', 'min_xp' => 450, 'desc' => 'Konsisten berkarya, berkolaborasi, dan menjaga kebiasaan Siaga.'],
            ['level' => 4, 'name' => 'Guardian', 'subtitle' => 'Community Guardian', 'min_xp' => 900, 'desc' => 'Menggerakkan komunitas dan menjadi teladan aksi berdampak.'],
            ['level' => 5, 'name' => 'Pathfinder', 'subtitle' => 'YOTA Pathfinder', 'min_xp' => 1500, 'desc' => 'Kontributor senior dengan rekam jejak terverifikasi di ekosistem YOTA.'],
        ];

        $currentTier = collect($tiers)->filter(fn ($t) => $xpTotal >= $t['min_xp'])->last() ?? $tiers[0];

        $skillsPassport = Schema::hasTable('user_skills_passports')
            ? UserSkillsPassport::where('core_user_id', $user->core_user_id)->get()
            : collect();

        if ($skillsPassport->isEmpty()) {
            $skillsPassport = collect([
                ['skill_name' => 'Disaster Preparedness', 'score' => min(100, 35 + ($siagaCount * 15)), 'source_platform' => 'hub'],
                ['skill_name' => 'Community Engagement', 'score' => min(100, 25 + ($eventsAttended * 20)), 'source_platform' => 'hub'],
                ['skill_name' => 'Technology & Innovation', 'score' => min(100, 20 + ($journeyCount * 15)), 'source_platform' => 'os'],
                ['skill_name' => 'Leadership', 'score' => min(100, 20 + ($missionCount * 10)), 'source_platform' => 'hub'],
                ['skill_name' => 'Environmental Literacy', 'score' => min(100, 30 + ($missionCount * 10)), 'source_platform' => 'edu'],
            ]);
        }

        return Inertia::render('PetaPetualangan', [
            'xpSummary' => [
                'xp' => $xpTotal,
                'level' => $level,
                'next_level_xp' => $nextLevelXp,
                'current_tier' => $currentTier,
            ],
            'tiers' => collect($tiers)->map(fn ($t) => [
                ...$t,
                'unlocked' => $xpTotal >= $t['min_xp'],
            ])->values(),
            'stats' => [
                'missions_completed' => $missionCount,
                'siaga_checkins' => $siagaCount,
                'events_attended' => $eventsAttended,
                'works_count' => $journeyCount,
            ],
            'skillsPassport' => $skillsPassport->values(),
            'journeyItems' => $journeyItems,
        ]);
    }

    public function tickets(Request $request): Response|RedirectResponse
    {
        $user = $request->user();
        if (! $user) {
            return redirect()->route('auth.login');
        }

        $registrations = Schema::hasTable('event_registrations')
            ? EventRegistration::with('event')
                ->where('core_user_id', $user->core_user_id)
                ->latest()
                ->get()
                ->filter(fn ($r) => $r->event !== null)
                ->map(fn ($r) => [
                    'id' => $r->id,
                    'ticket_code' => 'YT-' . strtoupper(substr(str_replace('-', '', (string) $r->id), 0, 8)),
                    'status' => $r->status,
                    'checked_in_at' => $r->checked_in_at?->toIso8601String(),
                    'created_at' => $r->created_at?->toIso8601String(),
                    'event' => [
                        'id' => $r->event->id,
                        'title' => $r->event->title,
                        'category' => $r->event->category,
                        'location_name' => $r->event->location_name,
                        'is_online' => (bool) $r->event->is_online,
                        'starts_at' => $r->event->starts_at?->toIso8601String(),
                        'ends_at' => $r->event->ends_at?->toIso8601String(),
                    ],
                ])
                ->values()
            : collect();

        return Inertia::render('TiketSaya', [
            'registrations' => $registrations,
        ]);
    }

    public function updateAvatar(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null, 401);

        $request->validate([
            'avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ], [
            'avatar.required' => 'Pilih foto profil terlebih dahulu.',
            'avatar.image' => 'File harus berupa gambar (JPG, PNG, atau WEBP).',
            'avatar.max' => 'Ukuran foto maksimal 3 MB.',
        ]);

        $file = $request->file('avatar');
        $dir = public_path('uploads/avatars');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $filename = 'avatar_'.$user->id.'_'.time().'.'.$file->getClientOriginalExtension();
        $file->move($dir, $filename);

        $relativeAvatar = '/uploads/avatars/'.$filename;
        $user->update(['avatar_url' => $relativeAvatar]);

        $fullAvatar = rtrim((string) config('yota.apps.hub', 'https://hub.siyota.or.id'), '/').$relativeAvatar;
        if ($user->core_user_id) {
            try {
                \Illuminate\Support\Facades\DB::connection('core')
                    ->table('users')
                    ->where('id', $user->core_user_id)
                    ->update(['avatar_url' => $fullAvatar, 'updated_at' => now()]);
            } catch (\Throwable) {
            }
        }

        return back()->with('flash_success', 'Foto profil berhasil diperbarui.');
    }
}
