<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\HubUser;
use App\Models\UserPreference;
use App\Services\YotaCoreClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class KeycloakBffController extends Controller
{
    public function showLogin(Request $request): InertiaResponse|RedirectResponse
    {
        if ($request->user()) {
            return redirect()->route('hub.home');
        }

        return Inertia::render('Auth/Login', [
            'coreUrl' => rtrim((string) config('yota.keycloak.base_url'), '/'),
        ]);
    }

    public function loginStandard(Request $request, YotaCoreClient $coreClient): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $email = strtolower(trim($validated['email']));
        $result = $coreClient->authenticateUser($email, $validated['password']);

        if (! ($result['ok'] ?? false)) {
            if (! empty($result['requires_verification'])) {
                return redirect()->route('hub.verification.notice', ['email' => $email])
                    ->with('flash_error', $result['message'] ?? 'Email Anda belum diverifikasi.');
            }

            return back()->withErrors(['email' => $result['message'] ?? 'Email atau kata sandi tidak sesuai.']);
        }

        $coreUser = $result['data'] ?? [];
        $coreUserId = (string) ($coreUser['id'] ?? Str::uuid());

        $hubUser = HubUser::updateOrCreate(
            ['core_user_id' => $coreUserId],
            [
                'yota_id' => (string) ($coreUser['yota_id'] ?? 'YT-SSO'),
                'full_name' => (string) ($coreUser['full_name'] ?? $email),
                'email' => (string) ($coreUser['email'] ?? $email),
                'avatar_url' => ! empty($coreUser['avatar_url']) ? (string) $coreUser['avatar_url'] : HubUser::where('core_user_id', $coreUserId)->value('avatar_url'),
                'account_status' => (string) ($coreUser['account_status'] ?? 'active'),
                'qr_token' => HubUser::where('core_user_id', $coreUserId)->value('qr_token') ?? 'yota_qr_'.Str::random(32),
            ]
        );

        UserPreference::firstOrCreate(['core_user_id' => $hubUser->core_user_id]);

        Auth::login($hubUser, remember: true);
        $request->session()->regenerate();

        return redirect()->route('hub.home');
    }

    public function showRegister(Request $request): InertiaResponse|RedirectResponse
    {
        if ($request->user()) {
            return redirect()->route('hub.home');
        }

        return Inertia::render('Auth/Register');
    }

    public function register(Request $request, YotaCoreClient $coreClient): RedirectResponse
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'min:3', 'max:150'],
            'email' => ['required', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:30'],
            'region' => ['nullable', 'string', 'max:120'],
            'password' => [
                'required',
                'string',
                'confirmed',
                PasswordRule::min(8)->mixedCase()->numbers()->symbols(),
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $lower = strtolower((string) $value);
                    foreach (['password', '123456', 'qwerty', 'admin123', 'siyota'] as $weak) {
                        if (str_contains($lower, $weak)) {
                            $fail('Kata sandi terlalu mudah ditebak. Hindari kata umum seperti password, 123456, atau qwerty.');
                            return;
                        }
                    }
                },
            ],
        ], [
            'full_name.required' => 'Nama lengkap wajib diisi.',
            'full_name.min' => 'Nama lengkap minimal 3 karakter.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.mixed' => 'Kata sandi wajib mengandung huruf kapital dan huruf kecil.',
            'password.numbers' => 'Kata sandi wajib mengandung minimal 1 angka.',
            'password.symbols' => 'Kata sandi wajib mengandung minimal 1 simbol (contoh: @, #, !, $, _).',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $email = strtolower(trim($validated['email']));
        $result = $coreClient->registerUser([
            'full_name' => trim($validated['full_name']),
            'email' => $email,
            'phone' => $validated['phone'] ?? null,
            'password' => $validated['password'],
        ]);

        if (! ($result['ok'] ?? false)) {
            return back()->withErrors(['email' => $result['message'] ?? 'Pendaftaran ke SIYOTA Core gagal.']);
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
                'account_status' => (string) ($coreUser['account_status'] ?? 'pending_verification'),
                'qr_token' => 'yota_qr_'.Str::random(32),
            ]
        );

        UserPreference::firstOrCreate(['core_user_id' => $hubUser->core_user_id]);

        return redirect()->route('hub.verification.notice', ['email' => $email])
            ->with('flash_success', 'Akun berhasil dibuat di SIYOTA Core. Silakan cek kotak masuk email Anda untuk klik tautan verifikasi sebelum masuk.');
    }

    public function showVerifyNotice(Request $request): InertiaResponse|RedirectResponse
    {
        if ($request->user()) {
            return redirect()->route('hub.home');
        }

        return Inertia::render('Auth/VerifyEmailNotice', [
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function resendVerification(Request $request, YotaCoreClient $coreClient): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
        ]);

        $result = $coreClient->resendVerification(strtolower(trim($validated['email'])));

        if (! ($result['ok'] ?? false)) {
            return back()->with('flash_error', $result['message'] ?? 'Gagal mengirim ulang email verifikasi.');
        }

        return back()->with('flash_success', $result['message'] ?? 'Tautan verifikasi baru telah dikirim ke email Anda.');
    }

    public function showForgotPassword(Request $request): InertiaResponse|RedirectResponse
    {
        if ($request->user()) {
            return redirect()->route('hub.home');
        }

        return Inertia::render('Auth/ForgotPassword');
    }

    public function sendForgotPassword(Request $request, YotaCoreClient $coreClient): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
        ]);

        $result = $coreClient->sendForgotPassword(strtolower(trim($validated['email'])));

        if (! ($result['ok'] ?? false)) {
            return back()->withErrors(['email' => $result['message'] ?? 'Gagal mengirim tautan atur ulang kata sandi.']);
        }

        return back()->with('flash_success', $result['message'] ?? 'Jika email terdaftar, tautan atur ulang kata sandi telah dikirim.');
    }

    public function showResetPassword(Request $request, string $token): InertiaResponse
    {
        return Inertia::render('Auth/ResetPassword', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function resetPassword(Request $request, YotaCoreClient $coreClient): RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'confirmed', PasswordRule::min(8)->mixedCase()->numbers()->symbols()],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.mixed' => 'Kata sandi wajib mengandung huruf kapital dan huruf kecil.',
            'password.numbers' => 'Kata sandi wajib mengandung minimal 1 angka.',
            'password.symbols' => 'Kata sandi wajib mengandung minimal 1 simbol.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $result = $coreClient->resetPassword([
            'token' => $validated['token'],
            'email' => strtolower(trim($validated['email'])),
            'password' => $validated['password'],
            'password_confirmation' => $request->input('password_confirmation'),
        ]);

        if (! ($result['ok'] ?? false)) {
            return back()->withErrors(['email' => $result['message'] ?? 'Tautan atur ulang kata sandi tidak valid atau sudah kedaluwarsa.']);
        }

        return redirect()->route('hub.login')->with('flash_success', 'Kata sandi berhasil diperbarui. Silakan masuk dengan kata sandi baru.');
    }

    public function changePassword(Request $request, YotaCoreClient $coreClient): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null, 401);

        $validated = $request->validate([
            'current_password' => ['nullable', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $result = $coreClient->changePassword([
            'email' => $user->email,
            'current_password' => $validated['current_password'] ?? null,
            'password' => $validated['password'],
            'password_confirmation' => $request->input('password_confirmation'),
        ]);

        if (! ($result['ok'] ?? false)) {
            return back()->with('flash_error', $result['message'] ?? 'Gagal memperbarui kata sandi.');
        }

        return back()->with('flash_success', 'Kata sandi SIYOTA ID Anda berhasil diperbarui.');
    }

    public function redirect(Request $request): RedirectResponse
    {
        $state = Str::random(40);
        $nonce = Str::random(40);
        $codeVerifier = Str::random(64);
        $codeChallenge = rtrim(strtr(base64_encode(hash('sha256', $codeVerifier, true)), '+/', '-_'), '=');

        $request->session()->put([
            'oidc_state' => $state,
            'oidc_nonce' => $nonce,
            'oidc_code_verifier' => $codeVerifier,
        ]);

        $kc = config('yota.keycloak');
        $params = [
            'client_id' => $kc['client_id'],
            'redirect_uri' => $kc['redirect_uri'],
            'response_type' => 'code',
            'scope' => 'openid profile email',
            'state' => $state,
            'nonce' => $nonce,
            'code_challenge' => $codeChallenge,
            'code_challenge_method' => 'S256',
        ];

        $provider = $request->query('provider');
        if ($provider === 'google') {
            $params['kc_idp_hint'] = 'google';
        } elseif ($provider !== 'standard' && ! empty($kc['idp_hint'])) {
            $params['kc_idp_hint'] = $kc['idp_hint'];
        }

        $authUrl = sprintf(
            '%s/realms/%s/protocol/openid-connect/auth?%s',
            $kc['base_url'],
            $kc['realm'],
            http_build_query($params)
        );

        return redirect()->away($authUrl);
    }

    public function callback(Request $request, YotaCoreClient $coreClient): RedirectResponse
    {
        $expectedState = $request->session()->pull('oidc_state');
        $expectedNonce = $request->session()->pull('oidc_nonce');
        $codeVerifier = $request->session()->pull('oidc_code_verifier');

        abort_if(! $expectedState || $request->query('state') !== $expectedState, 403, 'Invalid OIDC state.');
        abort_if(! $request->filled('code'), 400, 'Missing authorization code.');

        $kc = config('yota.keycloak');
        $tokenResponse = Http::asForm()->timeout(10)->post(
            sprintf('%s/realms/%s/protocol/openid-connect/token', $kc['base_url'], $kc['realm']),
            [
                'grant_type' => 'authorization_code',
                'client_id' => $kc['client_id'],
                'client_secret' => $kc['client_secret'],
                'redirect_uri' => $kc['redirect_uri'],
                'code' => $request->query('code'),
                'code_verifier' => $codeVerifier,
            ]
        );

        abort_unless($tokenResponse->successful(), 401, 'Unable to exchange OIDC authorization code.');

        $tokens = $tokenResponse->json();
        $accessToken = (string) ($tokens['access_token'] ?? '');
        $idToken = (string) ($tokens['id_token'] ?? '');
        $idClaims = $this->decodeJwtPayload($idToken);

        if ($expectedNonce && isset($idClaims['nonce']) && $idClaims['nonce'] !== $expectedNonce) {
            abort(403, 'Invalid OIDC nonce.');
        }

        $userInfoResponse = Http::withToken($accessToken)->timeout(5)->get(
            sprintf('%s/realms/%s/protocol/openid-connect/userinfo', $kc['base_url'], $kc['realm'])
        );

        abort_unless($userInfoResponse->successful(), 401, 'Unable to fetch user profile from Identity Provider.');

        $info = $userInfoResponse->json();
        $coreUser = $coreClient->syncUser($accessToken, [
            'keycloak_sub' => (string) $info['sub'],
            'full_name' => (string) ($info['name'] ?? $info['preferred_username'] ?? $info['email']),
            'email' => (string) $info['email'],
            'email_verified' => (bool) ($info['email_verified'] ?? false),
        ]);

        $coreUserId = (string) ($coreUser['id'] ?? Str::uuid());
        $yotaId = (string) ($coreUser['yota_id'] ?? 'YT-PENDING');

        $hubUser = HubUser::updateOrCreate(
            ['core_user_id' => $coreUserId],
            [
                'yota_id' => $yotaId,
                'full_name' => (string) ($coreUser['full_name'] ?? $info['name'] ?? $info['email']),
                'email' => (string) ($coreUser['email'] ?? $info['email']),
                'avatar_url' => (string) ($info['picture'] ?? $coreUser['avatar_url'] ?? '') ?: null,
                'account_status' => (string) ($coreUser['account_status'] ?? 'active'),
                'qr_token' => HubUser::where('core_user_id', $coreUserId)->value('qr_token') ?? 'yota_qr_'.Str::random(32),
            ]
        );

        UserPreference::firstOrCreate(['core_user_id' => $hubUser->core_user_id]);

        Auth::login($hubUser, remember: true);
        $request->session()->regenerate();

        // Store sensitive tokens encrypted server-side only (never sent to browser JS)
        $request->session()->put([
            'oidc_sub' => (string) $info['sub'],
            'oidc_sid' => (string) ($idClaims['sid'] ?? ''),
            'oidc_id_token_enc' => $idToken !== '' ? Crypt::encryptString($idToken) : null,
            'oidc_access_token_enc' => $accessToken !== '' ? Crypt::encryptString($accessToken) : null,
        ]);

        return redirect()->route('hub.home');
    }

    public function backchannelLogout(Request $request): Response
    {
        $logoutToken = (string) $request->input('logout_token', '');
        abort_if($logoutToken === '', 400, 'Missing logout_token.');

        $claims = $this->decodeJwtPayload($logoutToken);
        $events = $claims['events'] ?? [];

        abort_if(isset($claims['nonce']), 400, 'Logout token must not contain nonce.');
        abort_unless(
            is_array($events) && array_key_exists('http://schemas.openid.net/event/backchannel-logout', $events),
            400,
            'Invalid backchannel logout event.'
        );

        $expectedIssuer = sprintf('%s/realms/%s', config('yota.keycloak.base_url'), config('yota.keycloak.realm'));
        abort_unless(($claims['iss'] ?? null) === $expectedIssuer, 400, 'Invalid issuer.');

        if (! empty($claims['sid'])) {
            Cache::put("oidc_revoked_sid:{$claims['sid']}", true, now()->addHours(12));
        }

        if (! empty($claims['sub'])) {
            Cache::put("oidc_revoked_sub:{$claims['sub']}", true, now()->addHours(12));
        }

        return response()->noContent();
    }

    public function logout(Request $request): RedirectResponse|HttpResponse
    {
        $encIdToken = $request->session()->get('oidc_id_token_enc');
        $idToken = null;
        if (is_string($encIdToken) && $encIdToken !== '') {
            try {
                $idToken = Crypt::decryptString($encIdToken);
            } catch (\Throwable $e) {
                $idToken = null;
            }
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($idToken) {
            $kc = config('yota.keycloak');
            $logoutUrl = sprintf(
                '%s/realms/%s/protocol/openid-connect/logout?%s',
                $kc['base_url'],
                $kc['realm'],
                http_build_query([
                    'id_token_hint' => $idToken,
                    'post_logout_redirect_uri' => url('/'),
                ])
            );

            if ($request->header('X-Inertia')) {
                return Inertia::location($logoutUrl);
            }

            return redirect()->away($logoutUrl);
        }

        if ($request->header('X-Inertia')) {
            return Inertia::location(url('/'));
        }

        return redirect()->route('hub.home');
    }

    public function demoLogin(Request $request): RedirectResponse
    {
        abort_unless(app()->environment(['local', 'testing']), 404);

        $user = HubUser::first();
        abort_unless($user !== null, 404, 'Run YotaHubDemoSeeder first.');

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        return redirect()->route('hub.home');
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeJwtPayload(string $jwt): array
    {
        $parts = explode('.', $jwt);
        if (count($parts) !== 3) {
            return [];
        }

        $decoded = base64_decode(strtr($parts[1], '-_', '+/'), true);

        return is_string($decoded) ? (json_decode($decoded, true) ?? []) : [];
    }
}
