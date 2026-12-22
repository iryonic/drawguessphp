<?php

namespace App\Models;

use App\Enums\RoomStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Throwable;

class Setting extends Model
{
    protected $primaryKey = 'setting_key';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected static function booted(): void
    {
        static::saved(static fn () => Cache::forget('api:settings'));
        static::deleted(static fn () => Cache::forget('api:settings'));
    }

    protected $fillable = [
        'setting_key',
        'setting_value',
    ];

    /**
     * @return array<string, array{label: string, description: string, default_volume: string, badge: string}>
     */
    public static function soundCues(): array
    {
        return [
            'results' => [
                'label' => 'Results Screen Fanfare',
                'description' => 'Victory fanfare played when the final match podium opens',
                'default_volume' => '1',
                'badge' => 'PODIUM',
            ],
            'success' => [
                'label' => 'Personal Success Chime',
                'description' => 'Plays when you guess correctly, pick a word, copy invite, or send feedback',
                'default_volume' => '0.95',
                'badge' => 'SUCCESS',
            ],
            'achieve' => [
                'label' => 'Player Guessed Chime',
                'description' => 'Chime when another player guesses the secret word in chat',
                'default_volume' => '0.85',
                'badge' => 'GUESS',
            ],
            'chat' => [
                'label' => 'Chat Message Blip',
                'description' => 'Subtle sound played for all players whenever someone sends a chat message',
                'default_volume' => '0.55',
                'badge' => 'CHAT',
            ],
            'start' => [
                'label' => 'Game & Turn Start',
                'description' => 'Upbeat jingle when entering a room or starting a drawing turn',
                'default_volume' => '0.85',
                'badge' => 'START',
            ],
            'ding' => [
                'label' => 'Round End Bell',
                'description' => 'Reveal chime when a turn ends and the word is uncovered',
                'default_volume' => '0.85',
                'badge' => 'END',
            ],
            'tick' => [
                'label' => 'Countdown Warning Tick',
                'description' => 'Urgent tick pulse during the final 10 seconds of a drawing turn',
                'default_volume' => '0.6',
                'badge' => 'TIMER',
            ],
            'pop' => [
                'label' => 'UI Click & Reaction Pop',
                'description' => 'Interactive pop for colors, brush buttons, and live emoji reactions',
                'default_volume' => '0.7',
                'badge' => 'UI',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function defaults(): array
    {
        $baseDefaults = [
            // Branding & Availability
            'site_name' => 'Draw & Guess',
            'maintenance_mode' => '0',
            'maintenance_message' => 'Game servers are temporarily down for maintenance. Please try again shortly.',
            'announcement_banner' => '',

            // Audio & SFX
            'lobby_music_enabled' => '1',
            'lobby_music_url' => 'assets/music/lobby_1771165382.mp3',
            'music_volume' => '0.3',
            'sfx_enabled' => '1',
            'sfx_volume' => '0.8',

            // Room Limits & Defaults
            'max_rooms' => '100',
            'allow_room_creation' => '1',
            'allow_public_rooms' => '1',
            'allow_midgame_join' => '1',
            'midgame_join_visibility' => 'all',
            'midgame_show_in_public_lobby' => '1',
            'midgame_allow_final_round' => '1',
            'midgame_allow_draw_turn' => '1',
            'midgame_initial_score_mode' => 'zero',
            'default_max_rounds' => '3',
            'default_round_duration' => '60',
            'min_round_duration' => '15',
            'max_round_duration' => '300',
            'default_max_players' => '8',
            'default_word_difficulty' => 'mixed',
            'max_players_limit' => '10',
            'max_rounds_limit' => '20',
            'min_players_to_start' => '2',

            // Turn Timers & Gameplay Features
            'choosing_duration' => '15',
            'countdown_duration' => '3',
            'round_end_duration' => '8',
            'countdown_warning_seconds' => '10',
            'word_options_count' => '3',
            'hints_enabled' => '1',
            'first_hint_percent' => '50',
            'second_hint_percent' => '75',
            'close_guess_hints_enabled' => '1',
            'close_guess_cooldown_seconds' => '10',
            'reactions_enabled' => '1',
            'voice_guess_enabled' => '1',
            'voice_guess_auto_submit' => '1',
            'voice_guess_lang' => 'en-US',
            'profanity_filter_enabled' => '1',
            'blocked_words' => '',

            // Scoring Tuning
            'guess_base_score' => '40',
            'guess_min_score' => '5',
            'first_guess_bonus' => '10',
            'second_guess_bonus' => '5',
            'third_guess_bonus' => '2',
            'hint_penalty' => '5',
            'drawer_bonus_per_guess' => '15',

            // Cleanup & Timeouts
            'player_timeout_seconds' => '90',
            'active_guesser_window_seconds' => '35',
            'stale_player_purge_seconds' => '180',
            'cleanup_player_minutes' => '30',
            'cleanup_empty_room_hours' => '1',
            'cleanup_old_room_hours' => '24',

            // CMS & Public Content
            'cms_hero_badge' => 'Draw & Guess',
            'cms_hero_title' => 'Draw.',
            'cms_hero_highlight' => 'Guess.',
            'cms_hero_subtitle' => 'Play with friends',
            'cms_lobby_create_btn' => 'Create Room',
            'cms_lobby_join_btn' => 'Join',
            'cms_create_modal_title' => 'Room Setup',
            'cms_create_modal_subtitle' => 'Customize rounds, timer, word pool & capacity',
            'cms_game_logo' => 'DRAWGUESS',
            'cms_meta_description' => 'Draw & Guess Royale — the free real-time multiplayer drawing and guessing game. Create a room, invite friends and see who can draw and guess the fastest!',
            'cms_meta_keywords' => 'draw and guess, multiplayer drawing game, online skribbl, free guessing game, drawguess royale, real-time drawing',
            'cms_theme_color' => '#facc15',
            'cms_footer_prefix' => 'designed & developed by',
            'cms_footer_author' => 'irfan manzoor',
            'cms_footer_url' => 'https://irfanmanzoor.in',
            'cms_show_admin_link' => '1',
            'cms_show_how_to_play_link' => '1',
            'cms_show_feedback_link' => '1',
            'cms_show_pwa_prompt' => '1',
            'cms_pwa_title' => 'Install DrawGuess',
            'cms_pwa_desc' => 'Add to your home screen for instant full-screen play.',
            'cms_how_to_play_title' => 'How to Play',
            'cms_how_to_play_subtitle' => 'Everything you need to draw, guess, and dominate the leaderboard',
            'cms_how_to_play_overview' => 'Draw & Guess Royale is a real-time multiplayer game where players take turns drawing a secret word while others race to guess it in the chat. The faster you guess — or the better you draw — the more points you rack up. After all rounds are done, the player with the most points wins!',
            'cms_how_to_play_cta_title' => 'Ready to Play?',
            'cms_how_to_play_cta_btn' => "Let's Draw!",
            'cms_how_to_play_steps' => (string) json_encode(static::defaultHowToPlaySteps(), JSON_UNESCAPED_UNICODE),
            'cms_how_to_play_tips' => (string) json_encode(static::defaultHowToPlayTips(), JSON_UNESCAPED_UNICODE),
            'cms_how_to_play_faqs' => (string) json_encode(static::defaultHowToPlayFaqs(), JSON_UNESCAPED_UNICODE),
            'cms_feedback_title' => 'FEEDBACK',
            'cms_feedback_subtitle' => 'Help us make DrawGuess even better!',
            'cms_feedback_placeholder' => "What's on your mind? Suggestions, bugs, or love...",
            'cms_feedback_button' => 'Send Feedback',
            'cms_feedback_success_title' => 'THANK YOU!',
            'cms_feedback_success_message' => 'Your feedback has been beamed to our servers!',

            // Theme & Visual Customization
            'theme_bg_color' => '#fdfbf7',
            'theme_bg_pattern' => 'dots',
            'theme_pattern_color' => '#cbd5e1',
            'theme_pattern_size' => '24',
            'theme_ink_color' => '#1e1e1e',
            'theme_card_bg' => '#ffffff',
            'theme_input_bg' => '#f8f9fa',
            'theme_avatar_selected_bg' => '#b9f6ca',
            'theme_accent_yellow' => '#ffeb3b',
            'theme_accent_blue' => '#4fc3f7',
            'theme_accent_pink' => '#ff80ab',
            'theme_accent_green' => '#b9f6ca',
            'theme_accent_purple' => '#ce93d8',
            'theme_accent_orange' => '#ffb74d',
            'theme_font_family' => 'Fredoka',
            'theme_mono_font' => 'JetBrains Mono',
            'theme_border_width' => '3',
            'theme_card_radius' => '24',
            'theme_btn_radius' => '14',
            'theme_shadow_depth' => '8',
            'brand_logo_url' => '',
            'brand_favicon_url' => '',
            'custom_css' => '',

            // Gameplay Canvas & Lobby Customization
            'game_palette_colors' => '#000000,#64748b,#ef4444,#f97316,#facc15,#84cc16,#22c55e,#06b6d4,#3b82f6,#6366f1,#a855f7,#ec4899,#78350f,#ffffff',
            'game_canvas_bg' => '#ffffff',
            'game_min_brush_size' => '1',
            'game_max_brush_size' => '40',
            'game_default_brush_size' => '5',
            'game_enable_fill' => '1',
            'game_enable_eraser' => '1',
            'game_enable_shapes' => '1',
            'game_enable_undo' => '1',
            'game_enable_clear' => '1',
            'game_enable_download' => '1',
            'game_show_confetti' => '1',
            'game_reaction_emojis' => '😂,❤️,😮,👏',
            'lobby_round_options' => '2,3,5,8',
            'lobby_duration_options' => '30,60,90,120',

            // Extended Audio & Gameplay Features Synchronization
            'music_play_scope' => 'breaks',
            'sfx_profile' => 'playful',
            'results_music_mode' => 'pause_bgm',
            'results_music_enabled' => '1',
            'results_music_url' => 'assets/music/results_celebration.wav',
            'results_music_volume' => '0.45',
            'chat_sfx_mode' => 'enabled',
            'skip_turn_enabled' => '1',
            'results_countdown_seconds' => '15',

            // Voice / Audio Chat Controls
            'voice_chat_enabled' => '1',
            'voice_chat_scope' => 'always',
            'voice_mute_drawer' => '1',
            'voice_max_participants' => '12',
            'voice_ice_servers_json' => '',

            // PWA & Cross-OS App Icons
            'pwa_enabled' => '1',
            'pwa_app_name' => 'Draw & Guess Royale',
            'pwa_short_name' => 'DrawGuess',
            'pwa_description' => 'Real-time multiplayer drawing and guessing party game.',
            'pwa_display_mode' => 'standalone',
            'pwa_orientation' => 'any',
            'pwa_theme_color' => '#ffeb3b',
            'pwa_background_color' => '#fdfbf7',
            'pwa_icon_bg_color' => '#fdfbf7',
            'pwa_icon_padding_pct' => '14',
            'pwa_icon_version' => '1',
            'pwa_master_icon_path' => 'assets/pwa/icon-512.png',
        ];

        $cueDefaults = [];
        foreach (static::soundCues() as $cueKey => $meta) {
            $cueDefaults["sfx_cue_{$cueKey}_enabled"] = '1';
            $cueDefaults["sfx_cue_{$cueKey}_url"] = '';
            $cueDefaults["sfx_cue_{$cueKey}_volume"] = $meta['default_volume'];
        }

        return array_merge($baseDefaults, $cueDefaults);
    }

    /**
     * @return array<int, array{title: string, body: string, chips: string}>
     */
    public static function defaultHowToPlaySteps(): array
    {
        return [
            [
                'title' => 'Create or Join a Room',
                'body' => 'Pick your avatar and enter a nickname. Create a private room as host or enter a friend\'s invite code to join an existing lobby.',
                'chips' => 'Create Room, Join with Code, Pick Avatar',
            ],
            [
                'title' => 'Configure Match Rules',
                'body' => 'Choose your word difficulty mode (Mixed, Easy, Medium, or Hard), number of rounds (2–8), seconds per turn (30–120s), and max player capacity.',
                'chips' => 'Word Difficulty, 2–8 Rounds, Custom Capacity',
            ],
            [
                'title' => 'The Drawer Picks a Word',
                'body' => 'On your turn, pick from secret word choices (no words repeat in the same room!). Guessers only see blank dashes until letters unlock.',
                'chips' => 'Secret Choices, Non-Repeating Pool',
            ],
            [
                'title' => 'Draw Live on Canvas',
                'body' => 'Sketch with 14 colors, adjustable brush sizes, an Eraser, Fill Bucket, Undo, and Clear tools. Drawings stream live in 4:3 clarity.',
                'chips' => '14 Colors, Eraser, Fill Bucket, Undo',
            ],
            [
                'title' => 'Race to Guess in Chat',
                'body' => 'Type answers in chat! Exact matches (case-insensitive) score instantly, while close typos trigger a "is so close!" hint.',
                'chips' => 'Case-Insensitive, Proximity Hints, Confetti',
            ],
            [
                'title' => 'Climb the Podium',
                'body' => 'Drawers earn bonus points per guesser. After the final turn ends, players see the animated results podium and can rematch right away.',
                'chips' => 'Speed Points, Podium Bonus, Instant Rematch',
            ],
        ];
    }

    /**
     * @return array<int, array{title: string, body: string}>
     */
    public static function defaultHowToPlayTips(): array
    {
        return [
            ['title' => 'Start with the outline.', 'body' => 'Draw the big recognizable silhouette first before shading tiny details.'],
            ['title' => 'Guess continuously.', 'body' => 'There is no penalty for wrong guesses—try synonyms and close variations.'],
            ['title' => 'Watch the word length.', 'body' => 'The HUD badge shows exact word letters and progressive revealed hint letters.'],
            ['title' => 'Use color as a clue.', 'body' => 'Yellow for sun or green for cactus speeds up guesses immediately.'],
            ['title' => 'Use Eraser & Fill Bucket.', 'body' => 'The Eraser tool cleans lines fast and Fill colors big shapes in one tap.'],
            ['title' => 'On mobile?', 'body' => 'Use the Players, Focus, and Chat bottom tabs—tap Focus to expand the drawing canvas fullscreen!'],
        ];
    }

    /**
     * @return array<int, array{question: string, answer: string}>
     */
    public static function defaultHowToPlayFaqs(): array
    {
        return [
            ['question' => 'What happens if the drawer leaves mid-round?', 'answer' => 'If the drawer disconnects, the round closes cleanly and turn rotation moves smoothly to the next player.'],
            ['question' => 'Do words repeat in the same room?', 'answer' => 'No. Each room tracks previously played words across turns and rematches so prompts stay fresh.'],
            ['question' => 'Can I refresh the page mid-game?', 'answer' => 'Yes! Your session token reconnects you right back into your active room with scores and canvas intact.'],
            ['question' => 'Can the drawer type hints in chat?', 'answer' => 'No—chat is disabled for the active drawer during countdown and drawing so guessing stays fair.'],
            ['question' => 'How many players can join a room?', 'answer' => 'Admins can configure room capacity limits up to 40 players from Game Settings, with room hosts picking their room cap on creation.'],
            ['question' => 'How do I install the app on mobile?', 'answer' => 'Use Install App in the lobby footer (or Share -> Add to Home Screen on iOS Safari) for a fullscreen app view.'],
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $fallback
     * @return array<int, array<string, mixed>>
     */
    public static function cmsList(string $key, array $fallback): array
    {
        $raw = static::getString($key, '');
        if ($raw === '') {
            return $fallback;
        }

        $decoded = json_decode($raw, true);

        return is_array($decoded) ? array_values($decoded) : $fallback;
    }

    /**
     * @return array<int, string>
     */
    public static function paletteColors(): array
    {
        $raw = static::getString('game_palette_colors', static::defaults()['game_palette_colors']);
        $parts = preg_split("/[\s,]+/", $raw) ?: [];
        $valid = [];

        foreach ($parts as $hex) {
            $trimmed = trim($hex);
            if (preg_match('/^#[0-9A-Fa-f]{6}$/', $trimmed)) {
                $valid[] = strtolower($trimmed);
            }
        }

        $valid = array_values(array_unique($valid));

        return ! empty($valid) ? array_slice($valid, 0, 24) : explode(',', static::defaults()['game_palette_colors']);
    }

    /**
     * @return array<int, string>
     */
    public static function reactionEmojis(): array
    {
        $raw = static::getString('game_reaction_emojis', static::defaults()['game_reaction_emojis']);
        preg_match_all('/\X/u', $raw, $matches);
        $list = [];

        foreach ($matches[0] ?? [] as $item) {
            $trimmed = trim($item);
            if ($trimmed === '' || $trimmed === ',') {
                continue;
            }
            $list[] = mb_substr($trimmed, 0, 10);
        }

        $list = array_values(array_unique($list));

        return ! empty($list) ? array_slice($list, 0, 6) : ['😂', '❤️', '😮', '👏'];
    }

    /**
     * @param  array<int, int>  $fallback
     * @return array<int, int>
     */
    public static function presetNumbers(string $key, int $min, int $max, array $fallback): array
    {
        $raw = static::getString($key, implode(',', $fallback));
        $parts = preg_split("/[\s,]+/", $raw) ?: [];
        $nums = [];

        foreach ($parts as $p) {
            if (! is_numeric($p)) {
                continue;
            }
            $val = (int) $p;
            if ($val >= $min && $val <= $max) {
                $nums[] = $val;
            }
        }

        $nums = array_values(array_unique($nums));
        sort($nums);

        return ! empty($nums) ? array_slice($nums, 0, 4) : $fallback;
    }

    /**
     * @return array<string, string>
     */
    public static function cached(): array
    {
        try {
            if (! Schema::hasTable('settings')) {
                return static::defaults();
            }
        } catch (Throwable) {
            return static::defaults();
        }

        return Cache::remember('api:settings', 300, static fn (): array => static::allWithDefaults());
    }

    public static function normalizeChatSfxMode(string $mode): string
    {
        $clean = strtolower(trim($mode));

        return in_array($clean, ['enabled', 'disabled', 'hidden'], true) ? $clean : 'enabled';
    }

    public static function normalizeVoiceChatScope(string $scope): string
    {
        $clean = strtolower(trim($scope));

        return in_array($clean, ['always', 'lobby_only', 'game_only', 'disabled'], true) ? $clean : 'always';
    }

    public static function isVoiceChatEnabled(): bool
    {
        if (! static::getBool('voice_chat_enabled', true)) {
            return false;
        }

        return static::normalizeVoiceChatScope(static::getString('voice_chat_scope', 'always')) !== 'disabled';
    }

    public static function effectiveVoiceChatScope(): string
    {
        if (! static::getBool('voice_chat_enabled', true)) {
            return 'disabled';
        }

        return static::normalizeVoiceChatScope(static::getString('voice_chat_scope', 'always'));
    }

    public static function isVoiceChatAllowedForRoom(Room $room): bool
    {
        if ($room->voice_enabled === false) {
            return false;
        }

        $scope = static::effectiveVoiceChatScope();

        return match ($scope) {
            'disabled' => false,
            'lobby_only' => $room->status === RoomStatus::Lobby,
            'game_only' => $room->status === RoomStatus::Playing,
            'always' => in_array($room->status, [RoomStatus::Lobby, RoomStatus::Playing, RoomStatus::Finished], true),
        };
    }

    public static function normalizeMidgameVisibility(?string $mode): string
    {
        return match (strtolower(trim((string) $mode))) {
            'public_only' => 'public_only',
            'private_only' => 'private_only',
            default => 'all',
        };
    }

    public static function normalizeMidgameScoreMode(?string $mode): string
    {
        return match (strtolower(trim((string) $mode))) {
            'min_player' => 'min_player',
            'half_avg' => 'half_avg',
            default => 'zero',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function voiceGuessLanguages(): array
    {
        return [
            'en-US' => 'English (US)',
            'en-GB' => 'English (UK)',
            'en-IN' => 'English (India)',
            'en-AU' => 'English (Australia)',
            'es-ES' => 'Spanish (es-ES)',
            'fr-FR' => 'French (fr-FR)',
            'de-DE' => 'German (de-DE)',
            'hi-IN' => 'Hindi (hi-IN)',
            'auto' => 'Browser Auto-Detect',
        ];
    }

    public static function normalizeVoiceGuessLang(?string $lang): string
    {
        $trimmed = trim((string) $lang);

        return array_key_exists($trimmed, static::voiceGuessLanguages()) ? $trimmed : 'en-US';
    }

    /**
     * Evaluate whether a new player may join this room right now.
     *
     * @return array{allowed: bool, reason: string}
     */
    public static function evaluateMidgameJoin(Room $room): array
    {
        if ($room->status === RoomStatus::Lobby) {
            return ['allowed' => true, 'reason' => ''];
        }

        if ($room->status !== RoomStatus::Playing) {
            return ['allowed' => false, 'reason' => 'Match has already finished'];
        }

        if (! static::getBool('allow_midgame_join', true)) {
            return ['allowed' => false, 'reason' => 'Mid-game joining is disabled by administrator'];
        }

        if ($room->allow_midgame_join === false) {
            return ['allowed' => false, 'reason' => 'Mid-game joining is locked for this room'];
        }

        $visibility = static::normalizeMidgameVisibility(static::getString('midgame_join_visibility', 'all'));
        if ($visibility === 'public_only' && ! $room->is_public) {
            return ['allowed' => false, 'reason' => 'Mid-game joining is only enabled for Public rooms'];
        }
        if ($visibility === 'private_only' && $room->is_public) {
            return ['allowed' => false, 'reason' => 'Mid-game joining is only enabled for Private rooms'];
        }

        if (! static::getBool('midgame_allow_final_round', true)) {
            $maxRounds = max(1, (int) $room->max_rounds);
            $currentRound = max(1, (int) $room->current_round);
            if ($currentRound >= $maxRounds) {
                return ['allowed' => false, 'reason' => 'Mid-game joining closes once the final round begins'];
            }
        }

        return ['allowed' => true, 'reason' => ''];
    }

    public static function canShowMidgameRoomInPublicList(Room $room): bool
    {
        if (! $room->is_public || $room->status !== RoomStatus::Playing) {
            return false;
        }

        if (! static::getBool('allow_public_rooms', true)) {
            return false;
        }

        if (! static::getBool('midgame_show_in_public_lobby', true)) {
            return false;
        }

        return static::evaluateMidgameJoin($room)['allowed'];
    }

    /**
     * Decode validated ICE / STUN / TURN server entries with reliable public STUN fallback.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function voiceIceServers(): array
    {
        $default = [
            ['urls' => ['stun:stun.l.google.com:19302', 'stun:stun1.l.google.com:19302']],
        ];

        $raw = trim(static::getString('voice_ice_servers_json', ''));
        if ($raw === '') {
            return $default;
        }

        $decoded = json_decode($raw, true);
        if (! is_array($decoded)) {
            return $default;
        }

        $valid = [];
        foreach ($decoded as $entry) {
            if (! is_array($entry) || empty($entry['urls'])) {
                continue;
            }
            $urls = is_array($entry['urls']) ? $entry['urls'] : [$entry['urls']];
            $safeUrls = array_values(array_filter(
                array_map(static fn ($u): string => trim((string) $u), $urls),
                static fn (string $u): bool => (bool) preg_match('/^(stuns?|turns?):/i', $u),
            ));
            if (empty($safeUrls)) {
                continue;
            }
            $item = ['urls' => count($safeUrls) === 1 ? $safeUrls[0] : $safeUrls];
            if (! empty($entry['username']) && is_string($entry['username'])) {
                $item['username'] = mb_substr($entry['username'], 0, 255);
            }
            if (! empty($entry['credential']) && is_string($entry['credential'])) {
                $item['credential'] = mb_substr($entry['credential'], 0, 255);
            }
            $valid[] = $item;
        }

        return ! empty($valid) ? array_slice($valid, 0, 10) : $default;
    }

    /**
     * Ensure local audio asset paths actually exist on disk before exposing them to clients,
     * falling back cleanly to defaults (or empty for WebAudio synth) if missing on the host.
     */
    public static function resolveExistingAudioAsset(?string $rawUrl, string $fallback = ''): string
    {
        $trimmed = trim((string) $rawUrl);
        if ($trimmed === '') {
            return $fallback !== '' && is_file(public_path(ltrim($fallback, '/')))
                ? ltrim($fallback, '/')
                : '';
        }

        if (preg_match('/^https?:\/\//i', $trimmed)) {
            return $trimmed;
        }

        $relative = ltrim((string) preg_replace('#^/+#', '', $trimmed), '/');
        if ($relative !== '' && is_file(public_path($relative))) {
            return $relative;
        }

        return $fallback !== '' && is_file(public_path(ltrim($fallback, '/')))
            ? ltrim($fallback, '/')
            : '';
    }

    /**
     * Build sanitized live gameplay, audio, and feature settings synchronized with active game rooms.
     *
     * @return array<string, mixed>
     */
    public static function liveFeatureConfig(): array
    {
        $chatMode = static::normalizeChatSfxMode(static::getString('chat_sfx_mode', 'enabled'));
        $chatCueAllowed = $chatMode === 'enabled' && static::getBool('sfx_cue_chat_enabled', true);

        $payload = [
            'skip_turn_enabled' => static::getBool('skip_turn_enabled', true),
            'allow_midgame_join' => static::getBool('allow_midgame_join', true),
            'reactions_enabled' => static::getBool('reactions_enabled', true),
            'hints_enabled' => static::getBool('hints_enabled', true),
            'chat_sfx_mode' => $chatMode,
            'sfx_enabled' => static::getString('sfx_enabled', '1'),
            'sfx_volume' => static::getString('sfx_volume', '0.8'),
            'sfx_profile' => static::getString('sfx_profile', 'playful'),
            'lobby_music_enabled' => static::getString('lobby_music_enabled', '1'),
            'lobby_music_url' => static::resolveExistingAudioAsset(
                static::getString('lobby_music_url', 'assets/music/lobby_1771165382.mp3'),
                'assets/music/lobby_1771165382.mp3',
            ),
            'music_volume' => static::getString('music_volume', '0.3'),
            'music_play_scope' => static::getString('music_play_scope', 'breaks'),
            'results_music_enabled' => static::getBool('results_music_enabled', true),
            'results_music_url' => static::resolveExistingAudioAsset(
                static::getString('results_music_url', 'assets/music/results_celebration.wav'),
                'assets/music/results_celebration.wav',
            ),
            'results_music_volume' => static::getString('results_music_volume', '0.45'),
            'results_music_mode' => static::getString('results_music_mode', 'pause_bgm'),
            'results_countdown_seconds' => max(5, min(180, static::getInt('results_countdown_seconds', 15))),
            'voice_chat_enabled' => static::isVoiceChatEnabled(),
            'voice_chat_scope' => static::effectiveVoiceChatScope(),
            'voice_mute_drawer' => static::getBool('voice_mute_drawer', true),
            'voice_max_participants' => max(2, min(40, static::getInt('voice_max_participants', 12))),
            'voice_ice_servers' => static::voiceIceServers(),
            'voice_guess_enabled' => static::getBool('voice_guess_enabled', true),
            'voice_guess_auto_submit' => static::getBool('voice_guess_auto_submit', true),
            'voice_guess_lang' => static::normalizeVoiceGuessLang(static::getString('voice_guess_lang', 'en-US')),
        ];

        foreach (static::soundCues() as $cueKey => $meta) {
            $payload["sfx_cue_{$cueKey}_enabled"] = $cueKey === 'chat'
                ? ($chatCueAllowed ? '1' : '0')
                : static::getString("sfx_cue_{$cueKey}_enabled", '1');
            $payload["sfx_cue_{$cueKey}_url"] = static::resolveExistingAudioAsset(
                static::getString("sfx_cue_{$cueKey}_url", ''),
                '',
            );
            $payload["sfx_cue_{$cueKey}_volume"] = static::getString("sfx_cue_{$cueKey}_volume", $meta['default_volume']);
        }

        return $payload;
    }

    public static function getString(string $key, string $default = ''): string
    {
        $settings = static::cached();

        return array_key_exists($key, $settings) ? (string) $settings[$key] : $default;
    }

    public static function getInt(string $key, int $default = 0): int
    {
        $settings = static::cached();
        if (! array_key_exists($key, $settings) || ! is_numeric($settings[$key])) {
            return $default;
        }

        return (int) $settings[$key];
    }

    public static function getBool(string $key, bool $default = false): bool
    {
        $settings = static::cached();
        if (! array_key_exists($key, $settings)) {
            return $default;
        }

        return in_array((string) $settings[$key], ['1', 'true', 'yes', 'on'], true);
    }

    /**
     * @return array<string, string>
     */
    public static function allWithDefaults(): array
    {
        try {
            if (! Schema::hasTable('settings')) {
                return static::defaults();
            }

            $stored = static::query()
                ->pluck('setting_value', 'setting_key')
                ->map(static fn ($value): string => (string) $value)
                ->all();

            return array_merge(static::defaults(), $stored);
        } catch (Throwable) {
            return static::defaults();
        }
    }

    public static function setValue(string $key, string $value): void
    {
        static::query()->updateOrCreate(
            ['setting_key' => $key],
            ['setting_value' => $value],
        );
    }

    /**
     * @return array<int, string>
     */
    public static function blockedTerms(): array
    {
        if (! static::getBool('profanity_filter_enabled', true)) {
            return [];
        }

        $raw = static::getString('blocked_words', '');
        if (trim($raw) === '') {
            return [];
        }

        $parts = preg_split("/[\n,]+/", $raw) ?: [];

        return array_values(array_filter(array_map('trim', $parts), static fn (string $term): bool => $term !== ''));
    }

    public static function containsBlockedTerm(string $text): bool
    {
        foreach (static::blockedTerms() as $term) {
            if (mb_stripos($text, $term) !== false) {
                return true;
            }
        }

        return false;
    }

    public static function maskBlockedTerms(string $text): string
    {
        $terms = static::blockedTerms();
        if (empty($terms)) {
            return $text;
        }

        foreach ($terms as $term) {
            $pattern = '/'.preg_quote($term, '/').'/iu';
            $mask = str_repeat('*', max(3, mb_strlen($term)));
            $text = (string) preg_replace($pattern, $mask, $text);
        }

        return $text;
    }
}
