<?php

namespace App\Services;

use App\Models\HubUser;
use App\Models\UserJourneyItem;
use Illuminate\Support\Facades\Http;

class BioTagSyncClient
{
    private function baseUrl(): string
    {
        return rtrim((string) config('yota.apps.biotag', 'https://biotag.siyota.or.id'), '/');
    }

    private function syncKey(): string
    {
        return (string) env('ECOSYSTEM_SYNC_KEY', 'siyota-ecosystem-sync');
    }

    /**
     * @return array<string, mixed>
     */
    public function getAdoptionsByYotaId(?string $yotaId): array
    {
        if (empty($yotaId)) {
            return ['yota_id' => null, 'total_trees' => 0, 'total_co2e_kg' => 0, 'items' => []];
        }

        try {
            $response = Http::withHeaders(['X-Ecosystem-Key' => $this->syncKey()])
                ->acceptJson()
                ->timeout(4)
                ->get($this->baseUrl().'/api/v1/ecosystem/adoptions/'.urlencode($yotaId));

            if ($response->successful()) {
                return $response->json() ?? ['yota_id' => $yotaId, 'total_trees' => 0, 'items' => []];
            }
        } catch (\Throwable) {
            // Non-blocking fallback
        }

        return [
            'yota_id' => $yotaId,
            'total_trees' => 0,
            'total_co2e_kg' => 0,
            'items' => [],
            'sync_unavailable' => true,
        ];
    }

    /**
     * @return array{ok: bool, message: string, data?: array<string, mixed>}
     */
    public function adoptTree(HubUser $user, string $mode = 'free', ?string $treeCode = null, ?string $organizationName = null): array
    {
        if (empty($user->yota_id) || empty($user->email)) {
            return ['ok' => false, 'message' => 'YOTA ID atau email akun belum lengkap.'];
        }

        try {
            $response = Http::withHeaders(['X-Ecosystem-Key' => $this->syncKey()])
                ->acceptJson()
                ->timeout(6)
                ->post($this->baseUrl().'/api/v1/ecosystem/adoptions/from-hub', array_filter([
                    'yota_id' => $user->yota_id,
                    'email' => $user->email,
                    'name' => $user->full_name,
                    'organization_name' => $organizationName,
                    'tree_code' => $treeCode ?: null,
                    'mode' => $mode,
                ], fn ($v) => $v !== null && $v !== ''));

            if (! $response->successful()) {
                return [
                    'ok' => false,
                    'message' => $response->json('message') ?? 'Gagal memproses adopsi pohon di BioTag.',
                ];
            }

            $data = $response->json() ?? [];
            $ref = (string) ($data['adoption_reference'] ?? '');
            $cert = $data['certificate'] ?? [];

            if (! empty($user->core_user_id) && $ref !== '') {
                UserJourneyItem::create([
                    'core_user_id' => $user->core_user_id,
                    'source_app' => 'biotag',
                    'category' => 'BioTag',
                    'title' => "Adopsi Pohon BioTag ({$ref})",
                    'description' => 'Piagam '.($cert['certificate_number'] ?? $ref).' diperbarui — total '.($cert['total_trees'] ?? 1).' pohon teradopsi.',
                    'occurred_at' => now(),
                ]);
            }

            return [
                'ok' => true,
                'message' => "Adopsi pohon berhasil ({$ref})! Piagam BioTag Anda telah diperbarui.",
                'data' => $data,
            ];
        } catch (\Throwable) {
            return ['ok' => false, 'message' => 'Tidak dapat terhubung ke server BioTag saat ini.'];
        }
    }
}
