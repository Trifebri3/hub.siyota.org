<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\HubUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class YotaHubV7UpgradeTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_switching_to_user_mode_loses_admin_privileges(): void
    {
        $admin = HubUser::create([
            'id' => (string) Str::uuid(),
            'core_user_id' => (string) Str::uuid(),
            'yota_id' => 'YT-900001',
            'qr_token' => 'QR-V7-900001',
            'full_name' => 'Admin Tester',
            'email' => 'admin.v7@siyota.or.id',
            'role' => 'admin',
            'account_status' => 'active',
        ]);

        // In default admin mode, /admin/events/create is accessible
        $this->actingAs($admin)->get('/admin/events/create')->assertOk();

        // Switch to user mode
        $this->actingAs($admin)
            ->post('/workspace/switch-mode', ['mode' => 'user'])
            ->assertRedirect('/');

        // While in user mode, admin endpoints MUST return 403 Forbidden
        $this->actingAs($admin)->get('/admin/events/create')->assertForbidden();
        $this->actingAs($admin)->get('/admin/siaga/aggregate')->assertForbidden();

        // Switch back to admin mode restores access
        $this->actingAs($admin)
            ->post('/workspace/switch-mode', ['mode' => 'admin'])
            ->assertRedirect('/admin');

        $this->actingAs($admin)->get('/admin/events/create')->assertOk();
    }

    public function test_event_wizard_and_checkpoint_scanner_prevent_duplicates(): void
    {
        $admin = HubUser::create([
            'id' => (string) Str::uuid(),
            'core_user_id' => (string) Str::uuid(),
            'yota_id' => 'YT-900002',
            'qr_token' => 'QR-V7-900002',
            'full_name' => 'Program Admin',
            'email' => 'prog.v7@siyota.or.id',
            'role' => 'admin',
            'account_status' => 'active',
        ]);

        $member = HubUser::create([
            'id' => (string) Str::uuid(),
            'core_user_id' => (string) Str::uuid(),
            'yota_id' => 'YT-900003',
            'qr_token' => 'QR-V7-900003',
            'full_name' => 'Peserta V7',
            'email' => 'member.v7@siyota.or.id',
            'role' => 'member',
            'account_status' => 'active',
        ]);

        $this->actingAs($admin)->post('/admin/events/wizard', [
            'title' => 'Aksi Tanam Mangrove V7',
            'category' => 'Volunteer',
            'description' => 'Kegiatan penanaman mangrove bersama relawan.',
            'location_name' => 'Pantai Indah',
            'selection_mode' => 'auto',
            'publish_action' => 'publish',
            'checkpoints' => [
                ['name' => 'Check-in Pagi', 'requires_qr' => true, 'requires_geotag' => false, 'allow_manual_exception' => true],
            ],
        ])->assertRedirect('/admin/m/events');

        $event = Event::where('title', 'Aksi Tanam Mangrove V7')->firstOrFail();
        $checkpoint = DB::table('event_checkpoints')->where('event_id', $event->id)->first();
        $this->assertNotNull($checkpoint);

        $reg = EventRegistration::create([
            'id' => (string) Str::uuid(),
            'event_id' => $event->id,
            'core_user_id' => $member->core_user_id,
            'ticket_code' => 'TKT-V7-001',
            'status' => 'approved',
        ]);

        // First QR scan succeeds (200)
        $this->actingAs($admin)->postJson('/admin/attendance/scan', [
            'ticket_code' => 'TKT-V7-001',
            'checkpoint_id' => $checkpoint->id,
            'method' => 'qr',
        ])->assertOk()->assertJsonPath('state', 'success');

        // Duplicate scan on same checkpoint returns 409 duplicate
        $this->actingAs($admin)->postJson('/admin/attendance/scan', [
            'ticket_code' => 'TKT-V7-001',
            'checkpoint_id' => $checkpoint->id,
            'method' => 'qr',
        ])->assertStatus(409)->assertJsonPath('state', 'duplicate');
    }

    public function test_siaga_aggregate_never_exposes_private_home_items(): void
    {
        $admin = HubUser::create([
            'id' => (string) Str::uuid(),
            'core_user_id' => (string) Str::uuid(),
            'yota_id' => 'YT-900004',
            'qr_token' => 'QR-V7-900004',
            'full_name' => 'Siaga Admin',
            'email' => 'siaga.admin@siyota.or.id',
            'role' => 'admin',
            'account_status' => 'active',
        ]);

        $member = HubUser::create([
            'id' => (string) Str::uuid(),
            'core_user_id' => (string) Str::uuid(),
            'yota_id' => 'YT-900005',
            'qr_token' => 'QR-V7-900005',
            'full_name' => 'Siaga User',
            'email' => 'siaga.user@siyota.or.id',
            'role' => 'member',
            'account_status' => 'active',
        ]);

        DB::table('siaga_items')->insert([
            'id' => (string) Str::uuid(),
            'hub_user_id' => $member->id,
            'category' => 'rencana_keluarga',
            'item_key' => 'meeting_point',
            'label' => 'Titik Kumpul Rumah Rahasia',
            'is_ready' => true,
            'notes' => 'Alamat rumah rahasia keluarga',
            'is_private' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($admin)->getJson('/admin/siaga/aggregate');
        $response->assertOk()
            ->assertJsonStructure(['privacy_notice', 'active_participants', 'readiness_percent']);

        $this->assertStringNotContainsString('Titik Kumpul Rumah Rahasia', $response->getContent());
        $this->assertStringNotContainsString('Alamat rumah rahasia keluarga', $response->getContent());
    }
}
