<?php

namespace App\Http\Controllers;

use App\Models\EventRegistration;
use App\Models\HubPublication;
use App\Models\HubUser;
use App\Models\UserJourneyItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class HubPublicationController extends Controller
{
    public function index(Request $request): Response|RedirectResponse
    {
        $user = $request->user();
        if (! $user) {
            return redirect()->route('hub.login');
        }

        [$eligibleEvents, $eligibleProjects] = $this->getEligibleSources($user);

        if (Schema::hasTable('hub_publications')) {
            $this->reconcileWithOmc($user);
        }

        $publications = Schema::hasTable('hub_publications')
            ? HubPublication::with('collaboratorUsers:id,full_name,email,yota_id')
                ->where(function ($q) use ($user) {
                    $q->where('author_user_id', (string) $user->id)
                        ->orWhereHas('collaborators', fn ($c) => $c->where('hub_user_id', (string) $user->id));
                })
                ->latest('updated_at')
                ->get()
                ->map(fn (HubPublication $p) => [
                    'id' => $p->id,
                    'author_user_id' => $p->author_user_id,
                    'author_name' => $p->author_name,
                    'is_owner' => (string) $p->author_user_id === (string) $user->id,
                    'kind' => $p->kind,
                    'is_official' => (bool) $p->is_official,
                    'source_type' => $p->source_type,
                    'source_id' => $p->source_id,
                    'source_title' => $p->source_title,
                    'title' => $p->title,
                    'summary' => $p->summary,
                    'content' => $p->content,
                    'scientific_sections' => $p->scientific_sections,
                    'banner_url' => $p->banner_url,
                    'status' => $p->status,
                    'reviewer_notes' => $p->reviewer_notes,
                    'revision_logs' => $p->revision_logs ?? [],
                    'reviewed_by' => $p->reviewed_by,
                    'public_url' => $p->public_url,
                    'co_authors' => $p->collaboratorUsers->map(fn ($u) => [
                        'id' => $u->id,
                        'name' => $u->full_name ?: $u->email,
                        'yota_id' => $u->yota_id,
                    ])->values(),
                    'updated_at' => optional($p->updated_at)->format('d M Y H:i'),
                ])
            : collect();

        $availableCollaborators = HubUser::where('id', '!=', (string) $user->id)
            ->orderBy('full_name')
            ->limit(150)
            ->get(['id', 'full_name', 'email', 'yota_id'])
            ->map(fn ($u) => [
                'id' => $u->id,
                'name' => $u->full_name ?: $u->email,
                'email' => $u->email,
                'yota_id' => $u->yota_id,
            ]);

        return Inertia::render('PublikasiSaya', [
            'publications' => $publications,
            'eligibleEvents' => $eligibleEvents,
            'eligibleProjects' => $eligibleProjects,
            'availableCollaborators' => $availableCollaborators,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user, 401);

        $validated = $this->validateSubmission($request, $user);

        $bannerUrl = null;
        if ($request->hasFile('banner')) {
            $path = $request->file('banner')->store('hub-publications/banners', 'public');
            $bannerUrl = rtrim((string) config('yota.apps.hub', url('/')), '/') . '/storage/' . $path;
        }

        $submitNow = $request->input('action') === 'submit';

        $publication = HubPublication::create([
            'author_user_id' => (string) $user->id,
            'core_user_id' => $user->core_user_id,
            'author_name' => $user->full_name ?: ($user->email ?? 'Anggota YOTA'),
            'author_yota_id' => $user->yota_id,
            'kind' => $validated['kind'],
            'is_official' => false,
            'source_type' => $validated['source_type'],
            'source_id' => $validated['source_id'],
            'source_title' => $validated['source_title'],
            'title' => $validated['title'],
            'summary' => $validated['summary'],
            'content' => $validated['content'],
            'scientific_sections' => $validated['scientific_sections'] ?? null,
            'banner_url' => $bannerUrl,
            'status' => $submitNow ? 'pending_review' : 'draft',
        ]);

        $this->syncCollaborators($publication, $validated['co_author_ids'] ?? [], $user->id);

        if ($submitNow) {
            $logs = is_array($publication->revision_logs) ? $publication->revision_logs : [];
            $logs[] = [
                'sender' => $publication->author_name,
                'role' => 'author',
                'action' => 'submit',
                'message' => $request->input('author_note') ?: 'Mengajukan naskah baru untuk review OMC.',
                'at' => now()->format('d M Y H:i'),
            ];
            $publication->update(['revision_logs' => $logs]);
            $this->pushToOmc($publication, $request->input('author_note'));
            return redirect()->route('hub.publications.index')
                ->with('success', 'Naskah berhasil dikirim ke antrean Review OMC SIYOTA.OR.ID.');
        }

        return redirect()->route('hub.publications.index')
            ->with('success', 'Draf tulisan disimpan. Anda dan kolaborator masih dapat mengedit sebelum diajukan ke OMC.');
    }

    public function update(Request $request, HubPublication $publication): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user, 401);
        abort_unless($this->canEdit($publication, $user), 403, 'Anda tidak memiliki akses edit pada naskah ini.');

        $validated = $this->validateSubmission($request, $user);

        $bannerUrl = $publication->banner_url;
        if ($request->hasFile('banner')) {
            $path = $request->file('banner')->store('hub-publications/banners', 'public');
            $bannerUrl = rtrim((string) config('yota.apps.hub', url('/')), '/') . '/storage/' . $path;
        }

        $submitNow = $request->input('action') === 'submit';

        $publication->update([
            'kind' => $validated['kind'],
            'is_official' => false,
            'source_type' => $validated['source_type'],
            'source_id' => $validated['source_id'],
            'source_title' => $validated['source_title'],
            'title' => $validated['title'],
            'summary' => $validated['summary'],
            'content' => $validated['content'],
            'scientific_sections' => $validated['scientific_sections'] ?? null,
            'banner_url' => $bannerUrl,
            'status' => $submitNow ? 'pending_review' : ($publication->status === 'needs_revision' ? 'needs_revision' : 'draft'),
        ]);

        $this->syncCollaborators($publication, $validated['co_author_ids'] ?? [], $publication->author_user_id);

        if ($submitNow) {
            $logs = is_array($publication->revision_logs) ? $publication->revision_logs : [];
            $logs[] = [
                'sender' => $user->full_name ?: $publication->author_name,
                'role' => 'author',
                'action' => 'resubmit',
                'message' => $request->input('author_note') ?: 'Mengirim ulang hasil revisi naskah.',
                'at' => now()->format('d M Y H:i'),
            ];
            $publication->update(['revision_logs' => $logs]);
            $this->pushToOmc($publication, $request->input('author_note'));
            return redirect()->route('hub.publications.index')
                ->with('success', 'Perubahan berhasil dikirim ulang ke Review OMC SIYOTA.OR.ID.');
        }

        return redirect()->route('hub.publications.index')
            ->with('success', 'Perubahan draf berhasil disimpan.');
    }

    public function submitForReview(Request $request, HubPublication $publication): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user, 401);
        abort_unless($this->canEdit($publication, $user), 403);

        $logs = is_array($publication->revision_logs) ? $publication->revision_logs : [];
        $logs[] = [
            'sender' => $user->full_name ?: $publication->author_name,
            'role' => 'author',
            'action' => 'submit',
            'message' => $request->input('author_note') ?: 'Mengajukan naskah ke Review OMC.',
            'at' => now()->format('d M Y H:i'),
        ];

        $publication->update(['status' => 'pending_review', 'revision_logs' => $logs]);
        $this->pushToOmc($publication, $request->input('author_note'));

        return redirect()->route('hub.publications.index')
            ->with('success', 'Naskah berhasil diajukan ke Review OMC.');
    }

    public function destroy(Request $request, HubPublication $publication): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user, 401);
        abort_unless((string) $publication->author_user_id === (string) $user->id, 403, 'Hanya pemilik naskah yang dapat menghapus.');

        $id = $publication->id;
        $title = $publication->title;
        $publication->collaborators()->delete();
        $publication->delete();

        $publicUrl = rtrim((string) config('yota.apps.public', 'https://siyota.or.id'), '/');
        $syncKey = (string) env('ECOSYSTEM_SYNC_KEY', 'siyota-ecosystem-sync');
        try {
            Http::timeout(6)
                ->withHeaders(['X-Ecosystem-Key' => $syncKey])
                ->delete("{$publicUrl}/api/ecosystem/hub-publications/{$id}", [
                    'title' => $title,
                ]);
        } catch (\Throwable) {
        }

        return redirect()->route('hub.publications.index')
            ->with('success', 'Naskah berhasil dihapus.');
    }

    public function postComment(Request $request, HubPublication $publication): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user, 401);
        abort_unless($this->canEdit($publication, $user), 403);

        $validated = $request->validate([
            'message' => 'required|string|max:1500',
        ]);

        $entry = [
            'sender' => $user->full_name ?: $publication->author_name,
            'role' => 'author',
            'action' => 'comment',
            'message' => $validated['message'],
            'at' => now()->format('d M Y H:i'),
        ];

        $logs = is_array($publication->revision_logs) ? $publication->revision_logs : [];
        $logs[] = $entry;
        $publication->update(['revision_logs' => $logs]);

        $publicUrl = rtrim((string) config('yota.apps.public', 'https://siyota.or.id'), '/');
        $syncKey = (string) env('ECOSYSTEM_SYNC_KEY', 'siyota-ecosystem-sync');
        try {
            Http::timeout(6)
                ->withHeaders(['X-Ecosystem-Key' => $syncKey])
                ->post("{$publicUrl}/api/ecosystem/hub-publications/{$publication->id}/comment", $entry);
        } catch (\Throwable) {
        }

        return redirect()->route('hub.publications.index')
            ->with('success', 'Pesan terkirim ke Reviewer OMC.');
    }

    public function uploadImage(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user, 401);

        $request->validate([
            'image' => 'required|image|max:4096',
        ]);

        $path = $request->file('image')->store('hub-publications/inline-images', 'public');

        return response()->json([
            'url' => rtrim((string) config('yota.apps.hub', url('/')), '/') . '/storage/' . $path,
        ]);
    }

    public function receiveStatus(Request $request): JsonResponse
    {
        $expectedKey = (string) env('ECOSYSTEM_SYNC_KEY', 'siyota-ecosystem-sync');
        $providedKey = (string) $request->header('X-Ecosystem-Key', '');
        abort_unless($expectedKey !== '' && hash_equals($expectedKey, $providedKey), 401, 'Unauthorized ecosystem key.');

        $validated = $request->validate([
            'hub_submission_id' => 'required|integer',
            'status' => 'required|in:approved,needs_revision,rejected',
            'reviewer_notes' => 'nullable|string|max:2000',
            'revision_logs' => 'nullable|array',
            'reviewed_by' => 'nullable|string|max:120',
            'public_slug' => 'nullable|string|max:255',
            'public_url' => 'nullable|string|max:500',
        ]);

        $publication = HubPublication::findOrFail($validated['hub_submission_id']);
        $logs = ! empty($validated['revision_logs']) ? $validated['revision_logs'] : ($publication->revision_logs ?? []);
        if (empty($validated['revision_logs']) && ! empty($validated['reviewer_notes'])) {
            $logs[] = [
                'sender' => ($validated['reviewed_by'] ?? 'Admin OMC') . ' (OMC)',
                'role' => 'reviewer',
                'action' => $validated['status'],
                'message' => $validated['reviewer_notes'],
                'at' => now()->format('d M Y H:i'),
            ];
        }

        $publication->update([
            'status' => $validated['status'],
            'reviewer_notes' => $validated['reviewer_notes'] ?? null,
            'revision_logs' => $logs,
            'reviewed_by' => $validated['reviewed_by'] ?? 'Admin OMC',
            'reviewed_at' => now(),
            'public_slug' => $validated['public_slug'] ?? $publication->public_slug,
            'public_url' => $validated['public_url'] ?? $publication->public_url,
        ]);

        return response()->json(['status' => 'updated', 'id' => $publication->id]);
    }

    private function canEdit(HubPublication $publication, HubUser $user): bool
    {
        if ((string) $publication->author_user_id === (string) $user->id) {
            return true;
        }

        return $publication->collaborators()->where('hub_user_id', (string) $user->id)->exists();
    }

    private function getEligibleSources(HubUser $user): array
    {
        if (empty($user->core_user_id)) {
            return [[], []];
        }

        $events = [];
        try {
            if (Schema::hasTable('event_registrations')) {
                $events = EventRegistration::with('event:id,title,category')
                    ->where('core_user_id', $user->core_user_id)
                    ->get()
                    ->filter(fn ($r) => $r->event !== null)
                    ->map(fn ($r) => [
                        'type' => 'event',
                        'id' => (string) $r->event->id,
                        'title' => $r->event->title,
                        'subtitle' => 'Kegiatan HUB · ' . ($r->event->category ?? 'Event'),
                    ])
                    ->unique('id')
                    ->values()
                    ->all();
            }
        } catch (\Throwable) {
            $events = [];
        }

        $projects = [];
        try {
            if (Schema::hasTable('user_journey_items')) {
                $projects = UserJourneyItem::where('core_user_id', $user->core_user_id)
                    ->where(function ($q) {
                        $q->where('source_app', 'os')
                            ->orWhere('category', 'like', '%Project%')
                            ->orWhere('category', 'like', '%Proyek%');
                    })
                    ->get()
                    ->map(fn ($j) => [
                        'type' => 'project',
                        'id' => (string) $j->id,
                        'title' => $j->title,
                        'subtitle' => 'Project YOTA OS · ' . ($j->category ?? 'Project'),
                    ])
                    ->values()
                    ->all();
            }
        } catch (\Throwable) {
            $projects = [];
        }

        return [$events, $projects];
    }

    private function validateSubmission(Request $request, HubUser $user): array
    {
        $validated = $request->validate([
            'kind' => 'required|in:berita,opini,artikel_umum,kajian_ilmiah',
            'source_key' => 'nullable|string|max:120',
            'title' => 'required|string|max:255',
            'summary' => 'nullable|string|max:500',
            'content' => 'nullable|string',
            'scientific_sections' => 'nullable|array',
            'banner' => 'nullable|image|max:2048',
            'co_author_ids' => 'nullable|array',
            'co_author_ids.*' => 'string|exists:hub_users,id',
        ]);

        $content = (string) ($validated['content'] ?? '');
        $sections = $validated['scientific_sections'] ?? null;

        if ($validated['kind'] === 'kajian_ilmiah') {
            $abstract = trim((string) ($sections['abstract'] ?? ''));
            if (mb_strlen(strip_tags($abstract)) < 20) {
                throw ValidationException::withMessages([
                    'scientific_sections' => 'Abstrak kajian ilmiah wajib diisi (minimal 20 karakter).',
                ]);
            }
            if (trim(strip_tags($content)) === '') {
                $content = $abstract;
            }
        } elseif (mb_strlen(trim(strip_tags($content))) < 30) {
            throw ValidationException::withMessages([
                'content' => 'Isi naskah wajib diisi (minimal 30 karakter).',
            ]);
        }

        [$events, $projects] = $this->getEligibleSources($user);
        $sourceType = 'none';
        $sourceId = null;
        $sourceTitle = null;

        if ($validated['kind'] === 'berita') {
            $rawKey = (string) ($validated['source_key'] ?? '');
            $allSources = collect($events)->merge($projects);
            $matched = $allSources->first(fn ($s) => "{$s['type']}:{$s['id']}" === $rawKey);

            if (! $matched) {
                throw ValidationException::withMessages([
                    'source_key' => 'Wajib memilih Kegiatan atau Project YOTA yang Anda ikuti untuk mengirim Berita.',
                ]);
            }

            $sourceType = $matched['type'];
            $sourceId = $matched['id'];
            $sourceTitle = ($matched['type'] === 'event' ? 'Kegiatan: ' : 'Project: ') . $matched['title'];
        }

        return [
            'kind' => $validated['kind'],
            'source_type' => $sourceType,
            'source_id' => $sourceId,
            'source_title' => $sourceTitle,
            'title' => $validated['title'],
            'summary' => $validated['summary'] ?? null,
            'content' => $content,
            'scientific_sections' => $sections,
            'co_author_ids' => $validated['co_author_ids'] ?? [],
        ];
    }

    private function syncCollaborators(HubPublication $publication, array $coAuthorIds, string $ownerId): void
    {
        $ids = collect($coAuthorIds)
            ->map(fn ($id) => trim((string) $id))
            ->filter(fn ($id) => $id !== '' && $id !== $ownerId)
            ->unique()
            ->values();

        $publication->collaborators()->whereNotIn('hub_user_id', $ids)->delete();

        foreach ($ids as $uid) {
            $publication->collaborators()->firstOrCreate(
                ['hub_user_id' => $uid],
                ['role' => 'co_author', 'status' => 'accepted']
            );
        }
    }

    private function pushToOmc(HubPublication $publication, ?string $authorNote = null): void
    {
        $publication->load('collaboratorUsers:id,full_name,email');
        $publicUrl = rtrim((string) config('yota.apps.public', 'https://siyota.or.id'), '/');
        $syncKey = (string) env('ECOSYSTEM_SYNC_KEY', 'siyota-ecosystem-sync');

        try {
            Http::timeout(8)
                ->withHeaders(['X-Ecosystem-Key' => $syncKey])
                ->post("{$publicUrl}/api/ecosystem/hub-publications", [
                    'hub_submission_id' => $publication->id,
                    'kind' => $publication->kind,
                    'title' => $publication->title,
                    'summary' => $publication->summary,
                    'content' => $publication->content,
                    'scientific_sections' => $publication->scientific_sections,
                    'author_name' => $publication->author_name,
                    'author_note' => $authorNote,
                    'co_authors' => $publication->collaboratorUsers->map(fn ($u) => $u->full_name ?: $u->email)->values()->all(),
                    'source_ref' => $publication->source_title,
                    'banner_url' => $publication->banner_url,
                    'is_official' => false,
                ]);
        } catch (\Throwable) {
        }
    }

    private function reconcileWithOmc(HubUser $user): void
    {
        $pending = HubPublication::where(function ($q) use ($user) {
            $q->where('author_user_id', (string) $user->id)
                ->orWhereHas('collaborators', fn ($c) => $c->where('hub_user_id', (string) $user->id));
        })
            ->whereIn('status', ['pending_review', 'needs_revision'])
            ->get();

        if ($pending->isEmpty()) {
            return;
        }

        $publicUrl = rtrim((string) config('yota.apps.public', 'https://siyota.or.id'), '/');
        $syncKey = (string) env('ECOSYSTEM_SYNC_KEY', 'siyota-ecosystem-sync');

        try {
            $resp = Http::timeout(4)
                ->withHeaders(['X-Ecosystem-Key' => $syncKey])
                ->get("{$publicUrl}/api/ecosystem/hub-publications/status", [
                    'ids' => $pending->pluck('id')->implode(','),
                ]);

            if (! $resp->successful()) {
                return;
            }

            $map = $resp->json('data') ?? [];
            foreach ($pending as $pub) {
                $remote = $map[(string) $pub->id] ?? null;
                if (! is_array($remote) || empty($remote['status'])) {
                    continue;
                }
                $pub->update([
                    'status' => $remote['status'],
                    'reviewer_notes' => $remote['reviewer_notes'] ?? $pub->reviewer_notes,
                    'revision_logs' => ! empty($remote['revision_logs']) ? $remote['revision_logs'] : $pub->revision_logs,
                    'public_slug' => $remote['public_slug'] ?? $pub->public_slug,
                    'public_url' => $remote['public_url'] ?? $pub->public_url,
                ]);
            }
        } catch (\Throwable) {
        }
    }
}
