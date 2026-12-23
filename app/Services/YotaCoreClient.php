<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class YotaCoreClient
{
    private function baseUrl(): string
    {
        return (string) config('yota.core_api_url');
    }

    /**
     * Synchronize authenticated Keycloak user into YOTA Core.
     *
     * @return array<string, mixed>|null
     */
    public function syncUser(string $accessToken, array $payload): ?array
    {
        $response = Http::withToken($accessToken)
            ->acceptJson()
            ->timeout(5)
            ->post($this->baseUrl().'/users', $payload);

        return $response->successful() ? $response->json('data') : null;
    }

    /**
     * Fetch user's active memberships from YOTA Core.
     *
     * @return array<int, array<string, mixed>>
     */
    public function myMemberships(string $accessToken): array
    {
        $response = Http::withToken($accessToken)
            ->acceptJson()
            ->timeout(5)
            ->get($this->baseUrl().'/me/memberships');

        return $response->successful() ? ($response->json('data') ?? []) : [];
    }

    /**
     * Fetch applications accessible to the user from YOTA Core.
     *
     * @return array<int, array<string, mixed>>
     */
    public function myApplications(string $accessToken): array
    {
        $response = Http::withToken($accessToken)
            ->acceptJson()
            ->timeout(5)
            ->get($this->baseUrl().'/me/applications');

        return $response->successful() ? ($response->json('data') ?? []) : [];
    }
}
