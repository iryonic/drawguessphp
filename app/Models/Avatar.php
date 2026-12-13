<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Avatar extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'emoji',
    ];

    protected static function booted(): void
    {
        static::saved(static fn () => Cache::forget('api:avatars'));
        static::deleted(static fn () => Cache::forget('api:avatars'));
    }
}
