<?php

namespace Tests\Feature;

use App\Enums\RoomStatus;
use App\Enums\RoundStatus;
use App\Models\Admin;
use App\Models\Player;
use App\Models\Room;
use App\Models\Round;
use App\Models\Setting;
use App\Models\VoiceSignal;
use Database\Seeders\WordSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class VoiceChatTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): Admin
    {
        return Admin::query()->create([
            'username' => 'voiceadmin',
            'password_hash' => Hash::make('secret123'),
            'created_at' => now(),
        ]);
    }

    public function test_voice_chat_scopes_enforce_waiting_lobby_vs_main_game_vs_disabled(): void
    {
        $this->seed(WordSeeder::class);

        $room = Room::factory()->create(['max_rounds' => 1]);
        $host = Player::factory()->for($room)->host()->create(['turn_order' => 0, 'session_token' => 'v_host']);
        $guest = Player::factory()->for($room)->create(['turn_order' => 1, 'session_token' => 'v_guest']);
        $room->update(['host_id' => $host->id]);

        // 1. Scope: lobby_only -> allowed in Waiting Lobby, auto-cleared & blocked when Main Game starts
        Setting::setValue('voice_chat_scope', 'lobby_only');

        $this->withHeaders(['X-Player-Token' => $host->session_token])
            ->postJson('/api/voice/state', ['joined' => true])
            ->assertOk()
            ->assertJsonPath('data.voice_joined', true)
            ->assertJsonPath('data.voice_allowed_now', true);

        $this->withHeaders(['X-Player-Token' => $guest->session_token])
            ->postJson('/api/voice/state', ['joined' => true])
            ->assertOk()
            ->assertJsonCount(1, 'data.peers');

        // WebRTC signaling works in Waiting Lobby while lobby_only is active
        $this->withHeaders(['X-Player-Token' => $guest->session_token])
            ->postJson('/api/voice/sync', [
                'last_signal_id' => 0,
                'outbound' => [
                    ['target_id' => $host->id, 'type' => 'offer', 'payload' => '{"type":"offer","sdp":"v=0"}'],
                    ['target_id' => $host->id, 'type' => 'ice', 'payload' => '{"candidate":"cand1"}'],
                ],
            ])
            ->assertOk();

        $hostPoll = $this->withHeaders(['X-Player-Token' => $host->session_token])
            ->postJson('/api/voice/sync', ['last_signal_id' => 0])
            ->assertOk()
            ->assertJsonCount(2, 'data.signals');
        $this->assertSame('offer', $hostPoll->json('data.signals.0.type'));
        $this->assertSame('ice', $hostPoll->json('data.signals.1.type'));

        // Start main game -> voice disconnects and signaling/rejoin is denied (403)
        $this->withHeaders(['X-Player-Token' => $host->session_token])
            ->postJson('/api/game/start')
            ->assertOk()
            ->assertJsonPath('data.features.voice_chat_scope', 'lobby_only')
            ->assertJsonPath('data.features.voice_allowed_now', false);

        $this->assertFalse($host->fresh()->voice_joined);
        $this->assertFalse($guest->fresh()->voice_joined);
        $this->assertSame(0, VoiceSignal::query()->count());

        $this->withHeaders(['X-Player-Token' => $host->session_token])
            ->postJson('/api/voice/state', ['joined' => true])
            ->assertStatus(403);

        // 2. Scope: game_only -> allowed in Playing, blocked once GameOver/Finished, blocked in Lobby
        Setting::setValue('voice_chat_scope', 'game_only');

        $this->withHeaders(['X-Player-Token' => $host->session_token])
            ->postJson('/api/voice/state', ['joined' => true])
            ->assertOk()
            ->assertJsonPath('data.voice_allowed_now', true);

        // Advance to GameOver -> voice clears and disallows joining
        $this->withHeaders(['X-Player-Token' => $host->session_token])->postJson('/api/game/skip-turn')->assertOk();
        $this->withHeaders(['X-Player-Token' => $host->session_token])->postJson('/api/game/skip-turn')->assertOk();

        $this->assertSame(RoomStatus::Finished, $room->fresh()->status);
        $this->assertFalse($host->fresh()->voice_joined);

        $this->withHeaders(['X-Player-Token' => $host->session_token])
            ->postJson('/api/voice/state', ['joined' => true])
            ->assertStatus(403);

        // 3. Scope: disabled -> hides header buttons on view and rejects API calls
        Setting::setValue('voice_chat_scope', 'disabled');
        $this->get("/room/{$room->room_code}")
            ->assertOk()
            ->assertSee('"voiceScope":"disabled"', false)
            ->assertSee('hidden neo-btn', false);

        $this->withHeaders(['X-Player-Token' => $guest->session_token])
            ->postJson('/api/voice/state', ['joined' => true])
            ->assertStatus(403);
    }

    public function test_voice_auto_mute_drawer_capacity_limit_and_cross_room_signal_isolation(): void
    {
        $roomA = Room::factory()->playing()->create();
        $drawer = Player::factory()->for($roomA)->host()->create(['username' => 'Drawer', 'session_token' => 'va_d', 'voice_joined' => true]);
        $guesser1 = Player::factory()->for($roomA)->create(['username' => 'G1', 'session_token' => 'va_g1', 'voice_joined' => true]);
        $guesser2 = Player::factory()->for($roomA)->create(['username' => 'G2', 'session_token' => 'va_g2']);
        $roomA->update(['host_id' => $drawer->id]);

        $roomB = Room::factory()->playing()->create();
        $outsider = Player::factory()->for($roomB)->create(['username' => 'Outsider', 'session_token' => 'vb_o', 'voice_joined' => true]);

        $round = Round::factory()->for($roomA)->create([
            'drawer_id' => $drawer->id,
            'status' => RoundStatus::Drawing,
            'start_time' => now(),
            'end_time' => now()->addSeconds(50),
        ]);

        Setting::setValue('voice_chat_scope', 'always');
        Setting::setValue('voice_mute_drawer', '1');
        Setting::setValue('voice_max_participants', '2');

        // 2 players already joined -> 3rd hits voice_max_participants cap (409)
        $this->withHeaders(['X-Player-Token' => $guesser2->session_token])
            ->postJson('/api/voice/state', ['joined' => true])
            ->assertStatus(409);

        // Active drawer is effectively muted during Drawing when voice_mute_drawer=1
        $sync = $this->withHeaders(['X-Player-Token' => $guesser1->session_token])
            ->postJson('/api/game/sync')
            ->assertOk();

        $drawerEntry = collect($sync->json('data.players'))->firstWhere('id', $drawer->id);
        $guesserEntry = collect($sync->json('data.players'))->firstWhere('id', $guesser1->id);
        $this->assertTrue($drawerEntry['voice_effective_muted']);
        $this->assertFalse($guesserEntry['voice_effective_muted']);

        // Cross-room signaling target is ignored and never stored
        $this->withHeaders(['X-Player-Token' => $guesser1->session_token])
            ->postJson('/api/voice/sync', [
                'last_signal_id' => 0,
                'outbound' => [
                    ['target_id' => $outsider->id, 'type' => 'offer', 'payload' => 'bad'],
                ],
            ])
            ->assertOk();

        $this->assertSame(0, VoiceSignal::query()->where('target_id', $outsider->id)->count());

        // Turn moves to Ended -> drawer is unmuted cleanly
        $round->update(['status' => RoundStatus::Ended]);
        $endedSync = $this->withHeaders(['X-Player-Token' => $guesser1->session_token])
            ->postJson('/api/game/sync')
            ->assertOk();
        $drawerEndedEntry = collect($endedSync->json('data.players'))->firstWhere('id', $drawer->id);
        $this->assertFalse($drawerEndedEntry['voice_effective_muted']);
    }

    public function test_admin_settings_manage_voice_scope_ice_validation_and_public_filtering(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin, 'admin')
            ->get('/admin/settings')
            ->assertOk()
            ->assertSee('Player Voice / Audio Chat Controls')
            ->assertSee('Waiting Lobby Only');

        // Reject non-STUN/TURN URL schemes inside ICE JSON
        $badPayload = array_merge(Setting::defaults(), [
            'voice_chat_scope' => 'lobby_only',
            'voice_ice_servers_json' => json_encode([['urls' => 'http://evil.invalid']]),
        ]);
        $this->actingAs($admin, 'admin')
            ->put('/admin/settings', $badPayload)
            ->assertSessionHasErrors('voice_ice_servers_json');

        $room = Room::factory()->playing()->create();
        $activeSpeaker = Player::factory()->for($room)->host()->create(['voice_joined' => true, 'session_token' => 'v_adm_1']);

        // Valid update switches to lobby_only -> clears active playing room's voice speakers immediately
        $goodPayload = array_merge(Setting::defaults(), [
            'voice_chat_scope' => 'lobby_only',
            'voice_max_participants' => 16,
            'voice_ice_servers_json' => json_encode([['urls' => 'stun:stun.example.org:3478']]),
        ]);
        unset($goodPayload['voice_mute_drawer']);

        $this->actingAs($admin, 'admin')
            ->put('/admin/settings', $goodPayload)
            ->assertRedirect('/admin/settings');

        $this->assertSame('lobby_only', Setting::getString('voice_chat_scope'));
        $this->assertSame('0', Setting::getString('voice_mute_drawer'));
        $this->assertSame('16', Setting::getString('voice_max_participants'));
        $this->assertFalse($activeSpeaker->fresh()->voice_joined);

        // Public unauthenticated /api/settings hides raw ICE credentials JSON while authenticated room sync gets parsed ICE servers
        $this->getJson('/api/settings')
            ->assertOk()
            ->assertJsonMissingPath('data.settings.voice_ice_servers_json')
            ->assertJsonPath('data.settings.voice_chat_scope', 'lobby_only');

        $this->withHeaders(['X-Player-Token' => $activeSpeaker->session_token])
            ->postJson('/api/game/sync')
            ->assertOk()
            ->assertJsonPath('data.features.voice_ice_servers.0.urls', 'stun:stun.example.org:3478');
    }

    public function test_admin_can_disable_voice_globally_from_settings_dashboard_or_per_room(): void
    {
        $admin = $this->createAdmin();

        $roomA = Room::factory()->playing()->create();
        $speakerA = Player::factory()->for($roomA)->host()->create([
            'username' => 'SpeakerA',
            'session_token' => 'tok_sp_a',
            'voice_joined' => true,
        ]);
        $roomA->update(['host_id' => $speakerA->id]);

        $roomB = Room::factory()->playing()->create();
        $speakerB = Player::factory()->for($roomB)->host()->create([
            'username' => 'SpeakerB',
            'session_token' => 'tok_sp_b',
            'voice_joined' => true,
        ]);
        $roomB->update(['host_id' => $speakerB->id]);

        // 1. Settings page renders dedicated Enable Voice / Audio Chat toggle
        $this->actingAs($admin, 'admin')
            ->get('/admin/settings')
            ->assertOk()
            ->assertSee('Enable Voice / Audio Chat for Players');

        // Unchecking voice_chat_enabled while scope stays lobby_only globally disables voice chat cleanly
        $payload = array_merge(Setting::defaults(), [
            'voice_chat_scope' => 'lobby_only',
        ]);
        unset($payload['voice_chat_enabled']);

        $this->actingAs($admin, 'admin')
            ->put('/admin/settings', $payload)
            ->assertRedirect('/admin/settings');

        $this->assertSame('0', Setting::getString('voice_chat_enabled'));
        $this->assertSame('lobby_only', Setting::getString('voice_chat_scope'));
        $this->assertFalse(Setting::isVoiceChatEnabled());
        $this->assertSame('disabled', Setting::effectiveVoiceChatScope());
        $this->assertFalse($speakerA->fresh()->voice_joined);
        $this->assertFalse($speakerB->fresh()->voice_joined);

        $this->get("/room/{$roomA->room_code}")
            ->assertOk()
            ->assertSee('"voiceEnabled":false', false)
            ->assertSee('"voiceScope":"disabled"', false)
            ->assertSee('hidden neo-btn', false);

        $this->withHeaders(['X-Player-Token' => $speakerA->session_token])
            ->postJson('/api/voice/state', ['joined' => true])
            ->assertStatus(403);

        // 2. Dashboard 1-click quick toggle re-enables global voice cleanly (preserving 'lobby_only' or enabling 'always')
        Setting::setValue('voice_chat_scope', 'always');
        $this->actingAs($admin, 'admin')
            ->post('/admin/settings/voice-toggle', ['enabled' => '1'])
            ->assertRedirect();

        $this->assertTrue(Setting::isVoiceChatEnabled());

        $this->withHeaders(['X-Player-Token' => $speakerA->session_token])
            ->postJson('/api/voice/state', ['joined' => true])
            ->assertOk();
        $this->withHeaders(['X-Player-Token' => $speakerB->session_token])
            ->postJson('/api/voice/state', ['joined' => true])
            ->assertOk();

        // 3. Per-room admin toggle disables voice inside Room A only without affecting Room B
        $this->actingAs($admin, 'admin')
            ->get("/admin/rooms/{$roomA->id}")
            ->assertOk()
            ->assertSee('Disable Voice in This Room');

        $this->actingAs($admin, 'admin')
            ->post("/admin/rooms/{$roomA->id}/action", ['action' => 'toggle_voice'])
            ->assertRedirect("/admin/rooms/{$roomA->id}");

        $this->assertFalse($roomA->fresh()->voice_enabled);
        $this->assertFalse($speakerA->fresh()->voice_joined);
        $this->assertTrue($speakerB->fresh()->voice_joined);

        $this->withHeaders(['X-Player-Token' => $speakerA->session_token])
            ->postJson('/api/voice/state', ['joined' => true])
            ->assertStatus(403);

        $this->withHeaders(['X-Player-Token' => $speakerB->session_token])
            ->postJson('/api/voice/sync', ['last_signal_id' => 0])
            ->assertOk();

        $this->get("/room/{$roomA->room_code}")
            ->assertOk()
            ->assertSee('"voiceEnabled":false', false)
            ->assertSee('"voiceScope":"disabled"', false);

        // 4. Dashboard 1-click Disable Voice Chat shuts down remaining speakers globally
        $this->actingAs($admin, 'admin')
            ->get('/admin')
            ->assertOk()
            ->assertSee('Disable Voice Chat Globally');

        $this->actingAs($admin, 'admin')
            ->post('/admin/settings/voice-toggle', ['enabled' => '0'])
            ->assertRedirect();

        $this->assertFalse(Setting::isVoiceChatEnabled());
        $this->assertFalse($speakerB->fresh()->voice_joined);
        $this->withHeaders(['X-Player-Token' => $speakerB->session_token])
            ->postJson('/api/voice/state', ['joined' => true])
            ->assertStatus(403);
    }

    public function test_admin_controls_voice_guessing_feature_config_and_language(): void
    {
        $admin = $this->createAdmin();
        $room = Room::factory()->create();
        $player = Player::factory()->for($room)->host()->create(['session_token' => 'vg_tok']);
        $room->update(['host_id' => $player->id]);

        $this->actingAs($admin, 'admin')
            ->get('/admin/settings')
            ->assertOk()
            ->assertSee('Speak-to-Guess (Hands-Free Voice Guessing)')
            ->assertSee('voice_guess_lang', false);

        // 1. Update language + switch to Review First (auto_submit off)
        $payload = array_merge(Setting::defaults(), [
            'voice_guess_enabled' => '1',
            'voice_guess_lang' => 'en-IN',
        ]);
        unset($payload['maintenance_mode'], $payload['voice_guess_auto_submit']);

        $this->actingAs($admin, 'admin')
            ->put('/admin/settings', $payload)
            ->assertRedirect('/admin/settings');

        $this->assertSame('1', Setting::getString('voice_guess_enabled'));
        $this->assertSame('0', Setting::getString('voice_guess_auto_submit'));
        $this->assertSame('en-IN', Setting::getString('voice_guess_lang'));

        $this->actingAs($admin, 'admin')
            ->get('/admin')
            ->assertOk()
            ->assertSee('Speak-to-guess')
            ->assertSee('Review First');

        $this->withHeaders(['X-Player-Token' => $player->session_token])
            ->postJson('/api/game/sync')
            ->assertOk()
            ->assertJsonPath('data.features.voice_guess_enabled', true)
            ->assertJsonPath('data.features.voice_guess_auto_submit', false)
            ->assertJsonPath('data.features.voice_guess_lang', 'en-IN');

        // 2. Disable Speak-to-Guess globally -> sync reflects false immediately
        unset($payload['voice_guess_enabled']);
        $this->actingAs($admin, 'admin')
            ->put('/admin/settings', $payload)
            ->assertRedirect('/admin/settings');

        $this->withHeaders(['X-Player-Token' => $player->session_token])
            ->postJson('/api/game/sync')
            ->assertOk()
            ->assertJsonPath('data.features.voice_guess_enabled', false);
    }
}
