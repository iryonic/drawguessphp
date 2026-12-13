<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Feedback;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FeedbackController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $ratingFilter = (string) $request->query('rating', '');

        $query = Feedback::query()->with('player.room:id,room_code');

        if ($search !== '') {
            $query->where(static function ($q) use ($search): void {
                $q->where('username', 'like', '%'.$search.'%')
                    ->orWhere('message', 'like', '%'.$search.'%');
            });
        }

        if ($ratingFilter === 'low') {
            $query->where('rating', '<=', 2);
        } elseif (in_array($ratingFilter, ['3', '4', '5'], true)) {
            $query->where('rating', (int) $ratingFilter);
        }

        $feedbacks = $query->orderByDesc('created_at')->paginate(18)->withQueryString();
        $total = Feedback::query()->count();
        $avgRating = $total > 0 ? (float) (Feedback::query()->avg('rating') ?? 0) : 0.0;

        return view('admin.feedbacks', [
            'feedbacks' => $feedbacks,
            'total' => $total,
            'avg_rating' => $avgRating,
            'search' => $search,
            'rating_filter' => $ratingFilter,
        ]);
    }

    public function destroy(Feedback $feedback): RedirectResponse
    {
        $feedback->delete();

        return redirect()
            ->route('admin.feedbacks.index')
            ->with('msg', 'Feedback entry deleted.');
    }
}
