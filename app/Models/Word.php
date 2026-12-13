<?php

namespace App\Models;

use App\Enums\WordDifficulty;
use Database\Factories\WordFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Word extends Model
{
    /** @use HasFactory<WordFactory> */
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'word',
        'difficulty',
        'category',
    ];

    /**
     * @return array<string, string>
     */
    public static function categories(): array
    {
        return [
            'general' => 'General',
            'animals' => 'Animals',
            'food' => 'Food & Drink',
            'nature' => 'Nature & Places',
            'objects' => 'Objects & Items',
            'tech' => 'Tech & Science',
            'movies' => 'Fantasy & Action',
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'difficulty' => WordDifficulty::class,
        ];
    }

    public function rounds(): HasMany
    {
        return $this->hasMany(Round::class);
    }
}
