<?php

namespace Tests\Feature;

use App\Enums\RoundStatus;
use App\Models\Admin;
use App\Models\Avatar;
use App\Models\CmsPage;
use App\Models\Feedback;
use App\Models\LoginAttempt;
use App\Models\Message;
use App\Models\Player;
use App\Models\Room;
use App\Models\Round;
use App\Models\Setting;
use App\Models\Word;
use Database\Seeders\WordSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(string $username = 'admin', string $password = 'admin123'): Admin
    {
        return Admin::query()->create([
            'username' => $username,
            'password_hash' => Hash::make($password),
            'created_at' => now(),
        ]);
    }

    public function test_admin_routes_require_authentication(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/rooms')->assertRedirect('/admin/login');
        $this->get('/admin/players')->assertRedirect('/admin/login');
        $this->get('/admin/words')->assertRedirect('/admin/login');
        $this->get('/admin/avatars')->assertRedirect('/admin/login');
        $this->get('/admin/music')->assertRedirect('/admin/login');
        $this->get('/admin/pwa')->assertRedirect('/admin/login');
        $this->get('/admin/settings')->assertRedirect('/admin/login');
        $this->get('/admin/timing')->assertRedirect('/admin/login');
        $this->get('/admin/customize')->assertRedirect('/admin/login');
        $this->get('/admin/cms')->assertRedirect('/admin/login');
        $this->get('/admin/feedbacks')->assertRedirect('/admin/login');
        $this->get('/admin/profile')->assertRedirect('/admin/login');
    }

    public function test_admin_login_brute_force_protection_and_logout(): void
    {
        $this->createAdmin();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/admin/login', [
                'username' => 'admin',
                'password' => 'wrong',
            ])->assertRedirect();
        }

        $this->assertSame(5, LoginAttempt::query()->count());

        $this->post('/admin/login', [
            'username' => 'admin',
            'password' => 'admin123',
        ])->assertSessionHas('error', 'Too many failed attempts. Account locked for 10 minutes.');

        LoginAttempt::query()->delete();

        $this->post('/admin/login', [
            'username' => 'admin',
            'password' => 'admin123',
        ])->assertRedirect('/admin');

        $this->assertAuthenticated('admin');
        $this->get('/admin/login')->assertRedirect('/admin');

        $this->post('/admin/logout')->assertRedirect('/admin/login?msg=Logged%20out%20successfully');
        $this->assertGuest('admin');
    }

    public function test_admin_dashboard_and_room_management(): void
    {
        $admin = $this->createAdmin();
        $oldRoom = Room::factory()->create(['created_at' => now()->subHours(25)]);
        $activeRoom = Room::factory()->playing()->create(['created_at' => now()]);
        $bulkRoom = Room::factory()->create(['created_at' => now()]);

        $this->actingAs($admin, 'admin')
            ->get('/admin')
            ->assertOk()
            ->assertSee($activeRoom->room_code);

        $this->actingAs($admin, 'admin')
            ->post('/admin/cleanup')
            ->assertRedirect('/admin');

        $this->assertDatabaseMissing('rooms', ['id' => $oldRoom->id]);

        $this->actingAs($admin, 'admin')
            ->get('/admin/rooms')
            ->assertOk()
            ->assertSee($activeRoom->room_code);

        $this->actingAs($admin, 'admin')
            ->delete("/admin/rooms/{$activeRoom->id}")
            ->assertRedirect('/admin/rooms');

        $this->assertDatabaseMissing('rooms', ['id' => $activeRoom->id]);

        $this->actingAs($admin, 'admin')
            ->post('/admin/rooms/bulk-terminate', ['selected_rooms' => [$bulkRoom->id]])
            ->assertRedirect('/admin/rooms');

        $this->assertDatabaseMissing('rooms', ['id' => $bulkRoom->id]);
    }

    public function test_admin_word_management_handles_bulk_add_actions_and_linked_rounds(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin, 'admin')
            ->post('/admin/words/bulk-add', [
                'words_bulk' => "Rocket, Planet\nRocket",
                'difficulty' => 'hard',
            ])
            ->assertRedirect('/admin/words')
            ->assertSessionHas('msg', 'Success: Added 2 words! (1 skipped as duplicates)');

        $rocket = Word::query()->where('word', 'Rocket')->firstOrFail();
        $planet = Word::query()->where('word', 'Planet')->firstOrFail();

        $room = Room::factory()->create();
        Round::factory()->create(['room_id' => $room->id, 'word_id' => $rocket->id]);

        $this->actingAs($admin, 'admin')
            ->post('/admin/words/bulk-action', [
                'ids_json' => json_encode([$planet->id]),
                'bulk_action' => 'set_medium',
            ])
            ->assertRedirect('/admin/words');

        $this->assertSame('medium', $planet->fresh()->difficulty->value);

        $this->actingAs($admin, 'admin')
            ->delete("/admin/words/{$rocket->id}")
            ->assertRedirect('/admin/words');

        $this->assertDatabaseMissing('words', ['id' => $rocket->id]);
    }

    public function test_admin_avatars_music_feedbacks_and_profile_management(): void
    {
        $admin = $this->createAdmin();

        // Avatars (including multi-codepoint composite emojis)
        $this->actingAs($admin, 'admin')
            ->post('/admin/avatars', ['emoji_input' => '🦄, 👨‍👩‍👧'])
            ->assertRedirect('/admin/avatars');

        $this->assertDatabaseHas('avatars', ['emoji' => '🦄']);
        $this->assertDatabaseHas('avatars', ['emoji' => '👨‍👩‍👧']);

        $this->actingAs($admin, 'admin')
            ->post('/admin/avatars/restore-defaults')
            ->assertRedirect('/admin/avatars');

        $avatarId = Avatar::query()->value('id');
        $this->actingAs($admin, 'admin')
            ->delete('/admin/avatars', ['selected_ids' => [$avatarId]])
            ->assertRedirect('/admin/avatars');

        $this->assertDatabaseMissing('avatars', ['id' => $avatarId]);

        // Reject unsafe URL scheme in music update
        $this->actingAs($admin, 'admin')
            ->post('/admin/music', [
                'url' => 'javascript:alert(1)',
                'volume' => '0.5',
            ])
            ->assertSessionHasErrors('url');

        // Music settings + MP3 upload
        $mp3 = UploadedFile::fake()->create('track.mp3', 100, 'audio/mpeg');
        $this->actingAs($admin, 'admin')
            ->post('/admin/music', [
                'enabled' => 'on',
                'url' => 'https://example.com/music.mp3',
                'volume' => '0.6',
                'music_file' => $mp3,
            ])
            ->assertRedirect('/admin/music');

        $uploadedUrl = Setting::query()->where('setting_key', 'lobby_music_url')->value('setting_value');
        $this->assertStringStartsWith('assets/music/lobby_', (string) $uploadedUrl);
        if ($uploadedUrl && file_exists(public_path($uploadedUrl))) {
            @unlink(public_path($uploadedUrl));
        }

        // Feedbacks
        Feedback::query()->create([
            'username' => 'PlayerOne',
            'message' => 'Awesome!',
            'rating' => 5,
            'created_at' => now(),
        ]);

        $this->actingAs($admin, 'admin')
            ->get('/admin/feedbacks')
            ->assertOk()
            ->assertSee('PlayerOne')
            ->assertSee('Awesome!');

        // Profile update
        $this->actingAs($admin, 'admin')
            ->put('/admin/profile', [
                'current_password' => 'wrong',
                'username' => 'admin2',
            ])
            ->assertSessionHas('error', 'Current password verification failed.');

        $this->actingAs($admin, 'admin')
            ->put('/admin/profile', [
                'current_password' => 'admin123',
                'username' => 'superadmin',
                'password' => 'newpass123',
                'password_confirmation' => 'newpass123',
            ])
            ->assertRedirect('/admin/profile')
            ->assertSessionHas('success');

        $admin->refresh();
        $this->assertSame('superadmin', $admin->username);
        $this->assertTrue(Hash::check('newpass123', $admin->password_hash));
    }

    public function test_admin_room_inspector_live_moderation_and_player_controls(): void
    {
        $this->seed(WordSeeder::class);
        $admin = $this->createAdmin();
        $room = Room::factory()->create(['max_rounds' => 3, 'round_duration' => 60, 'max_players' => 8]);
        $host = Player::factory()->for($room)->host()->create(['username' => 'HostOne', 'score' => 10]);
        $guest = Player::factory()->for($room)->create(['username' => 'GuestTwo', 'score' => 5]);
        $room->update(['host_id' => $host->id]);

        $this->actingAs($admin, 'admin')
            ->get("/admin/rooms/{$room->id}")
            ->assertOk()
            ->assertSee($room->room_code)
            ->assertSee('HostOne');

        // Live room config update
        $this->actingAs($admin, 'admin')
            ->patch("/admin/rooms/{$room->id}", [
                'max_rounds' => 6,
                'round_duration' => 90,
                'max_players' => 10,
                'word_difficulty' => 'hard',
            ])
            ->assertRedirect("/admin/rooms/{$room->id}");

        $this->assertSame(6, $room->fresh()->max_rounds);
        $this->assertSame('hard', $room->fresh()->word_difficulty->value);

        // Admin moderation: start game, announce, skip turn, end game, reset to lobby
        $this->actingAs($admin, 'admin')
            ->post("/admin/rooms/{$room->id}/action", ['action' => 'start_game'])
            ->assertRedirect("/admin/rooms/{$room->id}");

        $this->assertSame('playing', $room->fresh()->status->value);

        $this->actingAs($admin, 'admin')
            ->post("/admin/rooms/{$room->id}/action", [
                'action' => 'announce',
                'announcement' => 'Tournament round!',
            ])
            ->assertRedirect("/admin/rooms/{$room->id}");

        $this->assertDatabaseHas('messages', [
            'room_id' => $room->id,
            'message' => '[ADMIN] Tournament round!',
        ]);

        // Adjust score, transfer host, delete message, kick guest
        $this->actingAs($admin, 'admin')
            ->post("/admin/rooms/{$room->id}/players/{$guest->id}/action", [
                'action' => 'set_score',
                'score' => 250,
            ])
            ->assertRedirect("/admin/rooms/{$room->id}");
        $this->assertSame(250, $guest->fresh()->score);

        $this->actingAs($admin, 'admin')
            ->post("/admin/rooms/{$room->id}/players/{$guest->id}/action", [
                'action' => 'make_host',
            ])
            ->assertRedirect("/admin/rooms/{$room->id}");
        $this->assertTrue($guest->fresh()->is_host);

        $this->actingAs($admin, 'admin')
            ->post("/admin/rooms/{$room->id}/action", ['action' => 'reset_lobby'])
            ->assertRedirect("/admin/rooms/{$room->id}");
        $this->assertSame('lobby', $room->fresh()->status->value);

        $msgId = Message::query()->where('room_id', $room->id)->value('id');
        if ($msgId) {
            $this->actingAs($admin, 'admin')
                ->delete("/admin/rooms/{$room->id}/messages/{$msgId}")
                ->assertRedirect("/admin/rooms/{$room->id}");
            $this->assertDatabaseMissing('messages', ['id' => $msgId]);
        }

        // Global players page update + kick
        $this->actingAs($admin, 'admin')
            ->get('/admin/players')
            ->assertOk()
            ->assertSee('GuestTwo');

        $this->actingAs($admin, 'admin')
            ->patch("/admin/players/{$host->id}", [
                'username' => 'HostRenamed',
                'avatar' => '🦊',
                'score' => 75,
            ])
            ->assertRedirect();
        $this->assertSame('HostRenamed', $host->fresh()->username);

        $this->actingAs($admin, 'admin')
            ->delete("/admin/players/{$host->id}")
            ->assertRedirect();
        $this->assertDatabaseMissing('players', ['id' => $host->id]);
    }

    public function test_admin_settings_word_edit_export_feedback_delete_and_security(): void
    {
        $this->seed(WordSeeder::class);
        $admin = $this->createAdmin();

        // Update centralized game settings
        $this->actingAs($admin, 'admin')
            ->get('/admin/settings')
            ->assertOk()
            ->assertSee('Allow New Room Creation')
            ->assertSee('Allow Public Rooms &amp; Quick Play', false);

        $payload = array_merge(Setting::defaults(), [
            'site_name' => 'DrawGuess Pro',
            'maintenance_mode' => '1',
            'maintenance_message' => 'Scheduled reboot',
            'min_players_to_start' => 1,
            'blocked_words' => 'spamword',
            'profanity_filter_enabled' => '1',
        ]);
        unset($payload['allow_room_creation'], $payload['allow_public_rooms'], $payload['hints_enabled'], $payload['close_guess_hints_enabled'], $payload['reactions_enabled']);

        $this->actingAs($admin, 'admin')
            ->put('/admin/settings', $payload)
            ->assertRedirect('/admin/settings');

        $this->assertSame('0', Setting::getString('allow_public_rooms'));

        // Maintenance mode blocks new room creation
        $this->postJson('/api/rooms', ['username' => 'Tester'])
            ->assertStatus(503);

        // Public settings endpoint hides private blocked_words list
        $this->getJson('/api/settings')
            ->assertOk()
            ->assertJsonMissingPath('data.settings.blocked_words');

        // Reset settings back to defaults
        $this->actingAs($admin, 'admin')
            ->post('/admin/settings/reset')
            ->assertRedirect('/admin/settings');

        $this->assertSame('0', Setting::getString('maintenance_mode'));
        $this->assertSame('1', Setting::getString('allow_public_rooms'));

        // Word edit & CSV export
        $word = Word::query()->firstOrFail();
        $this->actingAs($admin, 'admin')
            ->put("/admin/words/{$word->id}", [
                'word' => 'EditedWord',
                'difficulty' => 'hard',
            ])
            ->assertRedirect('/admin/words');
        $this->assertSame('EditedWord', $word->fresh()->word);

        $this->actingAs($admin, 'admin')
            ->get('/admin/words/export')
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        // Feedback delete
        $fb = Feedback::query()->create(['username' => 'Critic', 'message' => 'Test feedback', 'rating' => 3, 'created_at' => now()]);
        $this->actingAs($admin, 'admin')
            ->delete("/admin/feedbacks/{$fb->id}")
            ->assertRedirect('/admin/feedbacks');
        $this->assertDatabaseMissing('feedbacks', ['id' => $fb->id]);

        // Create second admin & clear lockouts
        LoginAttempt::query()->create(['ip_address' => '127.0.0.2', 'attempt_time' => now()]);
        $this->actingAs($admin, 'admin')
            ->post('/admin/admins', [
                'current_password' => 'admin123',
                'new_username' => 'moderator',
                'new_password' => 'modpass123',
                'new_password_confirmation' => 'modpass123',
            ])
            ->assertRedirect('/admin/profile');

        $mod = Admin::query()->where('username', 'moderator')->firstOrFail();
        $this->actingAs($admin, 'admin')
            ->delete("/admin/admins/{$mod->id}")
            ->assertRedirect('/admin/profile');
        $this->assertDatabaseMissing('admins', ['id' => $mod->id]);

        $this->actingAs($admin, 'admin')
            ->delete('/admin/security/lockouts')
            ->assertRedirect('/admin/profile');
        $this->assertSame(0, LoginAttempt::query()->count());

        // Stats JSON + cache clear
        $this->actingAs($admin, 'admin')->getJson('/admin/stats')->assertOk()->assertJsonStructure(['rooms', 'playing', 'players', 'words']);
        $this->actingAs($admin, 'admin')->post('/admin/cache-clear')->assertRedirect('/admin');
    }

    public function test_admin_cms_controls_all_site_content_custom_pages_and_40_player_limit(): void
    {
        $admin = $this->createAdmin();

        // Update max_players_limit up to 40
        $settingsPayload = array_merge(Setting::defaults(), [
            'max_players_limit' => 40,
            'default_max_players' => 24,
        ]);
        $this->actingAs($admin, 'admin')
            ->put('/admin/settings', $settingsPayload)
            ->assertRedirect('/admin/settings');

        $this->assertSame(40, Setting::getInt('max_players_limit'));
        $this->get('/')->assertOk()->assertSee('Max Players (2–40)');

        // Load CMS Studio & update CMS content
        $this->actingAs($admin, 'admin')
            ->get('/admin/cms')
            ->assertOk()
            ->assertSee('Site Content & CMS Studio');

        $this->actingAs($admin, 'admin')
            ->put('/admin/cms', [
                'site_name' => 'SketchRoyale Studio',
                'cms_hero_badge' => 'Live Party Edition',
                'cms_hero_title' => 'Sketch.',
                'cms_hero_highlight' => 'Solve.',
                'cms_hero_subtitle' => '40 players ready',
                'cms_lobby_create_btn' => 'Host Match',
                'cms_lobby_join_btn' => 'Enter',
                'cms_create_modal_title' => 'Match Rules',
                'cms_create_modal_subtitle' => 'Pick rounds & roster size',
                'cms_game_logo' => 'SKETCH',
                'cms_theme_color' => '#4fc3f7',
                'cms_pwa_title' => 'Install Sketch',
                'cms_how_to_play_title' => 'Official Rulebook',
                'cms_how_to_play_overview' => 'Custom CMS overview copy.',
                'cms_feedback_title' => 'TELL US',
                'cms_feedback_button' => 'Submit Note',
                'cms_feedback_success_title' => 'RECEIVED!',
                'cms_show_admin_link' => '1',
                'cms_show_how_to_play_link' => '1',
                'cms_show_feedback_link' => '1',
                'cms_show_pwa_prompt' => '1',
                'steps' => [
                    ['title' => 'Custom Step', 'chips' => 'Step Tag', 'body' => 'Custom step instructions.'],
                ],
                'tips' => [
                    ['title' => 'Pro Move:', 'body' => 'Use bold lines first.'],
                ],
                'faqs' => [
                    ['question' => 'Can 40 people join?', 'answer' => 'Yes, when max players is set to 40.'],
                ],
            ])
            ->assertRedirect('/admin/cms');

        $this->get('/')
            ->assertOk()
            ->assertSee('Live Party Edition')
            ->assertSee('Sketch.')
            ->assertSee('Host Match')
            ->assertSee('Match Rules');

        $this->get('/how-to-play')
            ->assertOk()
            ->assertSee('Official Rulebook')
            ->assertSee('Custom Step')
            ->assertSee('Can 40 people join?');

        $this->get('/feedback')
            ->assertOk()
            ->assertSee('TELL US')
            ->assertSee('Submit Note');

        // Create published custom page (with raw script sanitized safely) & footer integration
        $this->actingAs($admin, 'admin')
            ->post('/admin/cms/pages', [
                'title' => 'Tournament Rules',
                'slug' => 'tournament-rules',
                'badge' => 'RULES',
                'summary' => 'Fair play guidelines',
                'content' => "# Fair Play\n- Be kind **always**.\n<script>alert(1)</script>",
                'is_published' => '1',
                'show_in_footer' => '1',
                'sort_order' => 1,
            ])
            ->assertRedirect('/admin/cms');

        $page = CmsPage::query()->where('slug', 'tournament-rules')->firstOrFail();

        $this->get('/page/tournament-rules')
            ->assertOk()
            ->assertSee('Tournament Rules')
            ->assertSee('RULES')
            ->assertDontSee('<script>alert(1)</script>', false);

        $this->get('/')->assertOk()->assertSee('/page/tournament-rules');

        // Unpublish page -> returns 404 publicly
        $this->actingAs($admin, 'admin')
            ->put("/admin/cms/pages/{$page->id}", [
                'title' => 'Tournament Rules',
                'slug' => 'tournament-rules',
                'content' => 'Updated draft body',
                'sort_order' => 1,
            ])
            ->assertRedirect('/admin/cms');

        $this->get('/page/tournament-rules')->assertNotFound();

        $this->actingAs($admin, 'admin')
            ->delete("/admin/cms/pages/{$page->id}")
            ->assertRedirect('/admin/cms');
        $this->assertDatabaseMissing('cms_pages', ['id' => $page->id]);

        // Reset CMS copy back to factory defaults
        $this->actingAs($admin, 'admin')
            ->post('/admin/cms/reset')
            ->assertRedirect('/admin/cms');
        $this->assertSame('Draw.', Setting::getString('cms_hero_title'));
    }

    public function test_admin_theme_customize_and_audio_library_controls(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin, 'admin')
            ->get('/admin/customize')
            ->assertOk()
            ->assertSee('Theme &amp; Appearance Studio', false)
            ->assertSee('Canvas Drawing Color Palette')
            ->assertSee('contrast-status-pill', false)
            ->assertSee('Sunset Coral');

        $this->actingAs($admin, 'admin')
            ->put('/admin/customize', [
                'theme_bg_color' => '#f0fdf4',
                'theme_bg_pattern' => 'diagonal',
                'theme_pattern_color' => '#86efac',
                'theme_pattern_size' => 28,
                'theme_ink_color' => '#14532d',
                'theme_card_bg' => '#ffffff',
                'theme_input_bg' => '#ecfdf5',
                'theme_avatar_selected_bg' => '#0dc240',
                'theme_accent_yellow' => '#fde047',
                'theme_accent_blue' => '#7dd3fc',
                'theme_accent_pink' => '#f9a8d4',
                'theme_accent_green' => '#86efac',
                'theme_accent_purple' => '#d8b4fe',
                'theme_accent_orange' => '#fdba74',
                'theme_font_family' => 'Space Grotesk',
                'theme_mono_font' => 'Fira Code',
                'theme_border_width' => 4,
                'theme_card_radius' => 16,
                'theme_btn_radius' => 10,
                'theme_shadow_depth' => 6,
                'brand_logo_url' => 'https://example.com/custom-logo.png',
                'brand_favicon_url' => 'https://example.com/custom-favicon.png',
                'game_palette_colors' => '#111111,#ff0055,#00cc88',
                'game_canvas_bg' => '#fffdf5',
                'game_min_brush_size' => 2,
                'game_max_brush_size' => 50,
                'game_default_brush_size' => 12,
                'game_enable_eraser' => '1',
                'game_enable_undo' => '1',
                'game_reaction_emojis' => '🔥,🎉',
                'lobby_round_options' => '4,6,10',
                'lobby_duration_options' => '45,90',
                'custom_css' => '.custom-studio-rule { opacity: 0.9; }</style>',
            ])
            ->assertRedirect('/admin/customize');

        $this->assertSame('0', Setting::getString('game_enable_fill'));
        $this->assertSame('0', Setting::getString('game_enable_shapes'));
        $this->assertSame('0', Setting::getString('game_enable_clear'));
        $this->assertSame('0', Setting::getString('game_show_confetti'));
        $this->assertSame('.custom-studio-rule { opacity: 0.9; }>', Setting::getString('custom_css'));

        // Public API omits custom_css while exposing safe gameplay config
        $this->getJson('/api/settings')
            ->assertOk()
            ->assertJsonMissingPath('data.settings.custom_css')
            ->assertJsonPath('data.settings.theme_font_family', 'Space Grotesk')
            ->assertJsonPath('data.settings.theme_mono_font', 'Fira Code');

        // Verify live theme, presets, branding, and custom CSS on Lobby
        $this->get('/')
            ->assertOk()
            ->assertSee('#f0fdf4', false)
            ->assertSee('#0dc240', false)
            ->assertSee('Space Grotesk', false)
            ->assertSee('Fira Code', false)
            ->assertSee('https://example.com/custom-logo.png', false)
            ->assertSee('https://example.com/custom-favicon.png', false)
            ->assertSee('.custom-studio-rule', false)
            ->assertSee('data-val="45"', false)
            ->assertSee('data-val="10"', false);

        // Verify dynamic palette, brush slider bounds, reactions, and disabled tools in Game view
        $this->get('/room/abc12')
            ->assertOk()
            ->assertSee('min="2"', false)
            ->assertSee('max="50"', false)
            ->assertSee('value="12"', false)
            ->assertSee('#ff0055', false)
            ->assertSee('#00cc88', false)
            ->assertSee('#fffdf5', false)
            ->assertSee('"showConfetti":false', false)
            ->assertSee('data-emoji="🔥"', false)
            ->assertSee('data-emoji="🎉"', false)
            ->assertSee('useEraser()', false)
            ->assertDontSee("setTool('fill')", false)
            ->assertDontSee('data-tool="line"', false)
            ->assertDontSee('clearCanvasAction()', false);

        // Reset theme back to defaults
        $this->actingAs($admin, 'admin')
            ->post('/admin/customize/reset')
            ->assertRedirect('/admin/customize');
        $this->assertSame('#fdfbf7', Setting::getString('theme_bg_color'));
        $this->assertSame('1', Setting::getString('game_enable_fill'));
        $this->assertSame('1', Setting::getString('game_enable_shapes'));
        $this->assertSame('1', Setting::getString('game_show_confetti'));

        // Test Audio & SFX behavior + track library management
        $mp3 = UploadedFile::fake()->create('custom_library_track.mp3', 64, 'audio/mpeg');
        $this->actingAs($admin, 'admin')
            ->post('/admin/music', [
                'enabled' => '1',
                'volume' => '0.45',
                'sfx_enabled' => '1',
                'sfx_volume' => '0.75',
                'music_play_scope' => 'always',
                'sfx_profile' => 'arcade',
                'music_file' => $mp3,
            ])
            ->assertRedirect('/admin/music');

        $this->assertSame('always', Setting::getString('music_play_scope'));
        $this->assertSame('arcade', Setting::getString('sfx_profile'));

        $uploadedRel = Setting::getString('lobby_music_url');
        $uploadedFile = basename($uploadedRel);
        $this->assertFileExists(public_path($uploadedRel));

        // Switch active track back to built-in default if present, and protect default from deletion
        if (file_exists(public_path('assets/music/lobby_1771165382.mp3'))) {
            $this->actingAs($admin, 'admin')
                ->post('/admin/music/select', ['filename' => 'lobby_1771165382.mp3'])
                ->assertRedirect('/admin/music');
            $this->assertSame('assets/music/lobby_1771165382.mp3', Setting::getString('lobby_music_url'));

            $this->actingAs($admin, 'admin')
                ->delete('/admin/music/track', ['filename' => 'lobby_1771165382.mp3'])
                ->assertRedirect('/admin/music')
                ->assertSessionHas('error');
            $this->assertFileExists(public_path('assets/music/lobby_1771165382.mp3'));
        }

        // Delete the test uploaded track cleanly
        $this->actingAs($admin, 'admin')
            ->delete('/admin/music/track', ['filename' => $uploadedFile])
            ->assertRedirect('/admin/music');
        $this->assertFileDoesNotExist(public_path($uploadedRel));
    }

    public function test_admin_can_manage_results_screen_success_and_all_game_sound_cues(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin, 'admin')
            ->get('/admin/music')
            ->assertOk()
            ->assertSee('Results Screen Fanfare')
            ->assertSee('Personal Success Chime')
            ->assertSee('Results Screen BGM Rule')
            ->assertSee('Countdown Warning Tick')
            ->assertSee('Uploaded SFX Clips Library');

        // Reject unsafe javascript: URL on individual cue
        $this->actingAs($admin, 'admin')
            ->post('/admin/music', [
                'sfx_volume' => '0.8',
                'sfx_cues' => [
                    'results' => [
                        'enabled' => '1',
                        'url' => 'javascript:alert(1)',
                        'volume' => '0.9',
                    ],
                ],
            ])
            ->assertSessionHasErrors('sfx_cues.results.url');

        // Upload custom clips for Results Screen & Success, mute Tick, update Results BGM Mode
        $resultsClip = UploadedFile::fake()->create('podium_fanfare.mp3', 32, 'audio/mpeg');
        $successClip = UploadedFile::fake()->create('success_ding.wav', 32, 'audio/wav');

        $this->actingAs($admin, 'admin')
            ->post('/admin/music', [
                'enabled' => '1',
                'volume' => '0.3',
                'sfx_enabled' => '1',
                'sfx_volume' => '0.85',
                'sfx_profile' => 'soft',
                'results_music_mode' => 'mix',
                'sfx_cues' => [
                    'results' => ['enabled' => '1', 'volume' => '0.95', 'url' => ''],
                    'success' => ['enabled' => '1', 'volume' => '0.9', 'url' => ''],
                    'achieve' => ['enabled' => '1', 'volume' => '0.75', 'url' => ''],
                    'start' => ['enabled' => '1', 'volume' => '0.8', 'url' => ''],
                    'ding' => ['enabled' => '1', 'volume' => '0.7', 'url' => ''],
                    'tick' => ['volume' => '0.5', 'url' => ''],
                    'pop' => ['enabled' => '1', 'volume' => '0.6', 'url' => ''],
                ],
                'sfx_files' => [
                    'results' => $resultsClip,
                    'success' => $successClip,
                ],
            ])
            ->assertRedirect('/admin/music');

        $resultsUrl = Setting::getString('sfx_cue_results_url');
        $successUrl = Setting::getString('sfx_cue_success_url');

        $this->assertSame('mix', Setting::getString('results_music_mode'));
        $this->assertSame('0', Setting::getString('sfx_cue_tick_enabled'));
        $this->assertSame('0.95', Setting::getString('sfx_cue_results_volume'));
        $this->assertStringStartsWith('assets/sfx/results_', $resultsUrl);
        $this->assertStringStartsWith('assets/sfx/success_', $successUrl);
        $this->assertFileExists(public_path($resultsUrl));
        $this->assertFileExists(public_path($successUrl));

        // Verify /api/settings delivers all cue controls to game client
        $this->getJson('/api/settings')
            ->assertOk()
            ->assertJsonPath('data.settings.results_music_mode', 'mix')
            ->assertJsonPath('data.settings.sfx_cue_results_url', $resultsUrl)
            ->assertJsonPath('data.settings.sfx_cue_success_url', $successUrl)
            ->assertJsonPath('data.settings.sfx_cue_tick_enabled', '0');

        // Delete uploaded SFX clips via admin route -> reverts cue URL back to built-in synth
        foreach ([$resultsUrl, $successUrl] as $clipRel) {
            $this->actingAs($admin, 'admin')
                ->delete('/admin/music/sfx-clip', ['filename' => basename($clipRel)])
                ->assertRedirect('/admin/music');
            $this->assertFileDoesNotExist(public_path($clipRel));
        }
        $this->assertSame('', Setting::getString('sfx_cue_results_url'));
        $this->assertSame('', Setting::getString('sfx_cue_success_url'));

        // Reset restores defaults cleanly
        $this->actingAs($admin, 'admin')
            ->post('/admin/music/reset')
            ->assertRedirect('/admin/music');
        $this->assertSame('pause_bgm', Setting::getString('results_music_mode'));
        $this->assertSame('1', Setting::getString('sfx_cue_tick_enabled'));
    }

    public function test_admin_can_manage_word_categories_and_rooms_search_label(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin, 'admin')
            ->get('/admin/rooms')
            ->assertOk()
            ->assertSee('Search', false)
            ->assertDontSee('Searchw', false);

        // Bulk store words with category
        $this->actingAs($admin, 'admin')
            ->post('/admin/words/bulk-add', [
                'words_bulk' => 'Koala, Platypus',
                'difficulty' => 'medium',
                'category' => 'animals',
            ])
            ->assertRedirect('/admin/words');

        $koala = Word::query()->where('word', 'Koala')->firstOrFail();
        $this->assertSame('animals', $koala->category);

        // Filter words by category
        $this->actingAs($admin, 'admin')
            ->get('/admin/words?category=animals')
            ->assertOk()
            ->assertSee('Koala')
            ->assertSee('Animals');

        // Edit single word's category
        $this->actingAs($admin, 'admin')
            ->put("/admin/words/{$koala->id}", [
                'word' => 'Koala',
                'difficulty' => 'easy',
                'category' => 'nature',
            ])
            ->assertRedirect();
        $this->assertSame('nature', $koala->fresh()->category);

        // Bulk assign category
        $this->actingAs($admin, 'admin')
            ->post('/admin/words/bulk-action', [
                'bulk_action' => 'cat_movies',
                'ids_json' => json_encode([$koala->id]),
            ])
            ->assertRedirect('/admin/words');
        $this->assertSame('movies', $koala->fresh()->category);
    }

    public function test_admin_timing_controls_and_live_room_timer_overrides(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin, 'admin')
            ->get('/admin/timing')
            ->assertOk()
            ->assertSee('Timing &amp; Tempo Control Studio', false)
            ->assertSee('Get Ready Prep')
            ->assertSee('1st Hint Trigger');

        $this->actingAs($admin, 'admin')
            ->put('/admin/timing', [
                'default_round_duration' => 90,
                'min_round_duration' => 20,
                'max_round_duration' => 180,
                'choosing_duration' => 12,
                'countdown_duration' => 5,
                'round_end_duration' => 6,
                'countdown_warning_seconds' => 15,
                'hints_enabled' => '1',
                'first_hint_percent' => 40,
                'second_hint_percent' => 80,
                'close_guess_hints_enabled' => '1',
                'close_guess_cooldown_seconds' => 12,
                'player_timeout_seconds' => 60,
                'active_guesser_window_seconds' => 25,
                'stale_player_purge_seconds' => 150,
                'cleanup_player_minutes' => 20,
                'cleanup_empty_room_hours' => 2,
                'cleanup_old_room_hours' => 48,
            ])
            ->assertRedirect('/admin/timing');

        $this->assertSame('5', Setting::getString('countdown_duration'));
        $this->assertSame('15', Setting::getString('countdown_warning_seconds'));
        $this->assertSame('40', Setting::getString('first_hint_percent'));
        $this->assertSame('80', Setting::getString('second_hint_percent'));

        // Max round duration cap is dynamically enforced during room creation
        $this->postJson('/api/rooms', [
            'username' => 'TimeCapTest',
            'round_duration' => 190,
        ])->assertStatus(422);

        // Live Room Timer Override actions (+15s, set_time, expire_phase)
        $room = Room::factory()->playing()->create(['max_rounds' => 2, 'round_duration' => 60]);
        $host = Player::factory()->for($room)->host()->create(['username' => 'TimerHost']);
        $room->update(['host_id' => $host->id]);
        $round = Round::factory()->for($room)->create([
            'drawer_id' => $host->id,
            'status' => RoundStatus::Drawing,
            'start_time' => now()->subSeconds(10),
            'end_time' => now()->addSeconds(30),
        ]);

        $this->actingAs($admin, 'admin')
            ->get("/admin/rooms/{$room->id}")
            ->assertOk()
            ->assertSee('Live Timer Control')
            ->assertSee('Finish Phase Now');

        $beforeEnd = $round->end_time->getTimestamp();
        $this->actingAs($admin, 'admin')
            ->post("/admin/rooms/{$room->id}/action", ['action' => 'add_time_15'])
            ->assertRedirect("/admin/rooms/{$room->id}");
        $this->assertGreaterThan($beforeEnd, $round->fresh()->end_time->getTimestamp());

        $this->actingAs($admin, 'admin')
            ->post("/admin/rooms/{$room->id}/action", ['action' => 'set_time', 'seconds' => 45])
            ->assertRedirect("/admin/rooms/{$room->id}");
        $this->assertGreaterThanOrEqual(40, $round->fresh()->end_time->getTimestamp() - time());

        $this->actingAs($admin, 'admin')
            ->post("/admin/rooms/{$room->id}/action", ['action' => 'expire_phase'])
            ->assertRedirect("/admin/rooms/{$room->id}");
        $this->assertLessThanOrEqual(time() + 1, $round->fresh()->end_time->getTimestamp());

        // Reset timing controls back to factory defaults
        $this->actingAs($admin, 'admin')
            ->post('/admin/timing/reset')
            ->assertRedirect('/admin/timing');
        $this->assertSame('3', Setting::getString('countdown_duration'));
        $this->assertSame('300', Setting::getString('max_round_duration'));
        $this->assertSame('15', Setting::getString('results_countdown_seconds'));
    }

    public function test_admin_controls_skip_turn_chat_sfx_modes_results_music_and_lobby_countdown(): void
    {
        $admin = $this->createAdmin();

        // Audio Studio exposes Result Screen Background Music & Chat Message Blip
        $this->actingAs($admin, 'admin')
            ->get('/admin/music')
            ->assertOk()
            ->assertSee('Result Screen Background Music')
            ->assertSee('Chat Message Blip');

        // Upload custom WAV track exclusively for Result Screen + set Chat SFX mode to hidden
        $resTrack = UploadedFile::fake()->create('victory_party.wav', 48, 'audio/wav');
        $this->actingAs($admin, 'admin')
            ->post('/admin/music', [
                'enabled' => '1',
                'volume' => '0.3',
                'results_music_section' => '1',
                'results_music_enabled' => '1',
                'results_music_volume' => '0.65',
                'results_music_file' => $resTrack,
                'chat_sfx_mode' => 'hidden',
                'sfx_volume' => '0.8',
                'sfx_enabled' => '1',
                'sfx_cues' => [
                    'chat' => ['url' => '', 'volume' => '0.5'],
                ],
            ])
            ->assertRedirect('/admin/music');

        $uploadedResUrl = Setting::getString('results_music_url');
        $this->assertStringStartsWith('assets/music/results_', $uploadedResUrl);
        $this->assertFileExists(public_path($uploadedResUrl));
        $this->assertSame('hidden', Setting::getString('chat_sfx_mode'));
        $this->assertSame('0', Setting::getString('sfx_cue_chat_enabled'));

        // Clean up uploaded test file via library delete
        $this->actingAs($admin, 'admin')
            ->delete('/admin/music/track', ['filename' => basename($uploadedResUrl)])
            ->assertRedirect('/admin/music');
        $this->assertFileDoesNotExist(public_path($uploadedResUrl));
        $this->assertSame('assets/music/results_celebration.wav', Setting::getString('results_music_url'));

        // Built-in celebratory track is protected from accidental deletion
        $this->actingAs($admin, 'admin')
            ->delete('/admin/music/track', ['filename' => 'results_celebration.wav'])
            ->assertRedirect('/admin/music')
            ->assertSessionHas('error');
        $this->assertFileExists(public_path('assets/music/results_celebration.wav'));

        // Admin Settings controls skip_turn_enabled, chat_sfx_mode, results_music_enabled & results_countdown_seconds
        $settingsPayload = array_merge(Setting::defaults(), [
            'chat_sfx_mode' => 'disabled',
            'results_countdown_seconds' => 30,
        ]);
        unset($settingsPayload['skip_turn_enabled'], $settingsPayload['results_music_enabled']);

        $this->actingAs($admin, 'admin')
            ->put('/admin/settings', $settingsPayload)
            ->assertRedirect('/admin/settings');

        $this->assertSame('0', Setting::getString('skip_turn_enabled'));
        $this->assertSame('0', Setting::getString('results_music_enabled'));
        $this->assertSame('disabled', Setting::getString('chat_sfx_mode'));
        $this->assertSame('0', Setting::getString('sfx_cue_chat_enabled'));
        $this->assertSame('30', Setting::getString('results_countdown_seconds'));

        // Timing Studio can also adjust results countdown duration cleanly
        $this->actingAs($admin, 'admin')
            ->put('/admin/timing', [
                'default_round_duration' => 60,
                'min_round_duration' => 15,
                'max_round_duration' => 300,
                'choosing_duration' => 15,
                'countdown_duration' => 3,
                'round_end_duration' => 8,
                'results_countdown_seconds' => 45,
                'countdown_warning_seconds' => 10,
                'hints_enabled' => '1',
                'first_hint_percent' => 50,
                'second_hint_percent' => 75,
                'close_guess_hints_enabled' => '1',
                'close_guess_cooldown_seconds' => 10,
                'player_timeout_seconds' => 90,
                'active_guesser_window_seconds' => 35,
                'stale_player_purge_seconds' => 180,
                'cleanup_player_minutes' => 30,
                'cleanup_empty_room_hours' => 1,
                'cleanup_old_room_hours' => 24,
            ])
            ->assertRedirect('/admin/timing');

        $this->assertSame('45', Setting::getString('results_countdown_seconds'));

        // Reset restores defaults cleanly
        $this->actingAs($admin, 'admin')->post('/admin/settings/reset')->assertRedirect('/admin/settings');
        $this->assertSame('1', Setting::getString('skip_turn_enabled'));
        $this->assertSame('enabled', Setting::getString('chat_sfx_mode'));
        $this->assertSame('1', Setting::getString('results_music_enabled'));
        $this->assertSame('15', Setting::getString('results_countdown_seconds'));
    }

    public function test_admin_pwa_management_uploads_app_icon_and_generates_cross_os_sizes(): void
    {
        if (! function_exists('imagecreatetruecolor')) {
            $this->markTestSkipped('PHP GD extension required for icon resampling test.');
        }

        $admin = $this->createAdmin();

        $pwaDir = public_path('assets/pwa');
        $manifestFile = public_path('manifest.json');
        $icoFile = public_path('favicon.ico');
        $backupDir = sys_get_temp_dir().DIRECTORY_SEPARATOR.'dg_pwa_backup_'.uniqid();
        File::copyDirectory($pwaDir, $backupDir);
        $manifestBackup = File::exists($manifestFile)
            ? File::get($manifestFile)
            : null;
        $icoBackup = File::exists($icoFile)
            ? File::get($icoFile)
            : null;

        try {
            $this->actingAs($admin, 'admin')
                ->get('/admin/pwa')
                ->assertOk()
                ->assertSee('PWA &amp; Responsive App Icons Studio', false)
                ->assertSee('Android Circle')
                ->assertSee('iOS / iPadOS')
                ->assertSee('Windows 11');

            $iconUpload = UploadedFile::fake()->image('app-logo.png', 640, 480);

            $this->actingAs($admin, 'admin')
                ->put('/admin/pwa', [
                    'pwa_enabled' => '1',
                    'cms_show_pwa_prompt' => '1',
                    'pwa_app_name' => 'Sketch Royale',
                    'pwa_short_name' => 'Sketch',
                    'pwa_description' => 'Multiplayer Party Drawing Game',
                    'cms_pwa_title' => 'Install Sketch',
                    'cms_pwa_desc' => 'Play full screen anytime.',
                    'pwa_display_mode' => 'standalone',
                    'pwa_orientation' => 'any',
                    'pwa_theme_color' => '#4fc3f7',
                    'pwa_background_color' => '#f0fdf4',
                    'pwa_icon_bg_color' => '#fef08a',
                    'pwa_icon_padding_pct' => 16,
                    'app_icon' => $iconUpload,
                ])
                ->assertRedirect('/admin/pwa');

            $this->assertSame('Sketch Royale', Setting::getString('pwa_app_name'));
            $this->assertSame('any', Setting::getString('pwa_orientation'));

            // Verify generated responsive cross-OS pixel dimensions
            $expectedSizes = [
                'favicon-16x16.png' => [16, 16],
                'favicon-32x32.png' => [32, 32],
                'icon-144x144.png' => [144, 144],
                'icon-152x152.png' => [152, 152],
                'apple-touch-icon.png' => [180, 180],
                'icon-192x192.png' => [192, 192],
                'icon-256x256.png' => [256, 256],
                'icon-512x512.png' => [512, 512],
                'maskable-192x192.png' => [192, 192],
                'maskable-512x512.png' => [512, 512],
            ];
            foreach ($expectedSizes as $file => [$w, $h]) {
                $full = public_path('assets/pwa/'.$file);
                $this->assertFileExists($full);
                $dims = getimagesize($full);
                $this->assertSame([$w, $h], [$dims[0], $dims[1]], "Expected {$w}x{$h} for {$file}");
            }

            $this->assertFileExists($icoFile);
            $this->assertGreaterThan(100, File::size($icoFile));

            // Dynamic manifest reflects uploaded app identity & maskable + any icons with no-store caching
            $manifestRes = $this->get('/manifest.webmanifest')
                ->assertOk()
                ->assertHeader('Pragma', 'no-cache')
                ->assertJsonPath('name', 'Sketch Royale')
                ->assertJsonPath('short_name', 'Sketch')
                ->assertJsonPath('orientation', 'any');

            $icons = collect($manifestRes->json('icons'));
            $this->assertTrue($icons->contains(fn (array $i): bool => $i['sizes'] === '256x256' && $i['purpose'] === 'any'));
            $this->assertTrue($icons->contains(fn (array $i): bool => $i['sizes'] === '512x512' && $i['purpose'] === 'maskable'));
            $this->assertTrue($icons->contains(fn (array $i): bool => $i['sizes'] === '180x180' && $i['purpose'] === 'any'));

            $this->actingAs($admin, 'admin')
                ->post('/admin/pwa/regenerate')
                ->assertRedirect('/admin/pwa');

            $this->actingAs($admin, 'admin')
                ->post('/admin/pwa/reset')
                ->assertRedirect('/admin/pwa');
            $this->assertSame('Draw & Guess Royale', Setting::getString('pwa_app_name'));
        } finally {
            File::cleanDirectory($pwaDir);
            File::copyDirectory($backupDir, $pwaDir);
            File::deleteDirectory($backupDir);
            if ($manifestBackup !== null) {
                File::put($manifestFile, $manifestBackup);
            }
            if ($icoBackup !== null) {
                File::put($icoFile, $icoBackup);
            }
        }
    }
}
