<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Concerns\ApiResponses;
use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;

class SettingController extends Controller
{
    use ApiResponses;

    public function index(): JsonResponse
    {
        $settings = Setting::cached();
        unset(
            $settings['blocked_words'],
            $settings['custom_css'],
            $settings['cms_how_to_play_steps'],
            $settings['cms_how_to_play_tips'],
            $settings['cms_how_to_play_faqs'],
            $settings['voice_ice_servers_json'],
        );

        return $this->successResponse([
            'settings' => $settings,
        ]);
    }
}
