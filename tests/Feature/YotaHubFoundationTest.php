<?php

namespace Tests\Feature;

use App\Models\Community;
use App\Models\Connection;
use App\Models\Event;
use App\Models\HubUser;
use App\Models\LocationPresence;
use App\Models\UserJourneyItem;
use App\Models\UserPreference;
use Database\Seeders\YotaHubDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class YotaHubFoundationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(YotaHubDemoSeeder::class);
    }

    public function test_all_six_main_hub_pages_and_join_page_load_cleanly(): void
    {
        foreach (['/', '/kegiatan', '/komunitas', '/temukan', '/pesan', '/profil', '/bergabung'] as $path) {
            $this->get($path)->assertOk();
        }
    }

    public function test_oidc_login_redirects_to_keycloak_with_pkce_s256(): void
    {
        $response = $this->get('/auth/login');

        $response->assertRedirect();
        $location = (string) $response->headers->get('Location');

        $this->assertStringContainsString('/realms/yota/protocol/openid-connect/auth', $location);
        $this->assertStringContainsString('code_challenge_method=S256', $location);
        $this->assertStringContainsString('client_id=yota-hub', $location);
    }

    public function test_nearby_visibility_is_opt_in_and_clears_presence_when_disabled(): void
    {
        $user = HubUser::where('yota_id', 'YT-000124')->firstOrFail();

        $this->assertFalse(
            (bool) UserPreference::where('core_user_id', $user->core_user_id)->value('nearby_visible')
        );

        $this->actingAs($user)
            ->post('/temukan/visibilitas', [
                'visible' => true,
                'lat' => -6.917464,
                'lng' => 107.619123,
            ])
            ->assertRedirect();

        $presence = LocationPresence::where('core_user_id', $user->core_user_id)->first();
        $this->assertNotNull($presence);
        $this->assertEquals(-6.917, (float) $presence->coarse_lat);
        $this->assertEquals(107.619, (float) $presence->coarse_lng);

        $this->actingAs($user)
            ->post('/temukan/visibilitas', ['visible' => false])
            ->assertRedirect();

        $this->assertNull(LocationPresence::where('core_user_id', $user->core_user_id)->first());
    }

    public function test_event_registration_and_qr_checkin_adds_to_my_journey(): void
    {
        $user = HubUser::where('yota_id', 'YT-000124')->firstOrFail();
        $event = Event::firstOrFail();

        $this->actingAs($user)->post("/kegiatan/{$event->id}/daftar")->assertRedirect();
        $this->assertDatabaseHas('event_registrations', [
            'event_id' => $event->id,
            'core_user_id' => $user->core_user_id,
            'status' => 'registered',
        ]);

        $this->actingAs($user)->post("/kegiatan/{$event->id}/checkin")->assertRedirect();
        $this->assertDatabaseHas('event_registrations', [
            'event_id' => $event->id,
            'core_user_id' => $user->core_user_id,
            'status' => 'attended',
        ]);

        $this->assertTrue(
            UserJourneyItem::where('core_user_id', $user->core_user_id)
                ->where('title', "Mengikuti {$event->title}")
                ->exists()
        );
    }

    public function test_hybrid_community_join_respects_public_and_private_visibility(): void
    {
        $user = HubUser::where('yota_id', 'YT-000124')->firstOrFail();
        $publicComm = Community::where('visibility', 'public')->firstOrFail();
        $privateComm = Community::where('visibility', 'private')->firstOrFail();

        $this->actingAs($user)->post("/komunitas/{$publicComm->id}/gabung")->assertRedirect();
        $this->assertDatabaseHas('community_members', [
            'community_id' => $publicComm->id,
            'core_user_id' => $user->core_user_id,
            'status' => 'active',
        ]);

        $this->actingAs($user)->post("/komunitas/{$privateComm->id}/gabung")->assertRedirect();
        $this->assertDatabaseHas('community_members', [
            'community_id' => $privateComm->id,
            'core_user_id' => $user->core_user_id,
            'status' => 'pending',
        ]);
    }

    public function test_qr_scan_creates_connection_and_peer_can_accept(): void
    {
        $raka = HubUser::where('yota_id', 'YT-000124')->firstOrFail();
        $nadia = HubUser::where('yota_id', 'YT-000125')->firstOrFail();

        $this->actingAs($raka)
            ->post('/temukan/qr', ['qr_token' => "yota://connect/{$nadia->qr_token}"])
            ->assertRedirect();

        $this->assertDatabaseHas('qr_scan_logs', [
            'scanner_core_user_id' => $raka->core_user_id,
            'scanned_core_user_id' => $nadia->core_user_id,
        ]);

        $connection = Connection::where('requester_core_user_id', $raka->core_user_id)
            ->where('addressee_core_user_id', $nadia->core_user_id)
            ->firstOrFail();

        $this->assertSame('pending', $connection->status);

        $this->actingAs($nadia)
            ->post("/temukan/koneksi/{$connection->id}/terima")
            ->assertRedirect();

        $this->assertSame('accepted', $connection->fresh()->status);
    }

    public function test_user_can_submit_volunteer_application(): void
    {
        $user = HubUser::where('yota_id', 'YT-000124')->firstOrFail();

        $this->actingAs($user)
            ->post('/bergabung', [
                'application_type' => 'volunteer',
                'motivation' => 'Saya ingin berkontribusi mengembangkan EWS bersama relawan YOTA.',
                'skills' => ['Teknologi', 'Mitigasi Bencana'],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('registration_applications', [
            'core_user_id' => $user->core_user_id,
            'application_type' => 'volunteer',
            'status' => 'submitted',
        ]);
    }
}
