<?php

namespace App\Models;

use App\Enums\RoomDifficulty;
use App\Enums\RoomStatus;
use Database\Factories\RoomFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Room extends Model
{
    /** @use HasFactory<RoomFactory> */
    use HasFactory;

    public const ?string UPDATED_AT = null;

    protected $attributes = [
        'voice_enabled' => true,
        'allow_midgame_join' => true,
    ];

    protected $fillable = [
        'room_code',
        'host_id',
        'current_round',
        'max_rounds',
        'round_duration',
        'max_players',
        'word_difficulty',
        'word_category',
        'custom_words',
        'used_word_ids',
        'used_custom_words',
        'status',
        'is_public',
        'voice_enabled',
        'allow_midgame_join',
        'room_name',
        'created_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'host_id' => 'integer',
            'current_round' => 'integer',
            'max_rounds' => 'integer',
            'round_duration' => 'integer',
            'max_players' => 'integer',
            'word_difficulty' => RoomDifficulty::class,
            'custom_words' => 'array',
            'used_word_ids' => 'array',
            'used_custom_words' => 'array',
            'status' => RoomStatus::class,
            'is_public' => 'boolean',
            'voice_enabled' => 'boolean',
            'allow_midgame_join' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    public function host(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'host_id');
    }

    public function players(): HasMany
    {
        return $this->hasMany(Player::class);
    }

    public function rounds(): HasMany
    {
        return $this->hasMany(Round::class);
    }

    public function latestRound(): HasOne
    {
        return $this->hasOne(Round::class)->latestOfMany('id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    /**
     * @return array<int, int>
     */
    public function usedWordIds(): array
    {
        $raw = $this->used_word_ids;
        if (! is_array($raw)) {
            return [];
        }

        return array_values(array_unique(array_filter(
            array_map('intval', $raw),
            static fn (int $id): bool => $id > 0,
        )));
    }

    /**
     * @return array<int, string>
     */
    public function customWordList(): array
    {
        $raw = $this->custom_words;
        if (! is_array($raw)) {
            return [];
        }

        return array_values(array_unique(array_filter(
            array_map(static fn ($w): string => trim((string) $w), $raw),
            static fn (string $w): bool => $w !== '',
        )));
    }

    /**
     * @return array<int, string>
     */
    public function usedCustomWordList(): array
    {
        $raw = $this->used_custom_words;
        if (! is_array($raw)) {
            return [];
        }

        return array_values(array_unique(array_filter(
            array_map(static fn ($w): string => trim((string) $w), $raw),
            static fn (string $w): bool => $w !== '',
        )));
    }
}
