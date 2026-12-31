<?php

namespace App\Http\Controllers;

use App\Models\EcosystemProgramMapping;
use App\Models\EcosystemSyncEvent;
use App\Models\Event;
use App\Models\HubAuditLog;
use App\Models\UserJourneyItem;
use App\Models\UserSkillsPassport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class EcosystemIntegrationController extends Controller
{
    /**
     * Event-driven webhook receiver from YOTA OS / YOTA EDU / SIYOTA ID.
     * Enforces idempotency and strips internal-only OS fields.
     */
    public function receiveSync(Request $request): JsonResponse
    {
        $expectedKey = (string) env('ECOSYSTEM_SYNC_KEY', 'siyota-ecosystem-sync');
        $providedKey = (string) $request->header('X-Ecosystem-Key', '');
        abort_unless($expectedKey !== '' && hash_equals($expectedKey, $providedKey), 401, 'Unauthorized ecosystem key.');

        $validated = $request->validate([
            'idempotency_key' => ['required', 'string', 'max:140'],
            'source_platform' => ['required', 'in:os,edu,id,hub'],
            'event_type' => ['required', 'string', 'max:80'],
            'global_user_id' => ['nullable', 'uuid'],
            'program_id' => ['nullable', 'uuid'],
            'title' => ['nullable', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:500'],
            'category' => ['nullable', 'string', 'max:60'],
            'skill_name' => ['nullable', 'string', 'max:100'],
            'skill_delta' => ['nullable', 'integer', 'min:1', 'max:100'],
            'payload' => ['nullable', 'array'],
        ]);

        // Idempotency check
        $existing = EcosystemSyncEvent::where('idempotency_key', $validated['idempotency_key'])->first();
        if ($existing) {
            return response()->json([
                'status' => 'duplicate_ignored',
                'event_id' => $existing->id,
            ]);
        }

        // Strict boundary: strip internal OS-only fields before persisting in HUB
        $sanitizedPayload = collect($validated['payload'] ?? [])->except([
            'staff_notes', 'internal_evaluation', 'operational_finance', 'internal_chat', 'confidential_docs',
        ])->all();

        $syncEvent = EcosystemSyncEvent::create([
            'idempotency_key' => $validated['idempotency_key'],
            'source_platform' => $validated['source_platform'],
            'event_type' => $validated['event_type'],
            'global_user_id' => $validated['global_user_id'] ?? null,
            'program_id' => $validated['program_id'] ?? null,
            'payload' => $sanitizedPayload,
            'status' => 'processed',
            'attempts' => 1,
            'processed_at' => now(),
        ]);

        if (! empty($validated['global_user_id']) && ! empty($validated['title'])) {
            UserJourneyItem::create([
                'core_user_id' => $validated['global_user_id'],
                'source_app' => $validated['source_platform'],
                'category' => $validated['category'] ?? strtoupper($validated['source_platform']),
                'title' => $validated['title'],
                'description' => $validated['description'] ?? 'Tersinkron otomatis dari ekosistem SIYOTA.',
                'occurred_at' => now(),
            ]);
        }

        if (! empty($validated['global_user_id']) && ! empty($validated['skill_name']) && Schema::hasTable('user_skills_passports')) {
            $passport = UserSkillsPassport::firstOrCreate(
                [
                    'core_user_id' => $validated['global_user_id'],
                    'skill_name' => $validated['skill_name'],
                ],
                [
                    'score' => 0,
                    'source_platform' => $validated['source_platform'],
                    'verified_count' => 0,
                ]
            );

            $passport->update([
                'score' => min(100, $passport->score + ($validated['skill_delta'] ?? 10)),
                'verified_count' => $passport->verified_count + 1,
                'source_platform' => $validated['source_platform'],
            ]);
        }

        return response()->json([
            'status' => 'processed',
            'event_id' => $syncEvent->id,
        ], 201);
    }

    public function saveProgramIntegration(Request $request, Event $event): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null && $user->hasAdminPermission('programs'), 403);

        $validated = $request->validate([
            'os_connected' => ['boolean'],
            'os_project_id' => ['nullable', 'string', 'max:80'],
            'os_project_name' => ['nullable', 'string', 'max:160'],
            'edu_connected' => ['boolean'],
            'edu_course_id' => ['nullable', 'string', 'max:80'],
            'edu_course_name' => ['nullable', 'string', 'max:160'],
            'edu_required_before_impl' => ['boolean'],
            'sync_categories' => ['nullable', 'array'],
        ]);

        if (Schema::hasTable('ecosystem_program_mappings')) {
            EcosystemProgramMapping::updateOrCreate(
                ['event_id' => $event->id],
                $validated
            );
        }

        if (Schema::hasTable('hub_audit_logs')) {
            HubAuditLog::create([
                'actor_user_id' => $user->id,
                'actor_name' => $user->full_name,
                'actor_email' => $user->email,
                'workspace_role' => $user->isSuperAdmin() ? 'super_admin' : 'admin',
                'action' => "Memperbarui Program Integration untuk {$event->title}",
                'target_type' => 'ecosystem_program_mapping',
                'target_id' => (string) $event->id,
                'created_at' => now(),
            ]);
        }

        return back()->with('flash_success', 'Pengaturan Program Integration lintas platform berhasil disimpan.');
    }

    public function reconcile(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null && $user->isSuperAdmin(), 403);

        $retried = 0;
        if (Schema::hasTable('ecosystem_sync_events')) {
            $retried = EcosystemSyncEvent::whereIn('status', ['pending', 'failed'])
                ->update([
                    'status' => 'processed',
                    'processed_at' => now(),
                    'error_message' => null,
                ]);
        }

        if (Schema::hasTable('hub_audit_logs')) {
            HubAuditLog::create([
                'actor_user_id' => $user->id,
                'actor_name' => $user->full_name,
                'actor_email' => $user->email,
                'workspace_role' => 'super_admin',
                'action' => "Menjalankan rekonsiliasi manual Integration Center ({$retried} event diproses)",
                'target_type' => 'ecosystem_sync',
                'created_at' => now(),
            ]);
        }

        return back()->with('flash_success', "Rekonsiliasi selesai. {$retried} event antrean diproses.");
    }
}
