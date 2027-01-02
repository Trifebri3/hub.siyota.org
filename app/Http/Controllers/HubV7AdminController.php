<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\HubAuditLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class HubV7AdminController extends Controller
{
    public function eventWizard(Request $request): Response
    {
        $folders = Schema::hasTable('program_folders')
            ? DB::table('program_folders')->where('status', 'active')->orderBy('name')->get()
            : collect();

        $templates = Schema::hasTable('certificate_templates')
            ? DB::table('certificate_templates')->orderBy('name')->get()
            : collect();

        return Inertia::render('Admin/EventWizard', [
            'folders' => $folders,
            'templates' => $templates,
        ]);
    }

    public function storeEventWizard(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null, 401);

        $validated = $request->validate([
            'program_folder_id' => ['nullable', 'uuid'],
            'title' => ['required', 'string', 'max:180'],
            'category' => ['required', 'string', 'max:60'],
            'description' => ['required', 'string', 'max:5000'],
            'location_name' => ['nullable', 'string', 'max:180'],
            'is_online' => ['boolean'],
            'starts_at' => ['nullable', 'date'],
            'capacity' => ['nullable', 'integer', 'min:1'],
            'selection_mode' => ['required', 'in:auto,staged'],
            'publish_action' => ['required', 'in:draft,publish,request_approval'],
            'form_fields' => ['nullable', 'array'],
            'checkpoints' => ['nullable', 'array', 'min:1'],
        ]);

        $status = match ($validated['publish_action']) {
            'publish' => 'published',
            'request_approval' => 'pending_approval',
            default => 'draft',
        };

        $event = DB::transaction(function () use ($validated, $status, $user) {
            $event = Event::create([
                'id' => (string) Str::uuid(),
                'program_folder_id' => $validated['program_folder_id'] ?? null,
                'title' => $validated['title'],
                'slug' => Str::slug($validated['title']).'-'.Str::lower(Str::random(5)),
                'category' => $validated['category'],
                'description' => $validated['description'],
                'location_name' => $validated['location_name'] ?? 'Online',
                'is_online' => (bool) ($validated['is_online'] ?? false),
                'starts_at' => $validated['starts_at'] ?? now()->addDays(7),
                'capacity' => $validated['capacity'] ?? 100,
                'status' => $status,
                'selection_mode' => $validated['selection_mode'],
                'form_schema_json' => $validated['form_fields'] ?? [],
                'created_by' => $user->id,
            ]);

            foreach (($validated['form_fields'] ?? []) as $idx => $field) {
                DB::table('event_form_fields')->insert([
                    'id' => (string) Str::uuid(),
                    'event_id' => $event->id,
                    'field_key' => Str::slug((string) ($field['label'] ?? 'field_'.$idx), '_'),
                    'label' => (string) ($field['label'] ?? 'Pertanyaan'),
                    'field_type' => (string) ($field['field_type'] ?? 'text'),
                    'required' => (bool) ($field['required'] ?? true),
                    'auto_sync_key' => $field['auto_sync_key'] ?? null,
                    'sort_order' => $idx + 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $checkpoints = $validated['checkpoints'] ?? [
                ['name' => 'Check-in Utama', 'requires_qr' => true, 'requires_geotag' => false, 'geotag_radius_m' => 150, 'allow_manual_exception' => true],
            ];
            foreach ($checkpoints as $idx => $cp) {
                DB::table('event_checkpoints')->insert([
                    'id' => (string) Str::uuid(),
                    'event_id' => $event->id,
                    'name' => (string) ($cp['name'] ?? 'Checkpoint '.($idx + 1)),
                    'code' => 'CP-'.strtoupper(Str::random(6)),
                    'sequence' => $idx + 1,
                    'requires_qr' => (bool) ($cp['requires_qr'] ?? true),
                    'requires_geotag' => (bool) ($cp['requires_geotag'] ?? false),
                    'geotag_lat' => $cp['geotag_lat'] ?? null,
                    'geotag_lng' => $cp['geotag_lng'] ?? null,
                    'geotag_radius_m' => (int) ($cp['geotag_radius_m'] ?? 150),
                    'allow_manual_exception' => (bool) ($cp['allow_manual_exception'] ?? true),
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            if ($status === 'pending_approval' && Schema::hasTable('approval_requests')) {
                DB::table('approval_requests')->insert([
                    'id' => (string) Str::uuid(),
                    'request_type' => 'event_publish',
                    'target_type' => 'event',
                    'target_id' => $event->id,
                    'program_folder_id' => $event->program_folder_id,
                    'requested_by' => $user->id,
                    'title' => 'Publikasi Kegiatan: '.$event->title,
                    'status' => 'pending',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            return $event;
        });

        if ($status === 'published') {
            $kind = \App\Services\HubEmailService::resolveKindFromCategory($event->category);
            app(\App\Services\HubEmailService::class)->notifyNewContent($kind, [
                'title' => $event->title,
                'description' => $event->description,
                'category' => $event->category,
                'location' => $event->is_online ? 'Online' : ($event->location_name ?: 'Online'),
                'starts_at' => $event->starts_at?->format('d M Y H:i'),
                'cta_url' => rtrim((string) config('app.url', 'https://hub.siyota.or.id'), '/').'/kegiatan',
                'actor_id' => $user->id,
                'actor_name' => $user->full_name,
            ]);
        }

        return redirect('/admin/m/events')->with('flash_success', "Kegiatan \"{$event->title}\" berhasil disimpan ({$status}).");
    }

    public function scanCheckpoint(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user !== null, 401);

        $validated = $request->validate([
            'ticket_code' => ['required', 'string', 'max:80'],
            'checkpoint_id' => ['nullable', 'uuid'],
            'method' => ['required', 'in:qr,manual,geotag'],
            'manual_reason' => ['nullable', 'string', 'max:300'],
            'lat' => ['nullable', 'numeric'],
            'lng' => ['nullable', 'numeric'],
        ]);

        $code = trim($validated['ticket_code']);
        $registration = EventRegistration::with(['event', 'user'])
            ->where(function ($q) use ($code): void {
                $q->where('ticket_code', $code)->orWhere('id', $code);
            })
            ->first();

        if (! $registration) {
            return response()->json([
                'state' => 'error',
                'message' => 'Tiket tidak ditemukan atau tidak valid.',
            ], 404);
        }

        $checkpoint = $validated['checkpoint_id']
            ? DB::table('event_checkpoints')->where('id', $validated['checkpoint_id'])->first()
            : DB::table('event_checkpoints')->where('event_id', $registration->event_id)->where('is_active', true)->orderBy('sequence')->first();

        if (! $checkpoint) {
            return response()->json([
                'state' => 'error',
                'message' => 'Checkpoint presensi untuk kegiatan ini belum dikonfigurasi.',
            ], 422);
        }

        if ($validated['method'] === 'manual' && ! $checkpoint->allow_manual_exception) {
            return response()->json([
                'state' => 'denied',
                'message' => 'Checkpoint ini tidak mengizinkan verifikasi manual.',
            ], 403);
        }

        if ($checkpoint->requires_geotag && $validated['method'] !== 'manual') {
            if ($validated['lat'] === null || $validated['lng'] === null) {
                return response()->json([
                    'state' => 'error',
                    'message' => 'Lokasi GPS (geotag) wajib aktif untuk checkpoint ini.',
                ], 422);
            }
            if ($checkpoint->geotag_lat !== null && $checkpoint->geotag_lng !== null) {
                $distance = $this->haversineMeters(
                    (float) $checkpoint->geotag_lat,
                    (float) $checkpoint->geotag_lng,
                    (float) $validated['lat'],
                    (float) $validated['lng']
                );
                if ($distance > (int) $checkpoint->geotag_radius_m) {
                    return response()->json([
                        'state' => 'error',
                        'message' => 'Di luar radius lokasi checkpoint ('.round($distance).' m). Gunakan verifikasi manual jika diperlukan.',
                    ], 422);
                }
            }
        }

        $existing = DB::table('checkpoint_checkins')
            ->where('checkpoint_id', $checkpoint->id)
            ->where('registration_id', $registration->id)
            ->first();

        if ($existing) {
            return response()->json([
                'state' => 'duplicate',
                'message' => 'Peserta sudah melakukan check-in pada checkpoint ini.',
                'checked_in_at' => $existing->checked_in_at,
                'participant' => [
                    'full_name' => $registration->user?->full_name,
                    'yota_id' => $registration->user?->yota_id,
                    'ticket_code' => $registration->ticket_code,
                    'checkpoint' => $checkpoint->name,
                ],
            ], 409);
        }

        $now = now();
        $participantHubUserId = $registration->hub_user_id
            ?? \App\Models\HubUser::where('core_user_id', $registration->core_user_id)->value('id')
            ?? $registration->core_user_id;

        DB::table('checkpoint_checkins')->insert([
            'id' => (string) Str::uuid(),
            'event_id' => $registration->event_id,
            'checkpoint_id' => $checkpoint->id,
            'registration_id' => $registration->id,
            'hub_user_id' => $participantHubUserId,
            'method' => $validated['method'],
            'status' => $validated['method'] === 'manual' ? 'manual_exception' : 'checked_in',
            'lat' => $validated['lat'] ?? null,
            'lng' => $validated['lng'] ?? null,
            'manual_reason' => $validated['manual_reason'] ?? null,
            'scanned_by' => $user->id,
            'checked_in_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        if ($registration->status !== 'checked_in') {
            $registration->update(['status' => 'checked_in', 'checked_in_at' => $now]);
        }

        return response()->json([
            'state' => 'success',
            'message' => 'Check-in berhasil dicatat.',
            'checked_in_at' => $now->toIso8601String(),
            'participant' => [
                'full_name' => $registration->user?->full_name,
                'yota_id' => $registration->user?->yota_id,
                'ticket_code' => $registration->ticket_code,
                'checkpoint' => $checkpoint->name,
            ],
        ]);
    }

    public function storeFolder(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null, 401);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:40', 'unique:program_folders,code'],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        DB::table('program_folders')->insert([
            'id' => (string) Str::uuid(),
            'code' => strtoupper($validated['code']),
            'name' => $validated['name'],
            'slug' => Str::slug($validated['name']).'-'.Str::lower(Str::random(4)),
            'description' => $validated['description'] ?? null,
            'owner_name' => $user->full_name,
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('flash_success', 'Folder program berhasil dibuat.');
    }

    public function assignFolderRole(Request $request): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor !== null, 401);

        $validated = $request->validate([
            'hub_user_id' => ['required', 'uuid'],
            'program_folder_id' => ['required', 'uuid'],
            'role_name' => ['required', 'string', 'max:60'],
            'permissions' => ['required', 'array', 'min:1'],
        ]);

        DB::table('folder_role_assignments')->updateOrInsert(
            ['hub_user_id' => $validated['hub_user_id'], 'program_folder_id' => $validated['program_folder_id']],
            [
                'id' => (string) Str::uuid(),
                'role_name' => $validated['role_name'],
                'permissions_json' => json_encode($validated['permissions']),
                'granted_by' => $actor->id,
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );

        return back()->with('flash_success', 'Delegasi izin folder berhasil diperbarui.');
    }

    public function reviewApproval(Request $request, string $approvalId): RedirectResponse
    {
        $reviewer = $request->user();
        abort_unless($reviewer !== null, 401);

        $validated = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'review_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $approval = DB::table('approval_requests')->where('id', $approvalId)->first();
        abort_unless($approval !== null, 404);

        DB::transaction(function () use ($approval, $validated, $reviewer): void {
            DB::table('approval_requests')->where('id', $approval->id)->update([
                'status' => $validated['decision'],
                'reviewed_by' => $reviewer->id,
                'review_notes' => $validated['review_notes'] ?? null,
                'reviewed_at' => now(),
                'updated_at' => now(),
            ]);

            if ($approval->request_type === 'event_publish' && $validated['decision'] === 'approved') {
                Event::where('id', $approval->target_id)->update(['status' => 'published']);
            } elseif ($approval->request_type === 'official_collaborator') {
                DB::table('idea_rooms')->where('id', $approval->target_id)->update([
                    'official_collaborator_status' => $validated['decision'],
                    'approved_by' => $reviewer->id,
                    'approved_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });

        if (Schema::hasTable('hub_audit_logs')) {
            HubAuditLog::create([
                'id' => (string) Str::uuid(),
                'actor_id' => $reviewer->id,
                'actor_name' => $reviewer->full_name,
                'action' => 'approval.'.$validated['decision'],
                'target_type' => $approval->target_type,
                'target_id' => $approval->target_id,
                'metadata' => ['approval_id' => $approval->id],
            ]);
        }

        return back()->with('flash_success', 'Keputusan approval berhasil disimpan.');
    }

    public function siagaAggregate(Request $request): JsonResponse
    {
        // STRICT PRIVACY: Hanya mengembalikan agregat anonim, tidak pernah data rumah pribadi.
        $totalUsersWithItems = Schema::hasTable('siaga_items')
            ? DB::table('siaga_items')->distinct('hub_user_id')->count('hub_user_id')
            : 0;
        $readyItems = Schema::hasTable('siaga_items')
            ? DB::table('siaga_items')->where('is_ready', true)->count()
            : 0;
        $totalItems = Schema::hasTable('siaga_items')
            ? DB::table('siaga_items')->count()
            : 0;

        return response()->json([
            'privacy_notice' => 'Agregat anonim saja. Data rencana rumah & checklist pribadi pengguna tidak dapat diakses admin.',
            'active_participants' => $totalUsersWithItems,
            'readiness_percent' => $totalItems > 0 ? round(($readyItems / $totalItems) * 100, 1) : 0,
        ]);
    }

    private function haversineMeters(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadius = 6371000.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return $earthRadius * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
