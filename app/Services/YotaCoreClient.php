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

    /**
     * Register a new account in YOTA Core for unified SSO.
     *
     * @return array{ok: bool, data?: array<string, mixed>, message?: string}
     */
    public function registerUser(array $payload): array
    {
        try {
            $response = Http::withHeaders([
                'X-Ecosystem-Key' => (string) env('ECOSYSTEM_SYNC_KEY', 'siyota-ecosystem-sync'),
            ])
                ->acceptJson()
                ->timeout(8)
                ->post($this->baseUrl().'/sso/register', $payload);

            if ($response->successful()) {
                return ['ok' => true, 'data' => $response->json('data') ?? []];
            }

            $errors = $response->json('errors');
            $firstError = is_array($errors) ? collect($errors)->flatten()->first() : null;
            $rawMessage = $response->json('message');

            if ($response->status() >= 500 || $rawMessage === 'Server Error') {
                return [
                    'ok' => false,
                    'message' => 'Server SIYOTA Core belum siap memproses pendaftaran (pastikan id.siyota.or.id sudah di-pull dan cache dibersihkan).',
                ];
            }

            return [
                'ok' => false,
                'message' => $firstError ?: ($rawMessage ?? 'Pendaftaran ke SIYOTA Core gagal.'),
            ];
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'message' => 'Tidak dapat terhubung ke server SIYOTA Core saat ini.',
            ];
        }
    }

    /**
     * Authenticate email and password against YOTA Core.
     *
     * @return array{ok: bool, data?: array<string, mixed>, message?: string}
     */
    public function authenticateUser(string $email, string $password): array
    {
        try {
            $response = Http::withHeaders([
                'X-Ecosystem-Key' => (string) env('ECOSYSTEM_SYNC_KEY', 'siyota-ecosystem-sync'),
            ])
                ->acceptJson()
                ->timeout(8)
                ->post($this->baseUrl().'/sso/authenticate', [
                    'email' => $email,
                    'password' => $password,
                ]);

            if ($response->successful()) {
                return ['ok' => true, 'data' => $response->json('data') ?? []];
            }

            return [
                'ok' => false,
                'requires_verification' => (bool) $response->json('requires_verification', false),
                'message' => $response->json('message') ?? 'Email atau kata sandi tidak sesuai.',
            ];
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'message' => 'Tidak dapat terhubung ke server SIYOTA Core saat ini.',
            ];
        }
    }

    /**
     * Request a password reset link via YOTA Core.
     *
     * @return array{ok: bool, message?: string}
     */
    public function sendForgotPassword(string $email): array
    {
        try {
            $response = Http::withHeaders([
                'X-Ecosystem-Key' => (string) env('ECOSYSTEM_SYNC_KEY', 'siyota-ecosystem-sync'),
            ])
                ->acceptJson()
                ->timeout(8)
                ->post($this->baseUrl().'/sso/forgot-password', ['email' => $email]);

            if ($response->successful()) {
                return [
                    'ok' => true,
                    'message' => $response->json('message') ?? 'Tautan atur ulang kata sandi telah dikirim jika email terdaftar.',
                ];
            }

            return [
                'ok' => false,
                'message' => $response->json('message') ?? 'Gagal memproses permintaan atur ulang kata sandi.',
            ];
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'message' => 'Tidak dapat terhubung ke server SIYOTA Core saat ini.',
            ];
        }
    }

    /**
     * Reset password in YOTA Core using token.
     *
     * @return array{ok: bool, message?: string}
     */
    public function resetPassword(array $payload): array
    {
        try {
            $response = Http::withHeaders([
                'X-Ecosystem-Key' => (string) env('ECOSYSTEM_SYNC_KEY', 'siyota-ecosystem-sync'),
            ])
                ->acceptJson()
                ->timeout(8)
                ->post($this->baseUrl().'/sso/reset-password', $payload);

            if ($response->successful()) {
                return [
                    'ok' => true,
                    'message' => $response->json('message') ?? 'Kata sandi berhasil diperbarui.',
                ];
            }

            return [
                'ok' => false,
                'message' => $response->json('message') ?? 'Tautan atur ulang kata sandi tidak valid atau sudah kedaluwarsa.',
            ];
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'message' => 'Tidak dapat terhubung ke server SIYOTA Core saat ini.',
            ];
        }
    }

    /**
     * Change password in YOTA Core for authenticated user.
     *
     * @return array{ok: bool, message?: string}
     */
    public function changePassword(array $payload): array
    {
        try {
            $response = Http::withHeaders([
                'X-Ecosystem-Key' => (string) env('ECOSYSTEM_SYNC_KEY', 'siyota-ecosystem-sync'),
            ])
                ->acceptJson()
                ->timeout(8)
                ->post($this->baseUrl().'/sso/change-password', $payload);

            if ($response->successful()) {
                return [
                    'ok' => true,
                    'message' => $response->json('message') ?? 'Kata sandi berhasil diperbarui.',
                ];
            }

            return [
                'ok' => false,
                'message' => $response->json('message') ?? 'Gagal memperbarui kata sandi.',
            ];
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'message' => 'Tidak dapat terhubung ke server SIYOTA Core saat ini.',
            ];
        }
    }

    /**
     * Resend email verification link via YOTA Core.
     *
     * @return array{ok: bool, message?: string}
     */
    public function resendVerification(string $email): array
    {
        try {
            $response = Http::withHeaders([
                'X-Ecosystem-Key' => (string) env('ECOSYSTEM_SYNC_KEY', 'siyota-ecosystem-sync'),
            ])
                ->acceptJson()
                ->timeout(8)
                ->post($this->baseUrl().'/sso/resend-verification', ['email' => $email]);

            if ($response->successful()) {
                return [
                    'ok' => true,
                    'message' => $response->json('message') ?? 'Tautan verifikasi baru telah dikirim ke email Anda.',
                ];
            }

            return [
                'ok' => false,
                'message' => $response->json('message') ?? 'Gagal mengirim ulang email verifikasi.',
            ];
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'message' => 'Tidak dapat terhubung ke server SIYOTA Core saat ini.',
            ];
        }
    }
}
