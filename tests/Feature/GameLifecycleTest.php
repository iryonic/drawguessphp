<?php

namespace Tests\Feature;

use App\Enums\MessageType;
use App\Enums\RoomStatus;
use App\Enums\RoundStatus;
use App\Enums\WordDifficulty;
use App\Models\Player;
use App\Models\Room;
use App\Models\Round;
use App\Models\Setting;
use App\Models\Word;
use Database\Seeders\WordSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GameLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_player_auth_middleware_rejects_missing_array_or_invalid_session(): void
    {
        $this->postJson('/api/game/sync', [])
            ->assertStatus(401)
            ->assertJsonPath('error', 'Invalid Session');

        $this->postJson('/api/game/sync', ['token' => ['array-attack']])
            ->assertStatus(401)
            ->assertJsonPath('error', 'Invalid Session');

        $this->postJson('/api/game/sync', ['token' => 'bad-token'])
            ->assertStatus(401)
            ->assertJsonPath('error', 'Invalid Session');
    }

    public function test_room_creation_joining_capacity_validation_and_leaving_migrates_host(): void
    {
        $createRes = $this->postJson('/api/rooms', [
            'username' => 'Alice',
            'avatar' => '🐱',
            'max_rounds' => 5,
            'round_duration' => 60,
            'max_players' => 2,
        ])->assertOk();

        $code = $createRes->json('data.room_code');
        $aliceToken = $createRes->json('data.token');
        $this->assertSame($createRes->json('data.player_id'), $createRes->json('data.id'));

        // Duplicate username rejected
        $this->postJson('/api/rooms/join', [
            'username' => 'Alice',
            'room_code' => $code,
        ])
            ->assertStatus(409)
            ->assertJsonPath('error', 'Username taken in this room');

        // Non-existent room rejected
        $this->postJson('/api/rooms/join', [
            'username' => 'Bob',
            'room_code' => 'NOPE9',
        ])
            ->assertStatus(404)
            ->assertJsonPath('error', 'Room not found');

        $joinRes = $this->postJson('/api/rooms/join', [
            'username' => 'Bob',
            'room_code' => strtolower($code),
            'avatar' => '🐶',
        ])->assertOk();

        $bobToken = $joinRes->json('data.token');

        // Room capacity cap enforced (max_players = 2)
        $this->postJson('/api/rooms/join', [
            'username' => 'Charlie',
            'room_code' => $code,
        ])
            ->assertStatus(409)
            ->assertJsonPath('error', 'Room is full');

        // Host leaves -> Bob becomes host
        $this->withHeaders(['X-Player-Token' => $aliceToken])
            ->postJson('/api/rooms/leave')
            ->assertOk();

        $this->assertDatabaseHas('players', [
            'session_token' => $bobToken,
            'is_host' => true,
        ]);

        $this->assertDatabaseHas('messages', [
            'message' => 'Bob is now host',
            'type' => MessageType::System->value,
        ]);
    }

    public function test_full_round_lifecycle_drawing_validation_and_guessing(): void
    {
        $this->seed(WordSeeder::class);

        $room = Room::factory()->create(['max_rounds' => 2, 'round_duration' => 60]);
        $host = Player::factory()->for($room)->host()->create([
            'username' => 'Host',
            'session_token' => 'tok_host',
        ]);
        $room->update(['host_id' => $host->id]);

        // Minimum 2 players required to start
        $this->withHeaders(['X-Player-Token' => $host->session_token])
            ->postJson('/api/game/start')
            ->assertStatus(422);

        $guest = Player::factory()->for($room)->create([
            'username' => 'Guesser',
            'session_token' => 'tok_guest',
        ]);

        // Non-host cannot start
        $this->withHeaders(['X-Player-Token' => $guest->session_token])
            ->postJson('/api/game/start')
            ->assertOk();
        $this->assertSame(RoomStatus::Lobby, $room->fresh()->status);

        // Host starts game -> enters choosing phase
        $this->withHeaders(['X-Player-Token' => $host->session_token])
            ->postJson('/api/game/start')
            ->assertOk()
            ->assertJsonPath('data.room.status', RoomStatus::Playing->value)
            ->assertJsonPath('data.round.status', RoundStatus::Choosing->value);

        // Joining an in-progress room fails when admin disables mid-game join
        Setting::setValue('allow_midgame_join', '0');
        $this->postJson('/api/rooms/join', [
            'username' => 'Latecomer',
            'room_code' => $room->room_code,
        ])->assertStatus(409);
        Setting::setValue('allow_midgame_join', '1');

        $round = Round::query()->where('room_id', $room->id)->latest('id')->firstOrFail();
        $drawer = $round->drawer_id === $host->id ? $host : $guest;
        $guesser = $drawer->id === $host->id ? $guest : $host;
        $optionIds = $round->wordOptionIds();
        $wordId = $optionIds[0];
        $word = Word::query()->findOrFail($wordId);

        // Choosing a word outside word_options is rejected
        $outsideWord = Word::query()->whereNotIn('id', $optionIds)->firstOrFail();
        $this->withHeaders(['X-Player-Token' => $drawer->session_token])
            ->postJson('/api/game/select-word', ['word_id' => $outsideWord->id])
            ->assertStatus(422);

        // Drawer selects valid word -> moves to countdown
        $this->withHeaders(['X-Player-Token' => $drawer->session_token])
            ->postJson('/api/game/select-word', ['word_id' => $wordId])
            ->assertOk()
            ->assertJsonPath('data.round.status', RoundStatus::Countdown->value);

        // Drawer cannot chat during countdown
        $this->withHeaders(['X-Player-Token' => $drawer->session_token])
            ->postJson('/api/chat/messages', ['message' => $word->word])
            ->assertStatus(403);

        // Simulate countdown expiration -> moves to drawing
        $round->update(['end_time' => now()->subSecond()]);

        $this->withHeaders(['X-Player-Token' => $drawer->session_token])
            ->postJson('/api/game/sync')
            ->assertOk()
            ->assertJsonPath('data.round.status', RoundStatus::Drawing->value)
            ->assertJsonPath('data.round.word', $word->word);

        // Guesser sees masked word, not the secret word
        $guesserSync = $this->withHeaders(['X-Player-Token' => $guesser->session_token])
            ->postJson('/api/game/sync')
            ->assertOk();
        $this->assertNotSame($word->word, $guesserSync->json('data.round.word'));

        // Spoofed color / invalid points rejected
        $this->withHeaders(['X-Player-Token' => $drawer->session_token])
            ->postJson('/api/draw/strokes', [
                'color' => 'CLEAR',
                'size' => 5,
                'points' => [['x' => 0.1, 'y' => 0.1]],
            ])
            ->assertStatus(422);

        // Guesser cannot draw
        $this->withHeaders(['X-Player-Token' => $guesser->session_token])
            ->postJson('/api/draw/strokes', [
                'color' => '#000000',
                'size' => 5,
                'points' => [['x' => 0.1, 'y' => 0.1]],
            ])
            ->assertStatus(403);

        $strokeRes = $this->withHeaders(['X-Player-Token' => $drawer->session_token])
            ->postJson('/api/draw/strokes', [
                'color' => '#ef4444',
                'size' => 8,
                'points' => json_encode([['x' => 0.2, 'y' => 0.3], ['x' => 0.4, 'y' => 0.5]]),
                'seq' => 1,
                'is_start' => 'true',
            ])
            ->assertOk();

        $this->assertGreaterThan(0, $strokeRes->json('data.id'));

        $this->withHeaders(['X-Player-Token' => $drawer->session_token])
            ->postJson('/api/draw/fill', [
                'color' => '#ffeb3b',
                'x' => 0.5,
                'y' => 0.5,
            ])
            ->assertOk();

        $this->assertDatabaseHas('strokes', [
            'round_id' => $round->id,
            'color' => 'FILL:#ffeb3b',
            'is_start' => true,
        ]);

        $this->withHeaders(['X-Player-Token' => $drawer->session_token])->postJson('/api/draw/undo')->assertOk();
        $this->withHeaders(['X-Player-Token' => $drawer->session_token])->postJson('/api/draw/clear')->assertOk();

        $this->withHeaders(['X-Player-Token' => $guesser->session_token])
            ->getJson('/api/draw/strokes?last_id=0')
            ->assertOk()
            ->assertJsonCount(4, 'data.strokes');

        // Drawer cannot chat while drawing
        $this->withHeaders(['X-Player-Token' => $drawer->session_token])
            ->postJson('/api/chat/messages', ['message' => 'psst'])
            ->assertStatus(403);

        // Overly long >255 byte guesses and arrays return 422 cleanly (no PHP 8 levenshtein ValueError 500)
        $this->withHeaders(['X-Player-Token' => $guesser->session_token])
            ->postJson('/api/chat/messages', ['message' => str_repeat('a', 300)])
            ->assertStatus(422);

        $this->withHeaders(['X-Player-Token' => $guesser->session_token])
            ->postJson('/api/chat/messages', ['message' => ['not-a-string']])
            ->assertStatus(422);

        // Guesser sends reaction and wrong chat
        $this->withHeaders(['X-Player-Token' => $guesser->session_token])
            ->postJson('/api/chat/reactions', ['emoji' => '👏'])
            ->assertOk();

        $this->withHeaders(['X-Player-Token' => $guesser->session_token])
            ->postJson('/api/chat/messages', ['message' => 'random guess'])
            ->assertOk();

        $this->withHeaders(['X-Player-Token' => $guesser->session_token])
            ->getJson('/api/chat/messages?last_id=0')
            ->assertOk()
            ->assertJsonStructure(['success', 'data' => ['messages']]);

        // Guesser submits exact word (case-insensitive)
        $this->withHeaders(['X-Player-Token' => $guesser->session_token])
            ->postJson('/api/chat/messages', ['message' => strtoupper($word->word)])
            ->assertOk();

        $this->assertGreaterThan(0, $guesser->fresh()->score);

        // Next sync sees all active guessers guessed -> ends round early and awards drawer bonus
        $this->withHeaders(['X-Player-Token' => $drawer->session_token])
            ->postJson('/api/game/sync')
            ->assertOk()
            ->assertJsonPath('data.round.status', RoundStatus::Ended->value);

        $this->assertSame(15, $drawer->fresh()->score);

        // Fetching strokes during ended does NOT cause HTTP 400 storm
        $this->withHeaders(['X-Player-Token' => $guesser->session_token])
            ->getJson('/api/draw/strokes?last_id=0')
            ->assertOk();
    }

    public function test_close_guess_triggers_so_close_hint_and_blocks_expired_guesses(): void
    {
        $word = Word::factory()->create(['word' => 'Elephant', 'difficulty' => WordDifficulty::Medium]);
        $room = Room::factory()->playing()->create();
        $drawer = Player::factory()->for($room)->host()->create(['session_token' => 'tok_d']);
        $guesser = Player::factory()->for($room)->create(['session_token' => 'tok_g']);

        $round = Round::factory()->create([
            'room_id' => $room->id,
            'drawer_id' => $drawer->id,
            'word_id' => $word->id,
            'status' => RoundStatus::Drawing,
            'start_time' => now(),
            'end_time' => now()->addSeconds(50),
        ]);

        $this->withHeaders(['X-Player-Token' => $guesser->session_token])
            ->postJson('/api/chat/messages', ['message' => 'Elephnt'])
            ->assertOk();

        $this->assertDatabaseHas('messages', [
            'room_id' => $room->id,
            'player_id' => $guesser->id,
            'message' => 'is so close!',
            'type' => MessageType::System->value,
        ]);

        // Once end_time passes, exact guesses do not award score
        $round->update(['end_time' => now()->subSecond()]);
        $this->withHeaders(['X-Player-Token' => $guesser->session_token])
            ->postJson('/api/chat/messages', ['message' => 'Elephant'])
            ->assertOk();

        $this->assertSame(0, $guesser->fresh()->score);
    }

    public function test_rotation_survives_drawer_deletion_and_game_over_does_not_auto_restart(): void
    {
        $word = Word::factory()->create(['word' => 'Banana', 'difficulty' => WordDifficulty::Easy]);
        $room = Room::factory()->playing()->create(['max_rounds' => 1, 'round_duration' => 60]);
        $p1 = Player::factory()->for($room)->host()->create(['turn_order' => 0, 'session_token' => 't1']);
        $p2 = Player::factory()->for($room)->create(['turn_order' => 1, 'session_token' => 't2']);
        $p3 = Player::factory()->for($room)->create(['turn_order' => 2, 'session_token' => 't3']);
        $room->update(['host_id' => $p1->id]);

        $round = Round::factory()->create([
            'room_id' => $room->id,
            'round_number' => 1,
            'drawer_id' => $p2->id,
            'drawer_turn_order' => 1,
            'word_id' => $word->id,
            'word_options' => (string) $word->id,
            'status' => RoundStatus::Drawing,
            'start_time' => now()->subSeconds(48),
            'end_time' => now()->addSeconds(12),
        ]);

        // Hints revealed at 50% and 75%
        $sync = $this->withHeaders(['X-Player-Token' => $p3->session_token])
            ->postJson('/api/game/sync')
            ->assertOk();
        $this->assertCount(2, $round->fresh()->hintIndices());
        $this->assertSame(6, $sync->json('data.round.word_len'));

        // Simulate p2 leaving/timing out (drawer_id becomes NULL via nullOnDelete)
        $p2->delete();
        $round->refresh();
        $this->assertNull($round->drawer_id);

        // Next sync moves to Ended, then expired Ended advances to p3 (NOT back to p1!)
        $this->withHeaders(['X-Player-Token' => $p1->session_token])
            ->postJson('/api/game/sync')
            ->assertOk()
            ->assertJsonPath('data.round.status', RoundStatus::Ended->value);

        $round->fresh()->update(['end_time' => now()->subSecond()]);
        $turn3 = $this->withHeaders(['X-Player-Token' => $p3->session_token])
            ->postJson('/api/game/sync')
            ->assertOk()
            ->assertJsonPath('data.round.status', RoundStatus::Choosing->value);
        $this->assertSame($p3->id, $turn3->json('data.round.drawer_id'));
        $this->assertSame(1, $turn3->json('data.round.round_number'));

        // Progress final turn to GameOver
        $round3 = Round::query()->where('room_id', $room->id)->latest('id')->firstOrFail();
        $round3->update(['end_time' => now()->subSecond()]);
        $this->withHeaders(['X-Player-Token' => $p3->session_token])->postJson('/api/game/sync')->assertOk();

        $round3->fresh()->update(['end_time' => now()->subSecond()]);
        $this->withHeaders(['X-Player-Token' => $p3->session_token])->postJson('/api/game/sync')->assertOk();

        $round3->fresh()->update(['end_time' => now()->subSecond()]);
        $this->withHeaders(['X-Player-Token' => $p3->session_token])
            ->postJson('/api/game/sync')
            ->assertOk()
            ->assertJsonPath('data.round.status', RoundStatus::Ended->value);

        $round3->fresh()->update(['end_time' => now()->subSecond()]);
        $this->withHeaders(['X-Player-Token' => $p3->session_token])
            ->postJson('/api/game/sync')
            ->assertOk()
            ->assertJsonPath('data.room.status', RoomStatus::Finished->value)
            ->assertJsonPath('data.round.status', RoundStatus::GameOver->value);

        // Additional syncs stay on GameOver (no silent auto-restart)
        $this->withHeaders(['X-Player-Token' => $p1->session_token])
            ->postJson('/api/game/sync')
            ->assertOk()
            ->assertJsonPath('data.room.status', RoomStatus::Finished->value)
            ->assertJsonPath('data.round.status', RoundStatus::GameOver->value);
    }

    public function test_cleanup_command_deletes_stale_players_and_old_rooms(): void
    {
        $oldRoom = Room::factory()->create(['created_at' => now()->subHours(25)]);
        $freshRoom = Room::factory()->create(['created_at' => now()]);
        Player::factory()->for($freshRoom)->create(['last_active' => now()->subMinutes(45)]);

        $this->artisan('drawguess:cleanup')->assertSuccessful();

        $this->assertDatabaseMissing('rooms', ['id' => $oldRoom->id]);
        $this->assertDatabaseHas('rooms', ['id' => $freshRoom->id]);
        $this->assertDatabaseCount('players', 0);
    }

    public function test_room_word_difficulty_filters_drawn_word_options(): void
    {
        $this->seed(WordSeeder::class);

        // Invalid difficulty rejected
        $this->postJson('/api/rooms', [
            'username' => 'Alice',
            'word_difficulty' => 'extreme',
        ])->assertStatus(422);

        // Hard-only room creation
        $createRes = $this->postJson('/api/rooms', [
            'username' => 'Alice',
            'max_rounds' => 3,
            'round_duration' => 60,
            'max_players' => 4,
            'word_difficulty' => 'hard',
        ])->assertOk();

        $code = $createRes->json('data.room_code');
        $hostToken = $createRes->json('data.token');

        $this->postJson('/api/rooms/join', [
            'username' => 'Bob',
            'room_code' => $code,
        ])->assertOk();

        $startRes = $this->withHeaders(['X-Player-Token' => $hostToken])
            ->postJson('/api/game/start')
            ->assertOk()
            ->assertJsonPath('data.room.word_difficulty', 'hard');

        $room = Room::query()->where('room_code', $code)->firstOrFail();
        $round = Round::query()->where('room_id', $room->id)->latest('id')->firstOrFail();
        $optionIds = $round->wordOptionIds();
        $this->assertNotEmpty($optionIds);

        $difficulties = Word::query()->whereIn('id', $optionIds)->pluck('difficulty')->map->value->unique()->all();
        $this->assertSame(['hard'], $difficulties);
    }

    public function test_room_words_do_not_repeat_across_turns_or_rematch_and_mixed_is_balanced(): void
    {
        $this->seed(WordSeeder::class);

        $room = Room::factory()->create([
            'max_rounds' => 5,
            'round_duration' => 60,
            'word_difficulty' => 'mixed',
        ]);
        $p1 = Player::factory()->for($room)->host()->create(['turn_order' => 0, 'session_token' => 'tok_nr_1']);
        $p2 = Player::factory()->for($room)->create(['turn_order' => 1, 'session_token' => 'tok_nr_2']);
        $room->update(['host_id' => $p1->id]);

        $playedWordIds = [];
        $offeredBatches = [];

        $this->withHeaders(['X-Player-Token' => $p1->session_token])
            ->postJson('/api/game/start')
            ->assertOk();

        // Play all 10 turns (5 rounds x 2 players)
        for ($turn = 0; $turn < 10; $turn++) {
            $round = Round::query()->where('room_id', $room->id)->latest('id')->firstOrFail();
            $this->assertSame(RoundStatus::Choosing, $round->status);

            $drawerToken = $round->drawer_id === $p1->id ? $p1->session_token : $p2->session_token;
            $optionIds = $round->wordOptionIds();
            $this->assertCount(3, $optionIds);

            // Mixed mode delivers balanced Easy -> Medium -> Hard choices in order
            $syncRes = $this->withHeaders(['X-Player-Token' => $drawerToken])
                ->postJson('/api/game/sync')
                ->assertOk();
            $optionDifficulties = collect($syncRes->json('data.round.options'))->pluck('difficulty')->all();
            $this->assertSame(['easy', 'medium', 'hard'], $optionDifficulties);

            // Choices shouldn't overlap already played words or previous turn's skipped choices
            $this->assertEmpty(array_intersect($playedWordIds, $optionIds));
            if (! empty($offeredBatches)) {
                $this->assertEmpty(array_intersect($offeredBatches, $optionIds));
            }
            $offeredBatches = array_merge($offeredBatches, $optionIds);

            // Pick a word, fast-forward round to ended -> next turn
            $chosenId = $optionIds[$turn % 3];
            $this->withHeaders(['X-Player-Token' => $drawerToken])
                ->postJson('/api/game/select-word', ['word_id' => $chosenId])
                ->assertOk();

            $playedWordIds[] = $chosenId;

            $round->refresh()->update(['end_time' => now()->subSecond()]);
            $this->withHeaders(['X-Player-Token' => $drawerToken])->postJson('/api/game/sync')->assertOk(); // -> drawing
            $round->refresh()->update(['end_time' => now()->subSecond()]);
            $this->withHeaders(['X-Player-Token' => $drawerToken])->postJson('/api/game/sync')->assertOk(); // -> ended
            $round->refresh()->update(['end_time' => now()->subSecond()]);
            $this->withHeaders(['X-Player-Token' => $drawerToken])->postJson('/api/game/sync')->assertOk(); // -> next turn / game over
        }

        $this->assertCount(10, array_unique($playedWordIds));
        $this->assertSame(RoomStatus::Finished, $room->fresh()->status);

        // Start a rematch in the SAME room -> Match 2 still must not repeat Match 1's played words
        $this->withHeaders(['X-Player-Token' => $p1->session_token])
            ->postJson('/api/game/start')
            ->assertOk()
            ->assertJsonPath('data.room.status', RoomStatus::Playing->value);

        $rematchRound = Round::query()->where('room_id', $room->id)->latest('id')->firstOrFail();
        $rematchOptions = $rematchRound->wordOptionIds();
        $this->assertCount(3, $rematchOptions);
        $this->assertEmpty(array_intersect($playedWordIds, $rematchOptions));
    }

    public function test_deck_exhaustion_gracefully_cycles_least_recently_used_words(): void
    {
        $w1 = Word::factory()->create(['word' => 'SoloOne', 'difficulty' => WordDifficulty::Easy]);
        $w2 = Word::factory()->create(['word' => 'SoloTwo', 'difficulty' => WordDifficulty::Easy]);
        $w3 = Word::factory()->create(['word' => 'SoloThree', 'difficulty' => WordDifficulty::Easy]);

        $room = Room::factory()->create([
            'max_rounds' => 2,
            'round_duration' => 60,
            'word_difficulty' => 'easy',
            'used_word_ids' => [$w1->id, $w2->id, $w3->id],
        ]);
        $p1 = Player::factory()->for($room)->host()->create(['turn_order' => 0, 'session_token' => 'tok_ex_1']);
        Player::factory()->for($room)->create(['turn_order' => 1, 'session_token' => 'tok_ex_2']);
        $room->update(['host_id' => $p1->id]);

        $this->withHeaders(['X-Player-Token' => $p1->session_token])
            ->postJson('/api/game/start')
            ->assertOk();

        $round = Round::query()->where('room_id', $room->id)->latest('id')->firstOrFail();
        $this->assertEqualsCanonicalizing([$w1->id, $w2->id, $w3->id], $round->wordOptionIds());
    }

    public function test_rooms_can_be_configured_up_to_40_max_players(): void
    {
        Setting::setValue('max_players_limit', '40');

        $this->postJson('/api/rooms', [
            'username' => 'Host40',
            'max_players' => 41,
        ])->assertStatus(422);

        $res = $this->postJson('/api/rooms', [
            'username' => 'Host40',
            'max_players' => 40,
        ])->assertOk();

        $room = Room::query()->where('room_code', $res->json('data.room_code'))->firstOrFail();
        $this->assertSame(40, $room->max_players);
    }

    public function test_public_rooms_browser_and_quick_play_matchmaking(): void
    {
        // Private room should stay unlisted from public browser
        $this->postJson('/api/rooms', [
            'username' => 'PrivHost',
            'is_public' => false,
            'room_name' => 'Secret Club',
        ])->assertOk();

        // Public room appears cleanly in /api/rooms/public
        $pubRes = $this->postJson('/api/rooms', [
            'username' => 'PubHost',
            'is_public' => true,
            'room_name' => 'Friday Sketch Party',
            'max_players' => 2,
            'word_category' => 'animals',
        ])->assertOk();
        $pubCode = $pubRes->json('data.room_code');

        $this->getJson('/api/rooms/public')
            ->assertOk()
            ->assertJsonCount(1, 'data.rooms')
            ->assertJsonPath('data.rooms.0.room_code', $pubCode)
            ->assertJsonPath('data.rooms.0.room_name', 'Friday Sketch Party')
            ->assertJsonPath('data.rooms.0.word_category', 'animals');

        // Quick-Play joins the open public room cleanly
        $quick1 = $this->postJson('/api/rooms/quick-play', [
            'username' => 'SoloPlayer1',
            'avatar' => '🦊',
        ])->assertOk();
        $this->assertSame($pubCode, $quick1->json('data.room_code'));
        $this->assertTrue($quick1->json('data.matched_existing'));

        // Public room is now full (2/2) -> Quick-Play creates a fresh public lobby
        $this->getJson('/api/rooms/public')
            ->assertOk()
            ->assertJsonCount(0, 'data.rooms');

        $quick2 = $this->postJson('/api/rooms/quick-play', [
            'username' => 'SoloPlayer2',
        ])->assertOk();
        $this->assertNotSame($pubCode, $quick2->json('data.room_code'));
        $this->assertFalse($quick2->json('data.matched_existing'));

        // Disabling public rooms blocks public listings, quick-play, and public creation while keeping private rooms working
        Setting::setValue('allow_public_rooms', '0');

        $this->getJson('/api/rooms/public')
            ->assertOk()
            ->assertJsonPath('data.enabled', false)
            ->assertJsonCount(0, 'data.rooms');

        $this->postJson('/api/rooms/quick-play', [
            'username' => 'SoloBlocked',
        ])->assertStatus(403);

        $this->postJson('/api/rooms', [
            'username' => 'PubBlocked',
            'is_public' => true,
        ])->assertStatus(403);

        $privRes = $this->postJson('/api/rooms', [
            'username' => 'PrivAllowed',
            'is_public' => false,
        ])->assertOk();

        $this->assertDatabaseHas('rooms', [
            'room_code' => $privRes->json('data.room_code'),
            'is_public' => false,
        ]);
    }

    public function test_custom_word_packs_categories_and_non_repeating_selection(): void
    {
        $this->seed(WordSeeder::class);

        $create = $this->postJson('/api/rooms', [
            'username' => 'PartyHost',
            'max_rounds' => 2,
            'word_category' => 'animals',
            'custom_words' => "Space Llama, Taco Truck\nSpace Llama",
        ])->assertOk();

        $code = $create->json('data.room_code');
        $hostTok = $create->json('data.token');

        $join = $this->postJson('/api/rooms/join', [
            'username' => 'PartyGuest',
            'room_code' => $code,
        ])->assertOk();
        $guestTok = $join->json('data.token');

        $start = $this->withHeaders(['X-Player-Token' => $hostTok])
            ->postJson('/api/game/start')
            ->assertOk();

        $drawerId = (int) $start->json('data.round.drawer_id');
        $drawerTok = $drawerId === (int) $create->json('data.id') ? $hostTok : $guestTok;
        $guesserTok = $drawerTok === $hostTok ? $guestTok : $hostTok;

        $drawerSync = $this->withHeaders(['X-Player-Token' => $drawerTok])
            ->postJson('/api/game/sync')
            ->assertOk();

        $options = $drawerSync->json('data.round.options');
        $this->assertCount(3, $options);
        $customOpt = collect($options)->first(fn (array $o): bool => str_starts_with((string) $o['id'], 'custom:'));
        $this->assertNotNull($customOpt);
        $pickedCustomWord = $customOpt['word'];

        $this->withHeaders(['X-Player-Token' => $drawerTok])
            ->postJson('/api/game/select-word', ['word_id' => $customOpt['id']])
            ->assertOk()
            ->assertJsonPath('data.round.status', RoundStatus::Countdown->value);

        $round = Round::query()->latest('id')->firstOrFail();
        $round->update(['end_time' => now()->subSecond()]);

        $this->withHeaders(['X-Player-Token' => $drawerTok])
            ->postJson('/api/game/sync')
            ->assertOk()
            ->assertJsonPath('data.round.status', RoundStatus::Drawing->value)
            ->assertJsonPath('data.round.word', $pickedCustomWord);

        // Guesser solves the custom prompt case-insensitively
        $this->withHeaders(['X-Player-Token' => $guesserTok])
            ->postJson('/api/chat/messages', ['message' => strtolower($pickedCustomWord)])
            ->assertOk();

        $this->assertDatabaseHas('messages', [
            'round_id' => $round->id,
            'type' => MessageType::Guess->value,
        ]);

        // Advance Drawing -> Ended -> Turn 2 Choosing: played custom prompt must not repeat
        $round->refresh()->update(['end_time' => now()->subSecond()]);
        $this->withHeaders(['X-Player-Token' => $hostTok])->postJson('/api/game/sync')->assertOk(); // -> ended
        $round->refresh()->update(['end_time' => now()->subSecond()]);
        $this->withHeaders(['X-Player-Token' => $hostTok])->postJson('/api/game/sync')->assertOk(); // -> turn 2 choosing

        $room = Room::query()->where('room_code', $code)->firstOrFail();
        $this->assertContains($pickedCustomWord, $room->usedCustomWordList());

        $turn2 = Round::query()->where('room_id', $room->id)->latest('id')->firstOrFail();
        $this->assertNotSame($round->id, $turn2->id);
        $this->assertNotContains($pickedCustomWord, $turn2->customWordOptionsList());
    }

    public function test_host_skip_turn_and_kick_player_controls(): void
    {
        $this->seed(WordSeeder::class);

        $room = Room::factory()->create(['max_rounds' => 2]);
        $host = Player::factory()->for($room)->host()->create(['username' => 'HostOne', 'turn_order' => 0, 'session_token' => 'tok_h1']);
        $p2 = Player::factory()->for($room)->create(['username' => 'ArtistTwo', 'turn_order' => 1, 'session_token' => 'tok_p2']);
        $p3 = Player::factory()->for($room)->create(['username' => 'GuestThree', 'turn_order' => 2, 'session_token' => 'tok_p3']);
        $room->update(['host_id' => $host->id]);

        $this->withHeaders(['X-Player-Token' => $host->session_token])
            ->postJson('/api/game/start')
            ->assertOk();

        // Non-host cannot skip or kick
        $this->withHeaders(['X-Player-Token' => $p2->session_token])
            ->postJson('/api/game/skip-turn')
            ->assertStatus(403);
        $this->withHeaders(['X-Player-Token' => $p2->session_token])
            ->postJson('/api/game/kick', ['player_id' => $p3->id])
            ->assertStatus(403);

        $round1 = Round::query()->where('room_id', $room->id)->latest('id')->firstOrFail();

        // Host skips current turn -> new round starts
        $this->withHeaders(['X-Player-Token' => $host->session_token])
            ->postJson('/api/game/skip-turn')
            ->assertOk();

        $round2 = Round::query()->where('room_id', $room->id)->latest('id')->firstOrFail();
        $this->assertNotSame($round1->id, $round2->id);

        // Host kicks current drawer -> player deleted & turn advances safely
        $kickedId = (int) $round2->drawer_id;
        if ($kickedId === $host->id) {
            $kickedId = $p2->id;
        }
        $this->withHeaders(['X-Player-Token' => $host->session_token])
            ->postJson('/api/game/kick', ['player_id' => $kickedId])
            ->assertOk();

        $this->assertDatabaseMissing('players', ['id' => $kickedId]);
    }

    public function test_shape_strokes_and_match_art_gallery_on_results_screen(): void
    {
        $this->seed(WordSeeder::class);

        $room = Room::factory()->create(['max_rounds' => 1, 'round_duration' => 60]);
        $host = Player::factory()->for($room)->host()->create(['username' => 'SketchHost', 'turn_order' => 0, 'session_token' => 'tok_gh']);
        $guest = Player::factory()->for($room)->create(['username' => 'SketchGuest', 'turn_order' => 1, 'session_token' => 'tok_gg']);
        $room->update(['host_id' => $host->id]);

        $this->withHeaders(['X-Player-Token' => $host->session_token])->postJson('/api/game/start')->assertOk();

        // Walk 2 turns (1 round x 2 players) while Turn 1 draws LINE, RECT, CIRC shapes
        $turn1 = Round::query()->where('room_id', $room->id)->latest('id')->firstOrFail();
        $drawer1Tok = (int) $turn1->drawer_id === $host->id ? $host->session_token : $guest->session_token;

        $this->withHeaders(['X-Player-Token' => $drawer1Tok])
            ->postJson('/api/game/select-word', ['word_id' => $turn1->wordOptionIds()[0]])
            ->assertOk();
        $turn1->refresh()->update(['end_time' => now()->subSecond()]);
        $this->withHeaders(['X-Player-Token' => $drawer1Tok])->postJson('/api/game/sync')->assertOk();

        // Shape validation rejects single point
        $this->withHeaders(['X-Player-Token' => $drawer1Tok])
            ->postJson('/api/draw/strokes', [
                'color' => 'LINE:#000000',
                'size' => 4,
                'points' => [['x' => 0.1, 'y' => 0.1]],
                'is_start' => 'true',
            ])
            ->assertStatus(422);

        foreach (['LINE:#ff0055', 'RECT:#00cc88', 'CIRC:#3b82f6'] as $shapeColor) {
            $this->withHeaders(['X-Player-Token' => $drawer1Tok])
                ->postJson('/api/draw/strokes', [
                    'color' => $shapeColor,
                    'size' => 6,
                    'points' => [['x' => 0.2, 'y' => 0.2], ['x' => 0.8, 'y' => 0.8]],
                    'is_start' => 'true',
                ])
                ->assertOk();
        }

        // End Turn 1 -> advance Turn 2 -> GameOver
        $turn1->refresh()->update(['end_time' => now()->subSecond()]);
        $this->withHeaders(['X-Player-Token' => $drawer1Tok])->postJson('/api/game/sync')->assertOk(); // ended
        $turn1->refresh()->update(['end_time' => now()->subSecond()]);
        $this->withHeaders(['X-Player-Token' => $drawer1Tok])->postJson('/api/game/sync')->assertOk(); // turn 2 choosing

        $turn2 = Round::query()->where('room_id', $room->id)->latest('id')->firstOrFail();
        $drawer2Tok = (int) $turn2->drawer_id === $host->id ? $host->session_token : $guest->session_token;
        $turn2->update(['end_time' => now()->subSecond()]);
        $this->withHeaders(['X-Player-Token' => $drawer2Tok])->postJson('/api/game/sync')->assertOk(); // countdown
        $turn2->refresh()->update(['end_time' => now()->subSecond()]);
        $this->withHeaders(['X-Player-Token' => $drawer2Tok])->postJson('/api/game/sync')->assertOk(); // drawing
        $turn2->refresh()->update(['end_time' => now()->subSecond()]);
        $this->withHeaders(['X-Player-Token' => $drawer2Tok])->postJson('/api/game/sync')->assertOk(); // ended
        $turn2->refresh()->update(['end_time' => now()->subSecond()]);

        $finalSync = $this->withHeaders(['X-Player-Token' => $host->session_token])
            ->postJson('/api/game/sync')
            ->assertOk()
            ->assertJsonPath('data.room.status', RoomStatus::Finished->value)
            ->assertJsonCount(1, 'data.gallery')
            ->assertJsonPath('data.gallery.0.round_id', $turn1->id)
            ->assertJsonCount(3, 'data.gallery.0.strokes');

        $this->assertSame('LINE:#ff0055', $finalSync->json('data.gallery.0.strokes.0.color'));
    }

    public function test_configurable_countdown_duration_and_hint_percentages(): void
    {
        $word = Word::factory()->create(['word' => 'Telescope', 'difficulty' => WordDifficulty::Medium]);
        Setting::setValue('countdown_duration', '0');
        Setting::setValue('first_hint_percent', '25');
        Setting::setValue('second_hint_percent', '50');

        $room = Room::factory()->playing()->create(['round_duration' => 100]);
        $drawer = Player::factory()->for($room)->host()->create(['turn_order' => 0, 'session_token' => 'tok_td_1']);
        $guesser = Player::factory()->for($room)->create(['turn_order' => 1, 'session_token' => 'tok_td_2']);
        $room->update(['host_id' => $drawer->id]);

        $round = Round::factory()->for($room)->create([
            'drawer_id' => $drawer->id,
            'word_id' => null,
            'word_options' => (string) $word->id,
            'status' => RoundStatus::Choosing,
            'start_time' => now(),
            'end_time' => now()->addSeconds(15),
        ]);

        // countdown_duration = 0 skips Countdown straight into Drawing
        $this->withHeaders(['X-Player-Token' => $drawer->session_token])
            ->postJson('/api/game/select-word', ['word_id' => $word->id])
            ->assertOk()
            ->assertJsonPath('data.round.status', RoundStatus::Drawing->value)
            ->assertJsonPath('data.timings.countdown_duration', 0);

        // At 30s elapsed (>= 25% of 100s), 1 hint index should be unlocked
        $round->refresh()->update(['start_time' => now()->subSeconds(30)]);
        $this->withHeaders(['X-Player-Token' => $guesser->session_token])->postJson('/api/game/sync')->assertOk();
        $this->assertCount(1, $round->fresh()->hintIndices());

        // At 55s elapsed (>= 50% of 100s), 2 hint indices should be unlocked
        $round->refresh()->update(['start_time' => now()->subSeconds(55)]);
        $this->withHeaders(['X-Player-Token' => $guesser->session_token])->postJson('/api/game/sync')->assertOk();
        $this->assertCount(2, $round->fresh()->hintIndices());
    }

    public function test_stroke_idempotent_op_id_max_brush_80_and_round_scoped_fetch(): void
    {
        $this->seed(WordSeeder::class);

        $room = Room::factory()->playing()->create();
        $drawer = Player::factory()->for($room)->host()->create(['turn_order' => 0, 'session_token' => 'tok_ds_1']);
        $guesser = Player::factory()->for($room)->create(['turn_order' => 1, 'session_token' => 'tok_ds_2']);
        $room->update(['host_id' => $drawer->id]);

        $round = Round::factory()->for($room)->create([
            'drawer_id' => $drawer->id,
            'status' => RoundStatus::Drawing,
            'start_time' => now(),
            'end_time' => now()->addSeconds(60),
        ]);

        // Brush sizes configured up to 80px pass validation reliably
        $first = $this->withHeaders(['X-Player-Token' => $drawer->session_token])
            ->postJson('/api/draw/strokes', [
                'color' => '#111111',
                'size' => 75,
                'points' => [['x' => 0.1, 'y' => 0.1], ['x' => 0.5, 'y' => 0.5]],
                'seq' => 1,
                'is_start' => 'true',
                'op_id' => 'r_op_1',
            ])
            ->assertOk();

        $strokeId = $first->json('data.id');

        // Retrying same op_id returns original stroke ID without duplicate rows
        $retry = $this->withHeaders(['X-Player-Token' => $drawer->session_token])
            ->postJson('/api/draw/strokes', [
                'color' => '#111111',
                'size' => 75,
                'points' => [['x' => 0.1, 'y' => 0.1], ['x' => 0.5, 'y' => 0.5]],
                'seq' => 1,
                'is_start' => 'true',
                'op_id' => 'r_op_1',
            ])
            ->assertOk();

        $this->assertSame($strokeId, $retry->json('data.id'));
        $this->assertSame(1, $round->strokes()->count());

        // Matching round_id returns the stroke with rounded coords and op_id; mismatched round_id returns empty without throwing
        $this->withHeaders(['X-Player-Token' => $guesser->session_token])
            ->getJson("/api/draw/strokes?last_id=0&round_id={$round->id}")
            ->assertOk()
            ->assertJsonPath('data.round_id', $round->id)
            ->assertJsonPath('data.strokes.0.op_id', 'r_op_1')
            ->assertJsonCount(1, 'data.strokes');

        // P2P canvas signaling relays only within the same room and ignores cross-room targets
        $otherRoom = Room::factory()->playing()->create();
        $outsider = Player::factory()->for($otherRoom)->create(['session_token' => 'tok_ds_outsider']);

        $this->withHeaders(['X-Player-Token' => $drawer->session_token])
            ->postJson('/api/draw/rtc', [
                'outbound' => [
                    ['target_id' => $guesser->id, 'type' => 'offer', 'payload' => '{"type":"offer","sdp":"draw"}'],
                    ['target_id' => $outsider->id, 'type' => 'offer', 'payload' => '{"type":"offer","sdp":"evil"}'],
                ],
            ])
            ->assertOk();

        $this->withHeaders(['X-Player-Token' => $guesser->session_token])
            ->postJson('/api/draw/rtc', ['outbound' => []])
            ->assertOk()
            ->assertJsonCount(1, 'data.signals')
            ->assertJsonPath('data.signals.0.sender_id', $drawer->id)
            ->assertJsonPath('data.signals.0.type', 'offer');

        $this->withHeaders(['X-Player-Token' => $outsider->session_token])
            ->postJson('/api/draw/rtc', ['outbound' => []])
            ->assertOk()
            ->assertJsonCount(0, 'data.signals');

        $this->withHeaders(['X-Player-Token' => $guesser->session_token])
            ->getJson('/api/draw/strokes?last_id=0&round_id=999999')
            ->assertOk()
            ->assertJsonPath('data.round_id', $round->id)
            ->assertJsonCount(0, 'data.strokes');
    }

    public function test_skip_turn_admin_disable_and_synchronized_results_return_countdown(): void
    {
        $this->seed(WordSeeder::class);

        $room = Room::factory()->create(['max_rounds' => 1, 'round_duration' => 60]);
        $host = Player::factory()->for($room)->host()->create(['turn_order' => 0, 'session_token' => 'tok_sr_1']);
        $guest = Player::factory()->for($room)->create(['turn_order' => 1, 'session_token' => 'tok_sr_2']);
        $room->update(['host_id' => $host->id]);

        $this->withHeaders(['X-Player-Token' => $host->session_token])->postJson('/api/game/start')->assertOk();

        // Admin disables Skip Turn -> reflected live in /api/game/sync & blocks /api/game/skip-turn
        Setting::setValue('skip_turn_enabled', '0');

        $hostSync = $this->withHeaders(['X-Player-Token' => $host->session_token])
            ->postJson('/api/game/sync')
            ->assertOk()
            ->assertJsonPath('data.features.skip_turn_enabled', false);
        $this->assertArrayHasKey('server_time_ms', $hostSync->json('data'));

        $this->withHeaders(['X-Player-Token' => $host->session_token])
            ->postJson('/api/game/skip-turn')
            ->assertStatus(403);

        // Re-enable skip turn and advance to GameOver with configured 25s return countdown
        Setting::setValue('skip_turn_enabled', '1');
        Setting::setValue('results_countdown_seconds', '25');

        $this->withHeaders(['X-Player-Token' => $host->session_token])->postJson('/api/game/skip-turn')->assertOk(); // turn 2 choosing
        $this->withHeaders(['X-Player-Token' => $host->session_token])->postJson('/api/game/skip-turn')->assertOk(); // GameOver

        $gameOverRound = Round::query()->where('room_id', $room->id)->latest('id')->firstOrFail();
        $this->assertSame(RoundStatus::GameOver, $gameOverRound->status);
        $this->assertNotNull($gameOverRound->end_time);

        $p1Sync = $this->withHeaders(['X-Player-Token' => $host->session_token])
            ->postJson('/api/game/sync')
            ->assertOk()
            ->assertJsonPath('data.round.status', RoundStatus::GameOver->value)
            ->assertJsonPath('data.round.auto_return', false)
            ->assertJsonPath('data.timings.results_countdown_seconds', 25);

        $p2Sync = $this->withHeaders(['X-Player-Token' => $guest->session_token])
            ->postJson('/api/game/sync')
            ->assertOk()
            ->assertJsonPath('data.round.status', RoundStatus::GameOver->value)
            ->assertJsonPath('data.round.auto_return', false);

        // Both clients share exact same authoritative server deadline
        $this->assertSame(
            $p1Sync->json('data.round.end_timestamp_ms'),
            $p2Sync->json('data.round.end_timestamp_ms'),
        );

        // Live duration update applies synchronously to active GameOver round
        Round::syncActiveGameOverDeadlines(10);
        $updatedSync = $this->withHeaders(['X-Player-Token' => $guest->session_token])->postJson('/api/game/sync')->assertOk();
        $this->assertLessThanOrEqual(11, $updatedSync->json('data.round.time_left'));

        // Once countdown reaches 0, auto_return turns true for all connected players
        $gameOverRound->refresh()->update(['end_time' => now()->subSecond()]);
        $this->withHeaders(['X-Player-Token' => $host->session_token])
            ->postJson('/api/game/sync')
            ->assertOk()
            ->assertJsonPath('data.round.auto_return', true);
        $this->withHeaders(['X-Player-Token' => $guest->session_token])
            ->postJson('/api/game/sync')
            ->assertOk()
            ->assertJsonPath('data.round.auto_return', true);
    }

    public function test_realtime_chat_ack_returns_serialized_messages_with_client_id_without_leaking_word(): void
    {
        $word = Word::factory()->create(['word' => 'Banana', 'difficulty' => WordDifficulty::Easy]);
        $room = Room::factory()->playing()->create(['round_duration' => 60]);
        $drawer = Player::factory()->for($room)->host()->create(['session_token' => 'rt_d', 'avatar' => '🎨']);
        $guesser = Player::factory()->for($room)->create(['session_token' => 'rt_g', 'avatar' => '🦊']);

        Round::factory()->create([
            'room_id' => $room->id,
            'drawer_id' => $drawer->id,
            'word_id' => $word->id,
            'status' => RoundStatus::Drawing,
            'start_time' => now(),
            'end_time' => now()->addSeconds(50),
        ]);

        // 1. Standard chat echoes client_id, avatar, and timestamp_ms immediately
        $chatRes = $this->withHeaders(['X-Player-Token' => $guesser->session_token])
            ->postJson('/api/chat/messages', [
                'message' => 'hmm yellow?',
                'client_id' => 'op_chat_1',
            ])
            ->assertOk()
            ->assertJsonPath('data.messages.0.client_id', 'op_chat_1')
            ->assertJsonPath('data.messages.0.message', 'hmm yellow?')
            ->assertJsonPath('data.messages.0.type', MessageType::Chat->value)
            ->assertJsonPath('data.messages.0.avatar', '🦊');
        $this->assertIsInt($chatRes->json('data.messages.0.timestamp_ms'));

        // 2. Close guess returns both the system hint and the guesser chat event with client_id
        $this->withHeaders(['X-Player-Token' => $guesser->session_token])
            ->postJson('/api/chat/messages', [
                'message' => 'Banan',
                'client_id' => 'op_chat_2',
            ])
            ->assertOk()
            ->assertJsonCount(2, 'data.messages')
            ->assertJsonPath('data.messages.0.message', 'is so close!')
            ->assertJsonPath('data.messages.0.type', MessageType::System->value)
            ->assertJsonPath('data.messages.1.message', 'Banan')
            ->assertJsonPath('data.messages.1.client_id', 'op_chat_2');

        // 3. Correct guess returns masked celebration row without leaking secret word
        $guessRes = $this->withHeaders(['X-Player-Token' => $guesser->session_token])
            ->postJson('/api/chat/messages', [
                'message' => 'Banana',
                'client_id' => 'op_chat_3',
            ])
            ->assertOk()
            ->assertJsonCount(1, 'data.messages')
            ->assertJsonPath('data.messages.0.type', MessageType::Guess->value)
            ->assertJsonPath('data.messages.0.message', 'guessed the word correctly!')
            ->assertJsonPath('data.messages.0.client_id', 'op_chat_3');
        $this->assertStringNotContainsString('Banana', $guessRes->getContent());

        // 4. Repeat exact word after already guessing returns empty array (never leaks word)
        $this->withHeaders(['X-Player-Token' => $guesser->session_token])
            ->postJson('/api/chat/messages', [
                'message' => 'banana',
                'client_id' => 'op_chat_4',
            ])
            ->assertOk()
            ->assertJsonCount(0, 'data.messages');

        // 5. Reaction endpoint returns serialized reaction payload for instant P2P broadcast
        $this->withHeaders(['X-Player-Token' => $guesser->session_token])
            ->postJson('/api/chat/reactions', ['emoji' => '🔥'])
            ->assertOk()
            ->assertJsonPath('data.reaction.type', MessageType::Reaction->value)
            ->assertJsonPath('data.reaction.message', '🔥')
            ->assertJsonPath('data.reaction.avatar', '🦊');
    }

    public function test_choosing_phase_shares_synchronized_deadline_with_all_players_without_leaking_options(): void
    {
        Word::factory()->count(4)->create(['difficulty' => WordDifficulty::Easy]);
        Setting::setValue('choosing_duration', '12');

        $room = Room::factory()->create(['status' => RoomStatus::Lobby, 'max_rounds' => 2]);
        $host = Player::factory()->for($room)->host()->create(['turn_order' => 0, 'session_token' => 'cho_h']);
        $guesser = Player::factory()->for($room)->create(['turn_order' => 1, 'session_token' => 'cho_g']);
        $room->update(['host_id' => $host->id]);

        $this->withHeaders(['X-Player-Token' => $host->session_token])
            ->postJson('/api/game/start')
            ->assertOk();

        $round = Round::query()->where('room_id', $room->id)->latest('id')->firstOrFail();
        $drawer = $round->drawer_id === $host->id ? $host : $guesser;
        $viewer = $drawer->id === $host->id ? $guesser : $host;

        $drawerSync = $this->withHeaders(['X-Player-Token' => $drawer->session_token])
            ->postJson('/api/game/sync')
            ->assertOk()
            ->assertJsonPath('data.round.status', RoundStatus::Choosing->value)
            ->assertJsonPath('data.timings.choosing_duration', 12);

        $guesserSync = $this->withHeaders(['X-Player-Token' => $viewer->session_token])
            ->postJson('/api/game/sync')
            ->assertOk()
            ->assertJsonPath('data.round.status', RoundStatus::Choosing->value)
            ->assertJsonPath('data.timings.choosing_duration', 12);

        $this->assertNotEmpty($drawerSync->json('data.round.options'));
        $this->assertNull($guesserSync->json('data.round.options'));

        $this->assertSame(
            $drawerSync->json('data.round.end_timestamp_ms'),
            $guesserSync->json('data.round.end_timestamp_ms'),
        );
        $this->assertIsInt($guesserSync->json('data.server_time_ms'));
        $this->assertGreaterThan(0, (int) $guesserSync->json('data.round.time_left'));
    }
}
