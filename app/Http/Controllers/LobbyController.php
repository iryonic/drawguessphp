<?php

namespace App\Http\Controllers;

use App\Models\CmsPage;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LobbyController extends Controller
{
    public function index(Request $request): View
    {
        return view('lobby', [
            'is_mobile' => $this->isMobile($request),
            'settings' => Setting::cached(),
            'footer_pages' => CmsPage::publishedFooterLinks(),
        ]);
    }

    public function howToPlay(): View
    {
        return view('how_to_play', [
            'settings' => Setting::cached(),
            'steps' => Setting::cmsList('cms_how_to_play_steps', Setting::defaultHowToPlaySteps()),
            'tips' => Setting::cmsList('cms_how_to_play_tips', Setting::defaultHowToPlayTips()),
            'faqs' => Setting::cmsList('cms_how_to_play_faqs', Setting::defaultHowToPlayFaqs()),
            'footer_pages' => CmsPage::publishedFooterLinks(),
        ]);
    }

    private function isMobile(Request $request): bool
    {
        return (bool) preg_match(
            '/Mobile|Android|BlackBerry|iPhone|iPad|iPod/',
            (string) $request->userAgent(),
        );
    }
}
