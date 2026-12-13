<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\View\View;

class FeedbackController extends Controller
{
    public function create(): View
    {
        return view('feedback', [
            'settings' => Setting::cached(),
        ]);
    }
}
