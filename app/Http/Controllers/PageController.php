<?php

namespace App\Http\Controllers;

use App\Models\CmsPage;
use App\Models\Setting;
use Illuminate\View\View;

class PageController extends Controller
{
    public function show(string $slug): View
    {
        $page = CmsPage::query()
            ->where('slug', $slug)
            ->where('is_published', true)
            ->firstOrFail();

        return view('page', [
            'page' => $page,
            'settings' => Setting::cached(),
            'footer_pages' => CmsPage::publishedFooterLinks(),
        ]);
    }
}
