<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Stroke extends Model
{
    public const ?string UPDATED_AT = null;

    protected $fillable = [
        'round_id',
        'color',
        'size',
        'points',
        'sequence_id',
        'is_start',
        'op_id',
        'created_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'round_id' => 'integer',
            'size' => 'integer',
            'points' => 'array',
            'sequence_id' => 'integer',
            'is_start' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    public function round(): BelongsTo
    {
        return $this->belongsTo(Round::class);
    }
}
