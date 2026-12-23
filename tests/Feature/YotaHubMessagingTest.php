<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\ConversationMember;
use App\Models\HubUser;
use App\Models\Message;
use Database\Seeders\YotaHubDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class YotaHubMessagingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(YotaHubDemoSeeder::class);
    }

    public function test_member_can_send_reply_react_and_pin_message(): void
    {
        $raka = HubUser::where('yota_id', 'YT-000124')->firstOrFail();
        $conv = Conversation::where('type', 'project')->firstOrFail();
        $firstMsg = $conv->messages()->firstOrFail();

        // Send reply
        $this->actingAs($raka)
            ->post("/pesan/percakapan/{$conv->id}/kirim", [
                'body' => 'Siap, laporan uji coba EWS saya unggah sore ini.',
                'reply_to_message_id' => $firstMsg->id,
            ])
            ->assertRedirect();

        $reply = Message::where('body', 'Siap, laporan uji coba EWS saya unggah sore ini.')->firstOrFail();
        $this->assertSame($firstMsg->id, $reply->reply_to_message_id);

        // Toggle reaction
        $this->actingAs($raka)
            ->post("/pesan/pesan/{$reply->id}/reaksi", ['emoji' => '👍'])
            ->assertRedirect();

        $this->assertContains($raka->core_user_id, $reply->fresh()->reactions['👍'] ?? []);

        // Toggle pin
        $this->actingAs($raka)
            ->post("/pesan/pesan/{$reply->id}/pin")
            ->assertRedirect();

        $this->assertTrue($reply->fresh()->is_pinned);
    }

    public function test_member_who_left_project_chat_is_forbidden_from_sending(): void
    {
        $nadia = HubUser::where('yota_id', 'YT-000125')->firstOrFail();
        $projectConv = Conversation::where('type', 'project')->firstOrFail();

        ConversationMember::where('conversation_id', $projectConv->id)
            ->where('core_user_id', $nadia->core_user_id)
            ->update(['left_at' => now()]);

        $this->actingAs($nadia)
            ->post("/pesan/percakapan/{$projectConv->id}/kirim", [
                'body' => 'Mencoba kirim setelah keluar proyek',
            ])
            ->assertStatus(403);
    }
}
