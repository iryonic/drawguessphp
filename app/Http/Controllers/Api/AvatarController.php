<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Concerns\ApiResponses;
use App\Http\Controllers\Controller;
use App\Models\Avatar;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

class AvatarController extends Controller
{
    use ApiResponses;

    /**
     * @var array<int, string>
     */
    private const array FALLBACK_AVATARS = [
        '🐱', '🐶', '🦁', '🦊', '🐸', '🐼', '🐨', '🐷',
        '🐧', '🦄', '🐲', '🐙', '🦖', '🤖', '👻', '🤡',
    ];

    public function index(): JsonResponse
    {
        $list = Cache::remember('api:avatars', 300, static fn (): array => Avatar::query()
            ->orderBy('id')
            ->pluck('emoji')
            ->all());

        if (empty($list)) {
            Cache::forget('api:avatars');
            $list = self::FALLBACK_AVATARS;
        }

        return $this->successResponse($list);
    }
}
