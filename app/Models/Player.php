<?php

namespace App\Models;

use Database\Factories\PlayerFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Player extends Model
{
    /** @use HasFactory<PlayerFactory> */
    use HasFactory;

    public $timestamps = false;

    protected $attributes = [
        'can_draw' => true,
    ];

    protected $fillable = [
        'room_id',
        'username',
        'avatar',
        'score',
        'is_host',
        'turn_order',
        'can_draw',
        'voice_joined',
        'voice_muted',
        'voice_joined_at',
        'last_active',
        'session_token',
    ];

    protected $hidden = [
        'session_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'room_id' => 'integer',
            'score' => 'integer',
            'is_host' => 'boolean',
            'turn_order' => 'integer',
            'can_draw' => 'boolean',
            'voice_joined' => 'boolean',
            'voice_muted' => 'boolean',
            'voice_joined_at' => 'datetime',
            'last_active' => 'datetime',
        ];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    public function feedbacks(): HasMany
    {
        return $this->hasMany(Feedback::class);
    }
}
