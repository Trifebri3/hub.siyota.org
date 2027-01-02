<?php

namespace App\Http\Controllers;

use App\Models\EventRegistration;
use App\Models\HubAuditLog;
use App\Services\HubRbacService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class HubV7UserController extends Controller
{
    public function switchMode(Request $request, HubRbacService $rbac): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null, 401);

        $validated = $request->validate([
            'mode' => ['required', 'in:user,admin,super_admin'],
        ]);

        $targetMode = $validated['mode'];
        if ($targetMode === 'super_admin' && ! $rbac->isSuperAdminRole($user)) {
            abort(403, 'Hanya Super Admin yang dapat masuk ke workspace Super Admin.');
        }
        if ($targetMode === 'admin' && ! $rbac->isAdminRole($user)) {
            abort(403, 'Anda tidak memiliki akses Admin Program.');
        }

        $request->session()->put(HubRbacService::SESSION_MODE_KEY, $targetMode);

        if (Schema::hasTable('hub_audit_logs')) {
            HubAuditLog::create([
                'id' => (string) Str::uuid(),
                'actor_id' => $user->id,
                'actor_name' => $user->full_name,
                'action' => 'workspace.mode_switched',
                'target_type' => 'hub_user',
                'target_id' => $user->id,
                'metadata' => ['mode' => $targetMode],
            ]);
        }

        return match ($targetMode) {
            'super_admin' => redirect('/super-admin')->with('flash_success', 'Beralih ke Workspace Super Admin.'),
            'admin' => redirect('/admin')->with('flash_success', 'Beralih ke Workspace Admin Program.'),
            default => redirect('/')->with('flash_success', 'Mode user aktif. Hak administratif dinonaktifkan pada sesi ini.'),
        };
    }

    public function onboarding(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user !== null, 401);

        return Inertia::render('Onboarding', [
            'availableInterests' => [
                'Lingkungan & Iklim',
                'Kesiapsiagaan Bencana',
                'Pendidikan & Literasi',
                'Teknologi Tepat Guna',
                'Kesehatan Komunitas',
                'Kewirausahaan Sosial',
            ],
        ]);
    }

    public function saveOnboarding(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null, 401);

        $validated = $request->validate([
            'region' => ['required', 'string', 'max:120'],
            'bio' => ['nullable', 'string', 'max:400'],
            'interests' => ['required', 'array', 'min:1', 'max:6'],
            'interests.*' => ['string', 'max:80'],
        ]);

        $user->update([
            'region' => $validated['region'],
            'bio' => $validated['bio'] ?? $user->bio,
            'interests' => $validated['interests'],
        ]);

        return redirect('/')->with('flash_success', 'Profil perjalanan Anda berhasil disimpan.');
    }

    public function activities(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user !== null, 401);

        $registrations = (Schema::hasTable('event_registrations') && ! empty($user->core_user_id))
            ? EventRegistration::with('event')
                ->where('core_user_id', $user->core_user_id)
                ->latest()
                ->get()
            : collect();

        $checkins = Schema::hasTable('checkpoint_checkins')
            ? DB::table('checkpoint_checkins')
                ->where('hub_user_id', $user->id)
                ->orderByDesc('checked_in_at')
                ->get()
            : collect();

        $bioTagCertificate = app(\App\Services\BioTagSyncClient::class)->getAdoptionsByYotaId($user->yota_id);

        return Inertia::render('AktivitasSaya', [
            'registrations' => $registrations,
            'checkpointCheckins' => $checkins,
            'bioTagCertificate' => $bioTagCertificate,
        ]);
    }

    public function credentials(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user !== null, 401);

        $credentials = Schema::hasTable('issued_credentials')
            ? DB::table('issued_credentials')
                ->where('hub_user_id', $user->id)
                ->orderByDesc('issued_at')
                ->get()
            : collect();

        $bioTagCertificate = app(\App\Services\BioTagSyncClient::class)->getAdoptionsByYotaId($user->yota_id);

        return Inertia::render('Kredensial', [
            'credentials' => $credentials,
            'bioTagCertificate' => $bioTagCertificate,
            'bioTagUrl' => config('yota.apps.biotag', 'https://biotag.siyota.or.id'),
        ]);
    }

    public function bioTagAdoptions(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user !== null, 401);

        $bioTagCertificate = app(\App\Services\BioTagSyncClient::class)->getAdoptionsByYotaId($user->yota_id);

        return Inertia::render('AdopsiPohon', [
            'certificate' => $bioTagCertificate,
            'bioTagUrl' => config('yota.apps.biotag', 'https://biotag.siyota.or.id'),
        ]);
    }

    public function adoptBioTagTree(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null, 401);

        $validated = $request->validate([
            'mode' => ['required', 'in:free,paid'],
            'tree_code' => ['nullable', 'string', 'max:40'],
            'organization_name' => ['nullable', 'string', 'max:160'],
        ]);

        $result = app(\App\Services\BioTagSyncClient::class)->adoptTree(
            $user,
            $validated['mode'],
            $validated['tree_code'] ?? null,
            $validated['organization_name'] ?? null,
        );

        return back()->with($result['ok'] ? 'flash_success' : 'flash_error', $result['message']);
    }

    public function challenges(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user !== null, 401);

        $challenges = Schema::hasTable('challenges')
            ? DB::table('challenges')->where('status', 'published')->orderByDesc('created_at')->get()
            : collect();

        $mySubmissions = Schema::hasTable('challenge_submissions')
            ? DB::table('challenge_submissions')->where('hub_user_id', $user->id)->orderByDesc('created_at')->get()
            : collect();

        return Inertia::render('Challenge', [
            'challenges' => $challenges,
            'mySubmissions' => $mySubmissions,
        ]);
    }

    public function submitChallenge(Request $request, string $challengeId): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null, 401);

        $challenge = DB::table('challenges')->where('id', $challengeId)->where('status', 'published')->first();
        abort_unless($challenge !== null, 404);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'summary' => ['required', 'string', 'max:2000'],
            'submission_url' => ['nullable', 'url', 'max:500'],
        ]);

        DB::table('challenge_submissions')->insert([
            'id' => (string) Str::uuid(),
            'challenge_id' => $challenge->id,
            'hub_user_id' => $user->id,
            'title' => $validated['title'],
            'summary' => $validated['summary'],
            'submission_url' => $validated['submission_url'] ?? null,
            'status' => 'submitted',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('flash_success', 'Karya / submission challenge berhasil dikirim untuk dinilai.');
    }

    public function ideaRoom(Request $request, string $slug): Response
    {
        $user = $request->user();
        abort_unless($user !== null, 401);

        $idea = DB::table('idea_rooms')->where('slug', $slug)->first();
        abort_unless($idea !== null, 404);

        $members = DB::table('idea_members')
            ->join('hub_users', 'hub_users.id', '=', 'idea_members.hub_user_id')
            ->where('idea_members.idea_room_id', $idea->id)
            ->select('idea_members.*', 'hub_users.full_name', 'hub_users.yota_id', 'hub_users.avatar_url')
            ->get();

        $updates = DB::table('idea_progress_updates')
            ->join('hub_users', 'hub_users.id', '=', 'idea_progress_updates.hub_user_id')
            ->where('idea_progress_updates.idea_room_id', $idea->id)
            ->select('idea_progress_updates.*', 'hub_users.full_name')
            ->orderByDesc('idea_progress_updates.created_at')
            ->get();

        return Inertia::render('IdeaRoom', [
            'idea' => $idea,
            'members' => $members,
            'updates' => $updates,
            'isOwner' => $idea->creator_user_id === $user->id,
        ]);
    }

    public function requestJoinIdea(Request $request, string $ideaId): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null, 401);

        $idea = DB::table('idea_rooms')->where('id', $ideaId)->first();
        abort_unless($idea !== null, 404);

        DB::table('idea_members')->updateOrInsert(
            ['idea_room_id' => $idea->id, 'hub_user_id' => $user->id],
            ['id' => (string) Str::uuid(), 'role' => 'collaborator', 'membership_status' => 'requested', 'updated_at' => now(), 'created_at' => now()]
        );

        return back()->with('flash_success', 'Permintaan bergabung ke ruang ide telah dikirim.');
    }

    public function postIdeaProgress(Request $request, string $ideaId): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null, 401);

        $idea = DB::table('idea_rooms')->where('id', $ideaId)->first();
        abort_unless($idea !== null, 404);

        $isMember = $idea->creator_user_id === $user->id || DB::table('idea_members')
            ->where('idea_room_id', $idea->id)
            ->where('hub_user_id', $user->id)
            ->where('membership_status', 'active')
            ->exists();
        abort_unless($isMember, 403, 'Hanya anggota aktif ruang ide yang dapat mengirim pembaruan progres.');

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'notes' => ['required', 'string', 'max:2000'],
            'milestone_pct' => ['required', 'integer', 'min:0', 'max:100'],
        ]);

        DB::table('idea_progress_updates')->insert([
            'id' => (string) Str::uuid(),
            'idea_room_id' => $idea->id,
            'hub_user_id' => $user->id,
            'title' => $validated['title'],
            'notes' => $validated['notes'],
            'milestone_pct' => $validated['milestone_pct'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('flash_success', 'Pembaruan progres ide berhasil dicatat.');
    }

    public function requestOfficialCollaborator(Request $request, string $ideaId): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null, 401);

        $idea = DB::table('idea_rooms')->where('id', $ideaId)->where('creator_user_id', $user->id)->first();
        abort_unless($idea !== null, 403);

        DB::table('idea_rooms')->where('id', $idea->id)->update([
            'official_collaborator_status' => 'pending',
            'updated_at' => now(),
        ]);

        if (Schema::hasTable('approval_requests')) {
            DB::table('approval_requests')->insert([
                'id' => (string) Str::uuid(),
                'request_type' => 'official_collaborator',
                'target_type' => 'idea_room',
                'target_id' => $idea->id,
                'program_folder_id' => $idea->program_folder_id,
                'requested_by' => $user->id,
                'title' => 'Pengajuan Official Collaborator: '.$idea->title,
                'status' => 'pending',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return back()->with('flash_success', 'Pengajuan Official Collaborator dikirim untuk persetujuan Admin.');
    }

    public function rewards(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user !== null, 401);

        $items = Schema::hasTable('reward_items')
            ? DB::table('reward_items')->where('is_active', true)->orderBy('points_cost')->get()
            : collect();

        $redemptions = Schema::hasTable('reward_redemptions')
            ? DB::table('reward_redemptions')
                ->join('reward_items', 'reward_items.id', '=', 'reward_redemptions.reward_item_id')
                ->where('reward_redemptions.hub_user_id', $user->id)
                ->select('reward_redemptions.*', 'reward_items.title as item_title')
                ->orderByDesc('reward_redemptions.created_at')
                ->get()
            : collect();

        return Inertia::render('Rewards', [
            'rewardItems' => $items,
            'redemptions' => $redemptions,
        ]);
    }

    public function redeemReward(Request $request, string $rewardId): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null, 401);

        $item = DB::table('reward_items')->where('id', $rewardId)->where('is_active', true)->first();
        abort_unless($item !== null && $item->stock > 0, 422, 'Reward tidak tersedia atau stok habis.');

        DB::transaction(function () use ($item, $user): void {
            DB::table('reward_items')->where('id', $item->id)->decrement('stock');
            DB::table('reward_redemptions')->insert([
                'id' => (string) Str::uuid(),
                'reward_item_id' => $item->id,
                'hub_user_id' => $user->id,
                'points_spent' => $item->points_cost,
                'status' => 'requested',
                'redemption_code' => 'RDM-'.strtoupper(Str::random(8)),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        return back()->with('flash_success', 'Penukaran reward berhasil diajukan.');
    }
}
