<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Avatar;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class AvatarController extends Controller
{
    /**
     * @var array<int, string>
     */
    private const array STARTER_PACK = [
        '🐱', '🐶', '🦁', '🦊', '🐸', '🐼', '🐨', '🐷', '🐵', '🦄', '🐙',
        '👾', '🤖', '👽', '👻', '🤡', '🤠', '🎃', '💀', '💩', '🌞', '🌈',
        '🍕', '🍔', '🥑', '🌮', '🔥', '✨',
    ];

    public function index(): View
    {
        return view('admin.avatars', [
            'res' => Avatar::query()->orderByDesc('id')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $raw = (string) $request->input('emoji_input', '');
        preg_match_all('/\X/u', $raw, $matches);
        $chars = $matches[0] ?? [];
        $added = 0;

        foreach ($chars as $char) {
            $emoji = trim($char);
            if ($emoji === '' || $emoji === ',' || $emoji === "\n" || $emoji === "\r") {
                continue;
            }

            try {
                $avatar = Avatar::query()->firstOrCreate(['emoji' => mb_substr($emoji, 0, 32)]);
                if ($avatar->wasRecentlyCreated) {
                    $added++;
                }
            } catch (QueryException) {
                // Skip invalid or duplicate unicode codepoints
            }
        }

        Cache::forget('api:avatars');

        return redirect()
            ->route('admin.avatars.index')
            ->with('msg', "Success: Added {$added} new avatars!");
    }

    public function restoreDefaults(): RedirectResponse
    {
        foreach (self::STARTER_PACK as $emoji) {
            Avatar::query()->firstOrCreate(['emoji' => $emoji]);
        }

        Cache::forget('api:avatars');

        return redirect()
            ->route('admin.avatars.index')
            ->with('msg', 'Default pack successfully integrated.');
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $ids = array_values(array_filter(
            array_map('intval', (array) $request->input('selected_ids', [])),
            static fn (int $id): bool => $id > 0,
        ));

        if (! empty($ids)) {
            Avatar::query()->whereIn('id', $ids)->delete();
            Cache::forget('api:avatars');

            return redirect()
                ->route('admin.avatars.index')
                ->with('msg', 'Removed '.count($ids).' avatars from the library.');
        }

        return redirect()->route('admin.avatars.index');
    }
}
