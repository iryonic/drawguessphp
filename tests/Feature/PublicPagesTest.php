<?php

namespace Tests\Feature;

use App\Models\Avatar;
use App\Models\Player;
use App\Models\Room;
use App\Models\Setting;
use Database\Seeders\AvatarSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_render_without_errors(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Draw.')
            ->assertSee('/feedback')
            ->assertSee('dialog.js')
            ->assertSee('crs-difficulty')
            ->assertSee('lobby-selected-avatar-preview')
            ->assertSee('invite-banner');
        $this->get('/home')->assertOk()->assertSee('Create Room');
        $this->get('/lobby')->assertOk()->assertSee('NICKNAME');
        $this->get('/how-to-play')
            ->assertOk()
            ->assertSee('5–40 pts')
            ->assertSee('+15 pts each')
            ->assertSee('.fun-card:not(.bg-ink)', false)
            ->assertSee('.fun-card.bg-ink', false);
        $this->get('/feedback')->assertOk()->assertSee('FEEDBACK')->assertSee('Back to Lobby')->assertSee('dialog.js');
        $this->get('/room/abc12')
            ->assertOk()
            ->assertSee('ABC12')
            ->assertSee('dialog.js')
            ->assertSee('brush-size-value')
            ->assertSee('chat-unread-badge')
            ->assertSee('player-count-desktop')
            ->assertSee('useEraser()')
            ->assertSee('results-winner-headline')
            ->assertSee('results-rest-list')
            ->assertSee('results-play-again-btn');
    }

    public function test_avatars_endpoint_returns_database_avatars_or_fallback(): void
    {
        $this->getJson('/api/avatars')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(16, 'data');

        Avatar::query()->create(['emoji' => '🦊']);

        $this->getJson('/api/avatars')
            ->assertOk()
            ->assertJson([
                'success' => true,
                'data' => ['🦊'],
            ]);

        $this->seed(AvatarSeeder::class);

        $this->getJson('/api/avatars')
            ->assertOk()
            ->assertJsonCount(count(AvatarSeeder::DEFAULT_AVATARS), 'data');
    }

    public function test_settings_endpoint_merges_defaults_with_stored_values(): void
    {
        Setting::setValue('music_volume', '0.75');

        $this->getJson('/api/settings')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.settings.music_volume', '0.75')
            ->assertJsonPath('data.settings.lobby_music_enabled', '1');
    }

    public function test_feedback_submission_validates_and_links_player_when_token_provided(): void
    {
        $this->postJson('/api/feedback', ['username' => 'Tester', 'message' => ''])
            ->assertStatus(422)
            ->assertJsonPath('success', false);

        $room = Room::factory()->create();
        $player = Player::factory()->for($room)->create(['session_token' => 'tok_feedback']);

        $this->postJson('/api/feedback', [
            'token' => 'tok_feedback',
            'username' => 'Tester',
            'message' => 'Great Laravel conversion!',
            'rating' => 5,
        ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('feedbacks', [
            'player_id' => $player->id,
            'username' => 'Tester',
            'rating' => 5,
        ]);
    }

    public function test_score_endpoint_requires_player_auth_and_matches_room(): void
    {
        $room = Room::factory()->create();
        $otherRoom = Room::factory()->create();
        Player::factory()->for($room)->create(['username' => 'Low', 'score' => 10, 'session_token' => 'tok_low']);
        Player::factory()->for($room)->create(['username' => 'High', 'score' => 95, 'session_token' => 'tok_high']);

        $this->getJson("/api/rooms/{$room->id}/score")->assertStatus(401);

        $this->withHeaders(['X-Player-Token' => 'tok_low'])
            ->getJson("/api/rooms/{$otherRoom->id}/score")
            ->assertStatus(403);

        $this->withHeaders(['X-Player-Token' => 'tok_low'])
            ->getJson("/api/rooms/{$room->id}/score")
            ->assertOk()
            ->assertJsonPath('data.leaderboard.0.username', 'High')
            ->assertJsonPath('data.leaderboard.1.username', 'Low');
    }

    public function test_room_page_renders_custom_palette_reactions_and_accessible_viewport(): void
    {
        $response = $this->get('/room/demo1');

        $response->assertOk()
            ->assertDontSee('user-scalable=no', false)
            ->assertSee('interactive-widget=resizes-content', false)
            ->assertSee('mobile-bottom-nav', false)
            ->assertSee('game-canvas', false)
            ->assertSee('game-canvas-live', false)
            ->assertSee('kb-dismiss-btn', false)
            ->assertSee('window.GAME_CONFIG', false)
            ->assertSee('data-color="#000000"', false)
            ->assertSee('data-emoji="😂"', false)
            ->assertSee('drawguess-dynamic-theme', false)
            ->assertSee('canvas-download-btn', false)
            ->assertSee('host-skip-btn', false)
            ->assertSee('results-gallery-wrap', false)
            ->assertSee('data-tool="line"', false)
            ->assertSee('data-tool="rect"', false)
            ->assertSee('data-tool="circle"', false)
            ->assertSee('palette-scroll-track', false)
            ->assertSee('data-brush-preset', false)
            ->assertSee('chat-sfx-btn-desktop', false)
            ->assertSee('chat-sfx-btn-mobile', false)
            ->assertSee('voice-join-btn', false)
            ->assertSee('voice-mute-btn', false)
            ->assertSee('voice-lobby-hint', false)
            ->assertSee('results-return-countdown', false)
            ->assertSee('pwa-install-prompt', false)
            ->assertSee('chat-live-badge', false)
            ->assertSee('chat-typing-desktop', false)
            ->assertSee('chat-scroll-btn-desktop', false)
            ->assertSee('chat-typing-mobile', false)
            ->assertSee('chat-scroll-btn-mobile', false)
            ->assertSee('room-share-pill', false)
            ->assertSee('copy-code-btn', false)
            ->assertSee('copy-link-btn', false)
            ->assertSee('copy-feedback-banner', false)
            ->assertSee('voice-guess-btn-desktop', false)
            ->assertSee('voice-guess-btn-mobile', false)
            ->assertSee('voiceGuessEnabled', false)
            ->assertSee('voiceGuessAutoSubmit', false)
            ->assertSee('voiceGuessLang', false);

        $swScript = (string) file_get_contents(public_path('sw.js'));
        $this->assertStringContainsString('url.origin !== self.location.origin', $swScript);
        $this->assertStringContainsString('.catch(() => response', $swScript);

        $gameScript = (string) file_get_contents(public_path('js/game.js'));
        $this->assertStringContainsString('if (isMe && GAME_SHOW_CONFETTI && typeof confetti === \'function\')', $gameScript);
        $this->assertStringContainsString('function syncChoosingCountdownUI(', $gameScript);
        $this->assertStringContainsString('syncChoosingCountdownUI(left, false);', $gameScript);
        $this->assertStringContainsString('function toggleVoiceGuess(', $gameScript);
        $this->assertStringContainsString('function normalizeSpokenGuess(', $gameScript);
        $this->assertStringContainsString('function pickBestSpokenAlternative(', $gameScript);
        $this->assertStringContainsString('onclick="kickPlayerAction(Number(this.dataset.kickId), this.dataset.kickName)"', $gameScript);

        $voiceScript = (string) file_get_contents(public_path('js/voice.js'));
        $this->assertStringContainsString('setDictationPrivacyMute(', $voiceScript);

        $this->get('/')
            ->assertOk()
            ->assertSee('Quick Play')
            ->assertSee('Open Public Rooms')
            ->assertSee('crs-is-public', false)
            ->assertSee('crs-category', false)
            ->assertSee('crs-custom-words', false)
            ->assertSee('manifest.webmanifest', false)
            ->assertSee('apple-touch-icon', false)
            ->assertSee('msapplication-TileImage', false)
            ->assertSee('sizes="16x16"', false)
            ->assertSee('sizes="192x192"', false)
            ->assertSee('window.PWA_CONFIG', false)
            ->assertSee('pwa-install-prompt', false)
            ->assertSee('pwa-install-btn', false)
            ->assertSee('pwa-live-icon-img', false)
            ->assertDontSee('pwa-install-modal', false)
            ->assertDontSee('pwa-install-progress-bar', false)
            ->assertSee('lobby-quickplay-btn', false)
            ->assertSee('public-rooms-panel', false)
            ->assertSee('crs-visibility-section', false);

        // Disabling public rooms hides Open Public Rooms, Quick Play, and Room Visibility toggle
        Setting::setValue('allow_public_rooms', '0');

        $this->get('/')
            ->assertOk()
            ->assertSee('lobby-create-btn', false)
            ->assertSee('crs-is-public', false)
            ->assertDontSee('lobby-quickplay-btn', false)
            ->assertDontSee('Quick Play')
            ->assertDontSee('public-rooms-panel', false)
            ->assertDontSee('Open Public Rooms')
            ->assertDontSee('crs-visibility-section', false)
            ->assertDontSee('Room Visibility');
    }

    public function test_missing_custom_audio_assets_fall_back_safely_without_404_urls(): void
    {
        Setting::setValue('sfx_cue_tick_url', 'assets/sfx/tick_missing_999.mp3');
        Setting::setValue('results_music_url', 'assets/music/results_missing_999.mp3');

        $this->getJson('/api/settings')
            ->assertOk()
            ->assertJsonPath('data.settings.sfx_cue_tick_url', '')
            ->assertJsonPath('data.settings.results_music_url', 'assets/music/results_celebration.wav');

        $liveConfig = Setting::liveFeatureConfig();
        $this->assertSame('', $liveConfig['sfx_cue_tick_url']);
        $this->assertSame('assets/music/results_celebration.wav', $liveConfig['results_music_url']);

        $this->get('/room/DEMO1')
            ->assertOk()
            ->assertDontSee('tick_missing_999.mp3', false)
            ->assertDontSee('results_missing_999.mp3', false)
            ->assertSee('results_celebration.wav', false);

        $soundsScript = (string) file_get_contents(public_path('js/sounds.js'));
        $this->assertStringContainsString('this.brokenAudioUrls = new Set()', $soundsScript);
        $this->assertStringContainsString('this.triggerSynth(cue, cfg, volume)', $soundsScript);
    }
}
