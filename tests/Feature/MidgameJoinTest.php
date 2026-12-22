<?php

namespace Tests\Feature;

use App\Enums\MessageType;
use App\Enums\RoomStatus;
use App\Enums\RoundStatus;
use App\Enums\WordDifficulty;
use App\Models\Admin;
use App\Models\Player;
use App\Models\Room;
use App\Models\Round;
use App\Models\Setting;
use App\Models\Word;
use Database\Seeders\WordSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MidgameJoinTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): Admin
    {
        return Admin::query()->create([
            'username' => 'midgameadmin',
            'password_hash' => Hash::make('secret123'),
            'created_at' => now(),
        ]);
    }

    public function test_player_can_join_midgame_replay_active_strokes_and_guess_to_score(): void
    {
        $word = Word::factory()->create(['word' => 'Rocket', 'difficulty' => WordDifficulty::Easy]);
        $room = Room::factory()->playing()->create([
            'max_rounds' => 2,
            'current_round' => 1,
            'max_players' => 5,
            'round_duration' => 60,
        ]);

        $drawer = Player::factory()->for($room)->host()->create([
            'username' => 'Alice',
            'turn_order' => 0,
            'score' => 50,
            'session_token' => 'mg_drawer',
        ]);
        $guesser = Player::factory()->for($room)->create([
            'username' => 'Bob',
            'turn_order' => 1,
            'score' => 30,
            'session_token' => 'mg_guesser',
        ]);
        $room->update(['host_id' => $drawer->id]);

        Round::factory()->create([
            'room_id' => $room->id,
            'round_number' => 1,
            'drawer_id' => $drawer->id,
            'drawer_turn_order' => 0,
            'word_id' => $word->id,
            'status' => RoundStatus::Drawing,
            'start_time' => now(),
            'end_time' => now()->addSeconds(50),
        ]);

        // Drawer records strokes before newcomer arrives
        $this->withHeaders(['X-Player-Token' => $drawer->session_token])
            ->postJson('/api/draw/strokes', [
                'color' => '#1e1e1e',
                'size' => 6,
                'points' => [['x' => 0.2, 'y' => 0.2], ['x' => 0.6, 'y' => 0.6]],
                'seq' => 1,
                'is_start' => true,
            ])
            ->assertOk();

        // Latecomer joins mid-round cleanly
        $joinRes = $this->postJson('/api/rooms/join', [
            'username' => 'Charlie',
            'room_code' => $room->room_code,
            'avatar' => '🚀',
        ])->assertOk()
            ->assertJsonPath('data.joined_midgame', true)
            ->assertJsonPath('data.can_draw', true)
            ->assertJsonPath('data.score', 0);

        $charlieTok = (string) $joinRes->json('data.token');

        // Latecomer syncs live drawing state, masked word, and strokes from stroke #0
        $this->withHeaders(['X-Player-Token' => $charlieTok])
            ->postJson('/api/game/sync')
            ->assertOk()
            ->assertJsonPath('data.round.status', RoundStatus::Drawing->value)
            ->assertJsonPath('data.round.word_len', 6)
            ->assertJsonPath('data.features.midgame_join_allowed_now', true);

        $this->withHeaders(['X-Player-Token' => $charlieTok])
            ->getJson('/api/draw/strokes?last_id=0')
            ->assertOk()
            ->assertJsonCount(1, 'data.strokes')
            ->assertJsonPath('data.strokes.0.color', '#1e1e1e');

        // Latecomer guesses correctly and earns points
        $this->withHeaders(['X-Player-Token' => $charlieTok])
            ->postJson('/api/chat/messages', ['message' => 'rocket'])
            ->assertOk()
            ->assertJsonPath('data.messages.0.type', MessageType::Guess->value);

        $charlie = Player::query()->where('session_token', $charlieTok)->firstOrFail();
        $this->assertGreaterThan(0, $charlie->score);
        $this->assertSame(2, $charlie->turn_order);

        // Finished rooms remain closed against late joining
        $room->update(['status' => RoomStatus::Finished]);
        $this->postJson('/api/rooms/join', [
            'username' => 'Dave',
            'room_code' => $room->room_code,
        ])->assertStatus(409);
    }

    public function test_admin_controls_visibility_final_round_lock_score_mode_and_draw_rotation(): void
    {
        $this->seed(WordSeeder::class);
        $admin = $this->createAdmin();

        // 1. Visibility scopes: public_only vs private_only
        $pubRoom = Room::factory()->playing()->create([
            'is_public' => true,
            'max_rounds' => 3,
            'current_round' => 2,
            'max_players' => 6,
        ]);
        $privRoom = Room::factory()->playing()->create([
            'is_public' => false,
            'max_rounds' => 3,
            'current_round' => 3,
            'max_players' => 6,
        ]);

        $pubHost = Player::factory()->for($pubRoom)->host()->create(['turn_order' => 0, 'score' => 80]);
        Player::factory()->for($pubRoom)->create(['turn_order' => 1, 'score' => 40]);
        $pubRoom->update(['host_id' => $pubHost->id]);

        $privHost = Player::factory()->for($privRoom)->host()->create(['turn_order' => 0, 'score' => 100]);
        Player::factory()->for($privRoom)->create(['turn_order' => 1, 'score' => 50]);
        $privRoom->update(['host_id' => $privHost->id]);

        $payload = array_merge(Setting::defaults(), [
            'allow_midgame_join' => '1',
            'midgame_join_visibility' => 'public_only',
            'midgame_show_in_public_lobby' => '1',
            'midgame_initial_score_mode' => 'half_avg',
        ]);
        unset($payload['maintenance_mode'], $payload['midgame_allow_final_round'], $payload['midgame_allow_draw_turn']);

        $this->actingAs($admin, 'admin')
            ->put('/admin/settings', $payload)
            ->assertRedirect('/admin/settings');

        // Private room blocked while public_only
        $this->postJson('/api/rooms/join', [
            'username' => 'PrivTry',
            'room_code' => $privRoom->room_code,
        ])->assertStatus(409);

        // Public room (round 2/3) succeeds with 50% room avg starting score (floor((80+40)/2 * 0.5) = 30) & can_draw=false
        $pubJoin = $this->postJson('/api/rooms/join', [
            'username' => 'CatchUp',
            'room_code' => $pubRoom->room_code,
        ])->assertOk()
            ->assertJsonPath('data.score', 30)
            ->assertJsonPath('data.can_draw', false);

        // When round is in final round & midgame_allow_final_round = '0', joining locks
        $pubRoom->update(['current_round' => 3]);
        $this->postJson('/api/rooms/join', [
            'username' => 'TooLate',
            'room_code' => $pubRoom->room_code,
        ])->assertStatus(409);

        // 2. Switching to private_only + min_player + midgame_allow_final_round = 1
        $payload['midgame_join_visibility'] = 'private_only';
        $payload['midgame_allow_final_round'] = '1';
        $payload['midgame_initial_score_mode'] = 'min_player';
        $this->actingAs($admin, 'admin')->put('/admin/settings', $payload)->assertRedirect('/admin/settings');

        $this->postJson('/api/rooms/join', [
            'username' => 'PubBlocked',
            'room_code' => $pubRoom->room_code,
        ])->assertStatus(409);

        $privJoin = $this->postJson('/api/rooms/join', [
            'username' => 'MinJoiner',
            'room_code' => $privRoom->room_code,
        ])->assertOk()
            ->assertJsonPath('data.score', 50)
            ->assertJsonPath('data.can_draw', false);

        // Guess-only late joiner is excluded from upcoming draw turn in the current match
        $word = Word::query()->firstOrFail();
        $this->actingAs($admin, 'admin')
            ->post("/admin/rooms/{$privRoom->id}/action", ['action' => 'next_turn'])
            ->assertRedirect();

        $nextRound = Round::query()->where('room_id', $privRoom->id)->latest('id')->firstOrFail();
        $minJoinerId = (int) $privJoin->json('data.id');
        $this->assertNotSame($minJoinerId, (int) $nextRound->drawer_id);

        // Next match start resets can_draw = true cleanly
        $privRoom->update(['status' => RoomStatus::Finished]);
        $this->withHeaders(['X-Player-Token' => $privHost->session_token])
            ->postJson('/api/game/start')
            ->assertOk();
        $this->assertTrue((bool) Player::query()->findOrFail($minJoinerId)->can_draw);
        $this->assertNotNull($pubJoin->json('data.token'));
        $this->assertNotNull($word->id);
    }

    public function test_public_lobby_quickplay_and_per_room_admin_toggles_respect_midgame_policies(): void
    {
        $this->seed(WordSeeder::class);
        $admin = $this->createAdmin();

        $room = Room::factory()->playing()->create([
            'is_public' => true,
            'room_name' => 'Live Party Canvas',
            'max_rounds' => 3,
            'current_round' => 1,
            'max_players' => 5,
        ]);
        $host = Player::factory()->for($room)->host()->create(['turn_order' => 0, 'session_token' => 'p_host']);
        $room->update(['host_id' => $host->id]);

        // Public rooms API exposes live playing room cleanly
        $this->getJson('/api/rooms/public')
            ->assertOk()
            ->assertJsonFragment([
                'room_code' => $room->room_code,
                'status' => 'playing',
                'is_playing' => true,
                'current_round' => 1,
            ]);

        // Admin disables midgame_show_in_public_lobby -> hidden from list, but direct room code still works
        Setting::setValue('midgame_show_in_public_lobby', '0');
        $this->getJson('/api/rooms/public')
            ->assertOk()
            ->assertJsonCount(0, 'data.rooms');

        Setting::setValue('midgame_show_in_public_lobby', '1');

        // Quick Play matches into open live public room when no lobby room exists
        $qp = $this->postJson('/api/rooms/quick-play', ['username' => 'QuickHop'])
            ->assertOk()
            ->assertJsonPath('data.room_code', $room->room_code)
            ->assertJsonPath('data.matched_existing', true);
        $this->assertNotEmpty($qp->json('data.token'));

        // Per-room admin toggle locks this specific room against late joins
        $this->actingAs($admin, 'admin')
            ->post("/admin/rooms/{$room->id}/action", ['action' => 'toggle_midgame_join'])
            ->assertRedirect("/admin/rooms/{$room->id}");
        $this->assertFalse((bool) $room->fresh()->allow_midgame_join);

        $this->postJson('/api/rooms/join', [
            'username' => 'LockedOut',
            'room_code' => $room->room_code,
        ])->assertStatus(409);

        // Quick-play skips locked playing room instead of failing
        $qp2 = $this->postJson('/api/rooms/quick-play', ['username' => 'FreshPlayer'])
            ->assertOk();
        $this->assertNotSame($room->room_code, $qp2->json('data.room_code'));

        // Global Dashboard toggle disables & re-enables midgame join globally
        $this->actingAs($admin, 'admin')
            ->post('/admin/settings/midgame-toggle', ['enabled' => '0'])
            ->assertRedirect();
        $this->assertSame('0', Setting::getString('allow_midgame_join'));

        // Hides midgame section on lobby create-room modal when globally disabled
        $this->get('/')
            ->assertOk()
            ->assertDontSee('crs-midgame-section', false);

        $this->actingAs($admin, 'admin')
            ->post('/admin/settings/midgame-toggle', ['enabled' => '1'])
            ->assertRedirect();
        $this->assertSame('1', Setting::getString('allow_midgame_join'));

        $this->get('/')
            ->assertOk()
            ->assertSee('crs-midgame-section', false);

        // Admin UI renders midgame controls cleanly
        $this->actingAs($admin, 'admin')
            ->get('/admin')
            ->assertOk()
            ->assertSee('Mid-game joining')
            ->assertSee('Disable Mid-Game Join Globally');

        $this->actingAs($admin, 'admin')
            ->get('/admin/settings')
            ->assertOk()
            ->assertSee('Mid-Game / Late Join Controls');

        $this->actingAs($admin, 'admin')
            ->get("/admin/rooms/{$room->id}")
            ->assertOk()
            ->assertSee('Mid-Game Late Joining');
    }
}
