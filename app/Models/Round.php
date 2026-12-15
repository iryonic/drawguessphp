<?php

namespace App\Models;

use App\Enums\RoundStatus;
use Database\Factories\RoundFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Round extends Model
{
    /** @use HasFactory<RoundFactory> */
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'room_id',
        'round_number',
        'drawer_id',
        'drawer_turn_order',
        'word_id',
        'custom_word',
        'word_options',
        'custom_word_options',
        'hints_mask',
        'start_time',
        'end_time',
        'status',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'room_id' => 'integer',
            'round_number' => 'integer',
            'drawer_id' => 'integer',
            'drawer_turn_order' => 'integer',
            'word_id' => 'integer',
            'custom_word_options' => 'array',
            'start_time' => 'datetime',
            'end_time' => 'datetime',
            'status' => RoundStatus::class,
        ];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function drawer(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'drawer_id');
    }

    public function word(): BelongsTo
    {
        return $this->belongsTo(Word::class);
    }

    public function strokes(): HasMany
    {
        return $this->hasMany(Stroke::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    /**
     * @return array<int, int>
     */
    public function hintIndices(): array
    {
        $mask = trim((string) $this->hints_mask);
        if ($mask === '') {
            return [];
        }

        return array_values(array_map('intval', array_filter(
            explode(',', $mask),
            static fn (string $idx): bool => is_numeric($idx) && (int) $idx >= 0,
        )));
    }

    /**
     * @return array<int, int>
     */
    public function wordOptionIds(): array
    {
        if (empty($this->word_options)) {
            return [];
        }

        return array_values(array_filter(
            array_map('intval', explode(',', $this->word_options)),
            static fn (int $id): bool => $id > 0,
        ));
    }

    /**
     * @return array<int, string>
     */
    public function customWordOptionsList(): array
    {
        $raw = $this->custom_word_options;
        if (! is_array($raw)) {
            return [];
        }

        return array_values(array_filter(
            array_map(static fn ($w): string => trim((string) $w), $raw),
            static fn (string $w): bool => $w !== '',
        ));
    }

    public static function syncActiveGameOverDeadlines(int $countdownSeconds): void
    {
        $clamped = max(5, min(180, $countdownSeconds));
        $now = now();

        static::query()
            ->where('status', RoundStatus::GameOver)
            ->get()
            ->each(static function (self $round) use ($clamped, $now): void {
                $base = $round->start_time ?? $now;
                $round->update([
                    'start_time' => $base,
                    'end_time' => $base->copy()->addSeconds($clamped),
                ]);
            });
    }

    public function secretWordText(): string
    {
        $custom = trim((string) ($this->custom_word ?? ''));
        if ($custom !== '') {
            return $custom;
        }

        return (string) ($this->word?->word ?? '');
    }
}
