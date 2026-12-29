<?php

namespace Tests\Feature;

use App\Models\HubUser;
use Database\Seeders\YotaHubDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class YotaHubSecuritySsoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(YotaHubDemoSeeder::class);
    }

    public function test_login_redirects_to_keycloak_with_google_idp_hint_pkce_and_nonce(): void
    {
        $response = $this->get('/auth/login');
        $response->assertRedirect();

        $location = (string) $response->headers->get('Location');
        $this->assertStringContainsString('kc_idp_hint=google', $location);
        $this->assertStringContainsString('code_challenge_method=S256', $location);
        $this->assertStringContainsString('nonce=', $location);
    }

    public function test_security_headers_are_attached(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_backchannel_logout_revokes_active_session(): void
    {
        $user = HubUser::firstOrFail();

        $header = rtrim(strtr(base64_encode(json_encode(['alg' => 'RS256'])), '+/', '-_'), '=');
        $payload = rtrim(strtr(base64_encode(json_encode([
            'iss' => 'https://id.siyota.or.id/realms/yota',
            'sub' => 'kc-sub-999',
            'sid' => 'kc-sid-999',
            'events' => ['http://schemas.openid.net/event/backchannel-logout' => (object) []],
        ])), '+/', '-_'), '=');
        $logoutToken = "{$header}.{$payload}.sig";

        $this->post('/auth/backchannel-logout', ['logout_token' => $logoutToken])
            ->assertNoContent();

        $this->actingAs($user)
            ->withSession(['oidc_sid' => 'kc-sid-999', 'oidc_sub' => 'kc-sub-999'])
            ->get('/profil')
            ->assertRedirect(route('hub.home'));

        $this->assertGuest();
    }
}
