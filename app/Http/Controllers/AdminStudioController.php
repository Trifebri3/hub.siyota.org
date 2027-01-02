<?php

namespace App\Http\Controllers;

use App\Models\Community;
use App\Models\EcosystemProgramMapping;
use App\Models\EcosystemSyncEvent;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\HubAuditLog;
use App\Models\HubBanner;
use App\Models\HubFeatureToggle;
use App\Models\HubMission;
use App\Models\HubProgramConfig;
use App\Models\HubUser;
use App\Models\RegistrationApplication;
use App\Models\Report;
use App\Services\YotaCoreClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class AdminStudioController extends Controller
{
    private function authorizeAdmin(Request $request, ?string $module = null): HubUser
    {
        $user = $request->user();
        abort_unless($user !== null && $user->isAdmin(), 403, 'Akses khusus Administrator SIYOTA.');

        if ($module !== null) {
            abort_unless($user->hasAdminPermission($module), 403, 'Anda tidak memiliki izin untuk modul ini.');
        }

        return $user;
    }

    private function logAudit(HubUser $actor, string $action, ?string $targetType = null, ?string $targetId = null, array $details = []): void
    {
        if (! Schema::hasTable('hub_audit_logs')) {
            return;
        }

        HubAuditLog::create([
            'actor_user_id' => $actor->id,
            'actor_name' => $actor->full_name,
            'actor_email' => $actor->email,
            'workspace_role' => $actor->isSuperAdmin() ? 'super_admin' : 'admin',
            'action' => $action,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'details' => $details,
            'created_at' => now(),
        ]);
    }

    public function index(Request $request): Response
    {
        return $this->dashboard($request);
    }

    public function dashboard(Request $request): Response
    {
        $user = $this->authorizeAdmin($request);

        return Inertia::render('Admin/Dashboard', $this->buildSharedPayload($request, $user));
    }

    public function guide(Request $request): Response
    {
        $user = $this->authorizeAdmin($request);

        return Inertia::render('Admin/Guide', $this->buildSharedPayload($request, $user));
    }

    public function folders(Request $request, ?string $folder = null): Response
    {
        $user = $this->authorizeAdmin($request);

        return Inertia::render('Admin/Folders', array_merge(
            $this->buildSharedPayload($request, $user),
            ['selectedFolder' => $folder]
        ));
    }

    public function module(Request $request, string $module): Response
    {
        $user = $this->authorizeAdmin($request);
        $allowedModules = [
            'events', 'applications', 'attendance', 'certificates',
            'challenges', 'rewards', 'ideas', 'collaborations', 'moderation',
            'portfolio', 'onboarding', 'banners', 'landing', 'partners',
            'missions', 'resources',
        ];
        abort_unless(in_array($module, $allowedModules, true), 404);

        $superOnlyModules = ['rewards', 'banners', 'landing', 'partners'];
        if (in_array($module, $superOnlyModules, true)) {
            abort_unless($user->isSuperAdmin(), 403, 'Modul ini khusus Super Admin.');
        }

        $payload = array_merge($this->buildSharedPayload($request, $user), [
            'moduleKey' => $module,
        ]);

        if ($module === 'attendance') {
            return Inertia::render('Admin/AttendanceScanner', $payload);
        }

        return Inertia::render('Admin/ModuleList', $payload);
    }

    public function approvals(Request $request): Response
    {
        $user = $this->authorizeAdmin($request);

        return Inertia::render('Admin/Approvals', $this->buildSharedPayload($request, $user));
    }

    public function directory(Request $request): Response
    {
        $user = $this->authorizeAdmin($request);
        abort_unless($user->isSuperAdmin(), 403, 'Direktori pengguna khusus Super Admin.');

        return Inertia::render('Admin/Directory', $this->buildSharedPayload($request, $user));
    }

    public function access(Request $request): Response
    {
        $user = $this->authorizeAdmin($request);
        abort_unless($user->isSuperAdmin(), 403, 'Akses & delegasi khusus Super Admin.');

        return Inertia::render('Admin/AccessControl', $this->buildSharedPayload($request, $user));
    }

    public function audit(Request $request): Response
    {
        $user = $this->authorizeAdmin($request);

        return Inertia::render('Admin/AuditLog', $this->buildSharedPayload($request, $user));
    }

    public function analytics(Request $request): Response
    {
        $user = $this->authorizeAdmin($request);

        return Inertia::render('Admin/Analytics', $this->buildSharedPayload($request, $user));
    }

    public function integrations(Request $request): Response
    {
        $user = $this->authorizeAdmin($request);
        abort_unless($user->isSuperAdmin(), 403, 'Integrasi eksternal khusus Super Admin.');

        return Inertia::render('Admin/Integrations', $this->buildSharedPayload($request, $user));
    }

    private function buildSharedPayload(Request $request, HubUser $user): array
    {

        // Ensure default feature toggles exist when table is ready
        $featureToggles = collect();
        if (Schema::hasTable('hub_feature_toggles')) {
            if (HubFeatureToggle::count() === 0) {
                foreach (HubFeatureToggle::defaults() as $item) {
                    HubFeatureToggle::firstOrCreate(['key' => $item['key']], $item);
                }
            }
            $featureToggles = HubFeatureToggle::orderBy('name')->get();
        }

        $events = Schema::hasTable('events') ? Event::latest()->get() : collect();
        $assignedIds = is_array($user->assigned_program_ids) ? $user->assigned_program_ids : [];
        if (! $user->isSuperAdmin() && count($assignedIds) > 0) {
            $events = $events->whereIn('id', $assignedIds);
        }

        $configs = Schema::hasTable('hub_program_configs')
            ? HubProgramConfig::all()->keyBy('event_id')
            : collect();
        $mappings = Schema::hasTable('ecosystem_program_mappings')
            ? EcosystemProgramMapping::all()->keyBy('event_id')
            : collect();

        $regCounts = Schema::hasTable('event_registrations')
            ? EventRegistration::selectRaw('event_id, count(*) as total')->groupBy('event_id')->pluck('total', 'event_id')
            : collect();

        $programs = $events->map(function (Event $event) use ($configs, $mappings, $regCounts) {
            $cfg = $configs->get($event->id);
            $map = $mappings->get($event->id);

            return [
                'id' => $event->id,
                'slug' => $event->slug,
                'title' => $event->title,
                'category' => $event->category ?? 'Volunteer',
                'description' => $event->description,
                'banner_url' => $event->banner_url,
                'location_name' => $event->location_name,
                'is_online' => (bool) $event->is_online,
                'starts_at' => $event->starts_at?->format('Y-m-d\TH:i'),
                'capacity' => $event->capacity ?? 100,
                'status' => $event->status ?? 'draft',
                'applicants' => (int) ($regCounts[$event->id] ?? 0),
                'division' => $cfg?->division ?? 'Youth Development',
                'phase' => $cfg?->phase ?? ($event->status === 'published' ? 'Berjalan' : 'Fase persiapan'),
                'selection_mode' => $cfg?->selection_mode ?? 'manual',
                'reg_fields' => $cfg?->reg_fields ?? [
                    ['label' => 'Nama Lengkap', 'type' => 'Sync SIYOTA ID', 'required' => true],
                    ['label' => 'Domisili Kecamatan / Kota', 'type' => 'Short Text', 'required' => true],
                    ['label' => 'Motivasi & Ketersediaan', 'type' => 'Long Text', 'required' => true],
                ],
                'journey_steps' => $cfg?->journey_steps ?? ['Pendaftaran', 'Onboarding', 'Aksi Lapangan', 'Evaluasi & Sertifikat'],
                'onboarding_config' => $cfg?->onboarding_config ?? ['quiz_enabled' => true, 'ice_breaking' => 'Eksplorasi minat & peran'],
                'attendance_config' => $cfg?->attendance_config ?? ['qr_enabled' => true, 'geo_enabled' => false, 'radius_m' => 150],
                'gamification_config' => $cfg?->gamification_config ?? ['xp_completion' => 100, 'badge_name' => 'Kontributor Aktif'],
                'communication_config' => $cfg?->communication_config ?? ['auto_email' => true, 'announcement' => ''],
                'certificate_config' => $cfg?->certificate_config ?? ['enabled' => true, 'min_attendance' => 1],
                'team_access' => $cfg?->team_access ?? [],
                'integration' => [
                    'os_connected' => (bool) ($map?->os_connected ?? false),
                    'os_project_id' => $map?->os_project_id ?? '',
                    'os_project_name' => $map?->os_project_name ?? '',
                    'edu_connected' => (bool) ($map?->edu_connected ?? false),
                    'edu_course_id' => $map?->edu_course_id ?? '',
                    'edu_course_name' => $map?->edu_course_name ?? '',
                    'edu_required_before_impl' => (bool) ($map?->edu_required_before_impl ?? true),
                    'sync_categories' => $map?->sync_categories ?? ['project_membership', 'task_completion', 'attendance', 'learning_progress', 'certificates', 'xp_achievements'],
                ],
            ];
        })->values();

        $applications = Schema::hasTable('registration_applications')
            ? RegistrationApplication::latest()->limit(50)->get()->map(fn ($a) => [
                'id' => $a->id,
                'source' => 'application',
                'full_name' => $a->full_name ?? 'Calon Anggota',
                'email' => $a->email ?? '-',
                'program' => $a->program_interest ?? 'Keanggotaan YOTA',
                'region' => $a->city ?? '-',
                'status' => $a->status ?? 'submitted',
                'created_at' => $a->created_at?->toIso8601String(),
            ])
            : collect();

        $hubUsers = ($user->isSuperAdmin() && Schema::hasTable('hub_users'))
            ? HubUser::latest()->limit(60)->get()->map(fn (HubUser $u) => [
                'id' => $u->id,
                'yota_id' => $u->yota_id,
                'full_name' => $u->full_name,
                'email' => $u->email,
                'region' => $u->region ?? '-',
                'role' => $u->isSuperAdmin() ? 'super_admin' : ($u->role ?? 'member'),
                'admin_permissions' => $u->admin_permissions ?? ['overview', 'programs', 'people', 'content', 'analytics'],
                'assigned_program_ids' => $u->assigned_program_ids ?? [],
                'account_status' => $u->account_status ?? 'active',
            ])
            : collect();

        $pendingApps = Schema::hasTable('registration_applications')
            ? RegistrationApplication::where('status', 'submitted')->count()
            : 0;

        $registrationsList = Schema::hasTable('event_registrations')
            ? EventRegistration::with('event')->latest()->limit(80)->get()->map(fn ($r) => [
                'id' => $r->id,
                'event_id' => $r->event_id,
                'core_user_id' => $r->core_user_id,
                'qr_token' => $r->qr_token ?? ('YT-' . strtoupper(substr((string) $r->id, 0, 8))),
                'ticket_code' => $r->ticket_code ?? ('YT-' . strtoupper(substr((string) $r->id, 0, 8))),
                'status' => $r->status,
                'checked_in_at' => $r->checked_in_at?->format('H:i'),
                'event_title' => $r->event?->title ?? '-',
            ])->values()
            : collect();

        return [
            'workspaceMode' => $request->is('super-admin*') && $user->isSuperAdmin() ? 'super_admin' : ($user->isSuperAdmin() ? 'super_admin' : 'admin'),
            'stats' => [
                'active_programs' => $programs->where('status', 'published')->count(),
                'total_programs' => $programs->count(),
                'participants' => Schema::hasTable('hub_users') ? HubUser::count() : 0,
                'communities' => Schema::hasTable('communities') ? Community::count() : 0,
                'pending_review' => $pendingApps,
                'registrations' => Schema::hasTable('event_registrations') ? EventRegistration::count() : 0,
            ],
            'programs' => $programs,
            'applications' => $applications,
            'hubUsers' => $hubUsers,
            'banners' => Schema::hasTable('hub_banners') ? HubBanner::orderBy('sort_order')->get() : [],
            'missions' => Schema::hasTable('hub_missions') ? HubMission::latest()->get() : [],
            'featureToggles' => $user->isSuperAdmin() ? $featureToggles : [],
            'registrationsList' => $registrationsList,
            'reports' => Schema::hasTable('reports') ? Report::latest()->limit(30)->get() : [],
            'auditLogs' => Schema::hasTable('hub_audit_logs')
                ? ($user->isSuperAdmin()
                    ? HubAuditLog::latest('created_at')->limit(50)->get()
                    : HubAuditLog::where('actor_user_id', $user->id)->latest('created_at')->limit(30)->get())
                : [],
            'ecosystemStats' => $user->isSuperAdmin() ? [
                'os_synced' => Schema::hasTable('ecosystem_sync_events') ? EcosystemSyncEvent::where('source_platform', 'os')->count() : 0,
                'edu_synced' => Schema::hasTable('ecosystem_sync_events') ? EcosystemSyncEvent::where('source_platform', 'edu')->count() : 0,
                'id_synced' => Schema::hasTable('hub_users') ? HubUser::count() : 0,
                'pending_events' => Schema::hasTable('ecosystem_sync_events') ? EcosystemSyncEvent::where('status', 'pending')->count() : 0,
                'failed_events' => Schema::hasTable('ecosystem_sync_events') ? EcosystemSyncEvent::where('status', 'failed')->count() : 0,
                'recent_events' => Schema::hasTable('ecosystem_sync_events') ? EcosystemSyncEvent::latest()->limit(10)->get() : [],
            ] : ['os_synced' => 0, 'edu_synced' => 0, 'id_synced' => 0, 'pending_events' => 0, 'failed_events' => 0, 'recent_events' => []],
        ];
    }

    public function storeProgram(Request $request): RedirectResponse
    {
        $user = $this->authorizeAdmin($request, 'programs');

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'category' => ['required', 'string', 'max:60'],
            'division' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:2000'],
            'location_name' => ['nullable', 'string', 'max:160'],
            'is_online' => ['boolean'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'banner' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $bannerUrl = null;
        if ($request->hasFile('banner')) {
            $file = $request->file('banner');
            $dir = public_path('uploads/banners');
            if (! is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            $filename = 'event_'.time().'_'.Str::random(8).'.'.$file->getClientOriginalExtension();
            $file->move($dir, $filename);
            $bannerUrl = '/uploads/banners/'.$filename;
        }

        $event = Event::create([
            'title' => $validated['title'],
            'slug' => Str::slug($validated['title']) . '-' . Str::lower(Str::random(4)),
            'category' => $validated['category'],
            'visibility' => 'public',
            'description' => $validated['description'] ?? 'Program aksi dan kolaborasi YOTA HUB.',
            'banner_url' => $bannerUrl,
            'location_name' => $validated['location_name'] ?? 'Bandung / Online',
            'is_online' => (bool) ($validated['is_online'] ?? false),
            'capacity' => $validated['capacity'] ?? 100,
            'status' => 'draft',
            'created_by' => $user->core_user_id,
        ]);

        if (Schema::hasTable('hub_program_configs')) {
            HubProgramConfig::create([
                'event_id' => $event->id,
                'division' => $validated['division'] ?? 'Youth Development',
                'phase' => 'Fase persiapan',
                'selection_mode' => 'manual',
            ]);
        }

        $this->logAudit($user, "Membuat program baru: {$event->title}", 'event', (string) $event->id);

        return back()->with('flash_success', 'Program baru berhasil dibuat dan siap dikonfigurasi di Studio.');
    }

    public function toggleProgramStatus(Request $request, Event $event): RedirectResponse
    {
        $user = $this->authorizeAdmin($request, 'programs');
        $nextStatus = $event->status === 'published' ? 'draft' : 'published';
        $event->update(['status' => $nextStatus]);

        if ($nextStatus === 'published') {
            $kind = \App\Services\HubEmailService::resolveKindFromCategory($event->category);
            app(\App\Services\HubEmailService::class)->notifyNewContent($kind, [
                'title' => $event->title,
                'description' => $event->description,
                'category' => $event->category,
                'location' => $event->is_online ? 'Online' : ($event->location_name ?: 'Bandung / Hybrid'),
                'starts_at' => $event->starts_at?->format('d M Y H:i'),
                'cta_url' => rtrim((string) config('app.url', 'https://hub.siyota.or.id'), '/').'/kegiatan',
                'actor_id' => $user->id,
                'actor_name' => $user->full_name,
            ]);
        }

        $this->logAudit($user, "Mengubah status program {$event->title} menjadi {$nextStatus}", 'event', (string) $event->id);

        return back()->with('flash_success', "Status program diperbarui menjadi {$nextStatus}.");
    }

    public function saveProgramConfig(Request $request, Event $event): RedirectResponse
    {
        $user = $this->authorizeAdmin($request, 'programs');

        $validated = $request->validate([
            'title' => ['sometimes', 'string', 'max:160'],
            'category' => ['sometimes', 'string', 'max:60'],
            'description' => ['nullable', 'string', 'max:2000'],
            'location_name' => ['nullable', 'string', 'max:160'],
            'is_online' => ['sometimes', 'boolean'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'division' => ['nullable', 'string', 'max:100'],
            'phase' => ['nullable', 'string', 'max:80'],
            'selection_mode' => ['nullable', 'string', 'max:40'],
            'reg_fields' => ['nullable', 'array'],
            'journey_steps' => ['nullable', 'array'],
            'onboarding_config' => ['nullable', 'array'],
            'attendance_config' => ['nullable', 'array'],
            'gamification_config' => ['nullable', 'array'],
            'communication_config' => ['nullable', 'array'],
            'certificate_config' => ['nullable', 'array'],
            'team_access' => ['nullable', 'array'],
        ]);

        $event->update(array_intersect_key($validated, array_flip([
            'title', 'category', 'description', 'location_name', 'is_online', 'capacity',
        ])));

        if (Schema::hasTable('hub_program_configs')) {
            HubProgramConfig::updateOrCreate(
                ['event_id' => $event->id],
                array_intersect_key($validated, array_flip([
                    'division', 'phase', 'selection_mode', 'reg_fields', 'journey_steps',
                    'onboarding_config', 'attendance_config', 'gamification_config',
                    'communication_config', 'certificate_config', 'team_access',
                ]))
            );
        }

        $this->logAudit($user, "Memperbarui konfigurasi Studio: {$event->title}", 'event', (string) $event->id);

        return back()->with('flash_success', 'Konfigurasi Program Management Studio berhasil disimpan.');
    }

    public function bulkPeopleAction(Request $request): RedirectResponse
    {
        $user = $this->authorizeAdmin($request, 'people');

        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['string'],
            'action' => ['required', 'in:approve,reject'],
        ]);

        $status = $validated['action'] === 'approve' ? 'approved' : 'rejected';

        if (Schema::hasTable('registration_applications')) {
            RegistrationApplication::whereIn('id', $validated['ids'])->update(['status' => $status]);
        }

        $count = count($validated['ids']);
        $this->logAudit($user, "Aksi massal ({$status}) pada {$count} pengajuan peserta", 'registration_application');

        return back()->with('flash_success', "{$count} data peserta berhasil diperbarui menjadi {$status}.");
    }

    public function updateUserAccess(Request $request, HubUser $hubUser): RedirectResponse
    {
        $actor = $this->authorizeAdmin($request, 'access');
        abort_unless($actor->isSuperAdmin(), 403, 'Hanya Super Admin yang dapat mengubah role & permission.');

        $validated = $request->validate([
            'role' => ['required', 'in:member,admin,super_admin'],
            'admin_permissions' => ['nullable', 'array'],
            'assigned_program_ids' => ['nullable', 'array'],
        ]);

        $hubUser->update([
            'role' => $validated['role'],
            'admin_permissions' => $validated['admin_permissions'] ?? ['overview', 'programs', 'people', 'content', 'analytics'],
            'assigned_program_ids' => $validated['assigned_program_ids'] ?? [],
        ]);

        $this->logAudit($actor, "Mengubah role {$hubUser->email} menjadi {$validated['role']}", 'hub_user', (string) $hubUser->id);

        return back()->with('flash_success', "Hak akses {$hubUser->full_name} berhasil diperbarui.");
    }

    public function toggleFeature(Request $request, string $key): RedirectResponse
    {
        $actor = $this->authorizeAdmin($request, 'system');
        abort_unless($actor->isSuperAdmin(), 403, 'Hanya Super Admin yang dapat mengatur Global Feature Control.');

        $feature = HubFeatureToggle::where('key', $key)->firstOrFail();
        $feature->update([
            'is_enabled' => ! $feature->is_enabled,
            'updated_by' => $actor->id,
        ]);

        $statusText = $feature->is_enabled ? 'mengaktifkan' : 'menonaktifkan';
        $this->logAudit($actor, "Super Admin {$statusText} fitur {$feature->name}", 'feature_toggle', $key);

        return back()->with('flash_success', "Fitur {$feature->name} berhasil diperbarui.");
    }

    public function storeBanner(Request $request): RedirectResponse
    {
        $user = $this->authorizeAdmin($request, 'content');

        $validated = $request->validate([
            'badge' => ['nullable', 'string', 'max:60'],
            'title' => ['required', 'string', 'max:160'],
            'subtitle' => ['nullable', 'string', 'max:500'],
            'cta_label' => ['required', 'string', 'max:60'],
            'cta_url' => ['required', 'string', 'max:300'],
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'is_active' => ['boolean'],
        ], [
            'image.required' => 'Gambar banner wajib diunggah.',
            'image.image' => 'File harus berupa gambar (JPG, PNG, atau WEBP).',
            'image.max' => 'Ukuran gambar maksimal 5 MB.',
        ]);

        $file = $request->file('image');
        $dir = public_path('uploads/banners');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $filename = 'banner_'.time().'_'.Str::random(8).'.'.$file->getClientOriginalExtension();
        $file->move($dir, $filename);

        $banner = HubBanner::create([
            'badge' => $validated['badge'] ?? 'Info YOTA',
            'title' => $validated['title'],
            'subtitle' => $validated['subtitle'] ?? null,
            'cta_label' => $validated['cta_label'],
            'cta_url' => $validated['cta_url'],
            'image_url' => '/uploads/banners/'.$filename,
            'is_active' => $validated['is_active'] ?? true,
            'sort_order' => HubBanner::count() + 1,
        ]);

        $this->logAudit($user, "Menambahkan banner: {$banner->title}", 'hub_banner', (string) $banner->id);

        return back()->with('flash_success', 'Banner Beranda berhasil ditambahkan.');
    }

    public function toggleBanner(Request $request, HubBanner $banner): RedirectResponse
    {
        $user = $this->authorizeAdmin($request, 'content');
        $banner->update(['is_active' => ! $banner->is_active]);
        $this->logAudit($user, "Mengubah status banner: {$banner->title}", 'hub_banner', (string) $banner->id);

        return back()->with('flash_success', 'Status banner diperbarui.');
    }

    public function destroyBanner(Request $request, HubBanner $banner): RedirectResponse
    {
        $user = $this->authorizeAdmin($request, 'content');
        $title = $banner->title;
        $banner->delete();
        $this->logAudit($user, "Menghapus banner: {$title}", 'hub_banner');

        return back()->with('flash_success', 'Banner dihapus.');
    }

    public function storeMission(Request $request): RedirectResponse
    {
        $user = $this->authorizeAdmin($request, 'experience');

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'category' => ['required', 'in:beranda,jelajah,siaga,komunitas'],
            'xp_reward' => ['required', 'integer', 'min:5', 'max:500'],
            'target_url' => ['required', 'string', 'max:200'],
        ]);

        $mission = HubMission::create([
            ...$validated,
            'is_active' => true,
        ]);

        $this->logAudit($user, "Menambahkan misi: {$mission->title}", 'hub_mission', (string) $mission->id);

        return back()->with('flash_success', 'Misi baru berhasil ditambahkan.');
    }

    public function toggleMission(Request $request, HubMission $mission): RedirectResponse
    {
        $user = $this->authorizeAdmin($request, 'experience');
        $mission->update(['is_active' => ! $mission->is_active]);
        $this->logAudit($user, "Mengubah status misi: {$mission->title}", 'hub_mission', (string) $mission->id);

        return back()->with('flash_success', "Status misi diperbarui.");
    }

    public function resolveReport(Request $request, Report $report): RedirectResponse
    {
        $user = $this->authorizeAdmin($request, 'people');
        $report->update(['status' => 'resolved']);
        $this->logAudit($user, "Menyelesaikan laporan moderasi ({$report->reason})", 'report', (string) $report->id);

        return back()->with('flash_success', 'Laporan moderasi ditandai selesai.');
    }

    public function manualCheckin(Request $request, EventRegistration $registration): RedirectResponse
    {
        $user = $this->authorizeAdmin($request, 'programs');
        $registration->update([
            'status' => 'checked_in',
            'checked_in_at' => now(),
        ]);
        $this->logAudit($user, "Verifikasi manual presensi peserta ({$registration->id})", 'event_registration', (string) $registration->id);

        return back()->with('flash_success', 'Presensi peserta berhasil diverifikasi secara manual.');
    }

    public function scanQr(Request $request): RedirectResponse
    {
        $actor = $this->authorizeAdmin($request, 'programs');

        $validated = $request->validate([
            'event_id' => ['required', 'uuid'],
            'qr_code' => ['required', 'string', 'max:255'],
        ]);

        $raw = trim($validated['qr_code']);
        $registration = null;

        // 1. Match by exact registration UUID
        if (Str::isUuid($raw)) {
            $registration = EventRegistration::where('event_id', $validated['event_id'])
                ->where('id', $raw)
                ->first();
        }

        // 2. Match by ticket code YT-XXXXXXXX (first 8 hex chars of registration UUID)
        if (! $registration && preg_match('/YT-([A-F0-9]{8})/i', $raw, $m)) {
            $prefix = strtolower($m[1]);
            $registration = EventRegistration::where('event_id', $validated['event_id'])
                ->get()
                ->first(fn ($r) => str_starts_with(str_replace('-', '', strtolower((string) $r->id)), $prefix));
        }

        // 3. Match by participant's personal YOTA QR token
        if (! $registration) {
            $participant = HubUser::where('qr_token', $raw)->first();
            if ($participant) {
                $registration = EventRegistration::where('event_id', $validated['event_id'])
                    ->where('core_user_id', $participant->core_user_id)
                    ->first();
            }
        }

        if (! $registration) {
            return back()->with('flash_error', "QR / kode tiket '{$raw}' tidak ditemukan pada daftar peserta kegiatan ini.");
        }

        $registration->update([
            'status' => 'checked_in',
            'checked_in_at' => now(),
        ]);

        $this->logAudit($actor, "Scan QR presensi berhasil untuk peserta ({$registration->id})", 'event_registration', (string) $registration->id);

        return back()->with('flash_success', 'Scan QR berhasil! Presensi peserta telah terverifikasi.');
    }

    public function storeHubUser(Request $request, YotaCoreClient $coreClient): RedirectResponse
    {
        $actor = $this->authorizeAdmin($request);
        abort_unless($actor->isSuperAdmin(), 403, 'Hanya Super Admin yang dapat membuat akun pengguna.');

        $validated = $request->validate([
            'full_name' => ['required', 'string', 'min:3', 'max:150'],
            'email' => ['required', 'email', 'max:190'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', 'in:member,admin,super_admin'],
            'region' => ['nullable', 'string', 'max:120'],
        ]);

        $email = strtolower(trim($validated['email']));
        $result = $coreClient->registerUser([
            'full_name' => trim($validated['full_name']),
            'email' => $email,
            'password' => $validated['password'],
        ]);

        if (! ($result['ok'] ?? false)) {
            return back()->with('flash_error', $result['message'] ?? 'Gagal membuat akun di SIYOTA Core.');
        }

        $coreUser = $result['data'] ?? [];
        $coreUserId = (string) ($coreUser['id'] ?? Str::uuid());

        $hubUser = HubUser::updateOrCreate(
            ['core_user_id' => $coreUserId],
            [
                'yota_id' => (string) ($coreUser['yota_id'] ?? 'YT-SSO'),
                'full_name' => (string) ($coreUser['full_name'] ?? trim($validated['full_name'])),
                'email' => (string) ($coreUser['email'] ?? $email),
                'region' => ! empty($validated['region']) ? trim($validated['region']) : null,
                'role' => $validated['role'],
                'account_status' => 'active',
                'qr_token' => 'yota_qr_'.Str::random(32),
            ]
        );

        $this->logAudit($actor, "Membuat & sinkron akun {$hubUser->email} ({$hubUser->role}) ke SIYOTA Core", 'hub_user', (string) $hubUser->id);

        return back()->with('flash_success', "Akun {$hubUser->full_name} berhasil dibuat dan disinkronkan ke SIYOTA Core.");
    }

    public function impersonateUser(Request $request, HubUser $hubUser): RedirectResponse
    {
        $actor = $this->authorizeAdmin($request);
        abort_unless($actor->isSuperAdmin(), 403, 'Hanya Super Admin yang dapat melakukan impersonate.');

        if ($actor->id === $hubUser->id) {
            return back()->with('flash_error', 'Anda sudah masuk menggunakan akun ini.');
        }

        if (! $request->session()->has('impersonator_user_id')) {
            $request->session()->put([
                'impersonator_user_id' => $actor->id,
                'impersonator_name' => $actor->full_name,
            ]);
        }

        $this->logAudit($actor, "Memulai impersonate ke {$hubUser->full_name} ({$hubUser->email})", 'hub_user', (string) $hubUser->id);

        Auth::login($hubUser, remember: false);
        $request->session()->regenerate();

        return redirect()->route('hub.home')->with('flash_success', "Sekarang Anda melihat YOTA HUB sebagai {$hubUser->full_name}.");
    }

    public function stopImpersonate(Request $request): RedirectResponse
    {
        $impersonatorId = $request->session()->pull('impersonator_user_id');
        $request->session()->forget('impersonator_name');

        abort_unless($impersonatorId, 403, 'Tidak sedang dalam mode impersonate.');

        $superAdmin = HubUser::findOrFail($impersonatorId);

        Auth::login($superAdmin, remember: true);
        $request->session()->regenerate();

        $this->logAudit($superAdmin, 'Mengakhiri sesi impersonate dan kembali ke Super Admin', 'hub_user', (string) $superAdmin->id);

        return redirect('/admin/directory')->with('flash_success', 'Berhasil kembali ke akun Super Admin.');
    }
}
