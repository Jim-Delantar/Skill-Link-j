<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Rating;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

// Admins review ratings, remove offensive comments, and see mentors who need follow-up.
class RatingController extends Controller
{
    // A mentor is flagged when their average is below this, after enough ratings.
    public const LOW_AVERAGE = 2.5;

    public function index(Request $request): View
    {
        $filter = $request->query('filter', 'all');
        $filter = in_array($filter, ['all', 'low', 'comments'], true) ? $filter : 'all';

        $ratings = Rating::query()
            ->when($filter === 'low', fn ($query) => $query->where('rating', '<=', 2))
            ->when($filter === 'comments', fn ($query) => $query->whereNotNull('comment'))
            ->with(['rater', 'ratee', 'groupSession.skill', 'session.learningRequest.skill'])
            ->latest()
            ->paginate(15)
            ->withQueryString();

        // Mentors with enough ratings and a low average.
        // Filtered in PHP so it works the same on SQLite and PostgreSQL.
        $lowRated = User::query()
            ->where('role', 'student')
            ->whereHas('ratingsReceived')
            ->withCount('ratingsReceived')
            ->withAvg('ratingsReceived', 'rating')
            ->get()
            ->filter(fn (User $user) => $user->ratings_received_count >= User::MIN_RATINGS_TO_SHOW
                && $user->ratings_received_avg_rating < self::LOW_AVERAGE)
            ->sortBy('ratings_received_avg_rating')
            ->values();

        return view('admin.ratings.index', [
            'ratings' => $ratings,
            'filter' => $filter,
            'lowRated' => $lowRated,
            'totalRatings' => Rating::count(),
            'averageRating' => Rating::avg('rating'),
        ]);
    }

    // Hide an offensive comment but keep the star rating.
    public function removeComment(Rating $rating): RedirectResponse
    {
        $rating->update(['comment' => null]);

        return back()->with('status', 'The comment was removed. The star rating was kept.');
    }

    // Delete a rating completely (for example, a fake or spam rating).
    public function destroy(Rating $rating): RedirectResponse
    {
        $rating->delete();

        return back()->with('status', 'The rating was deleted.');
    }
}
