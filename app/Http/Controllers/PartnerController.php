<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PartnerController extends Controller
{
    public function index(Request $request): View
    {
        $me = $request->user();

        // The skill ids I want to learn, and the skill ids I can teach.
        $myLearnIds = $me->userSkills()->where('type', 'learn')->pluck('skill_id');
        $myTeachIds = $me->userSkills()->where('type', 'teach')->pluck('skill_id');

        // ---------- Part 1: suggested matches ----------
        $students = User::query()
            ->where('role', 'student')
            ->where('id', '!=', $me->id)
            ->with('userSkills.skill')
            ->withCount(['ratingsReceived', 'credentials as approved_credentials_count' => fn ($q) => $q->where('status', 'approved')])
            ->withAvg('ratingsReceived', 'rating')
            ->get();

        $matches = $students->map(function (User $student) use ($myLearnIds, $myTeachIds) {
            // Skills they teach that I want to learn.
            $theyTeach = $student->userSkills
                ->where('type', 'teach')
                ->whereIn('skill_id', $myLearnIds)
                ->values();

            // Skills they want to learn that I can teach.
            $theyWant = $student->userSkills
                ->where('type', 'learn')
                ->whereIn('skill_id', $myTeachIds)
                ->values();

            if ($theyTeach->isEmpty() && $theyWant->isEmpty()) {
                return null;
            }

            $twoWay = $theyTeach->isNotEmpty() && $theyWant->isNotEmpty();

            // 10 points per matching skill, plus 20 if the match works both ways.
            $score = ($theyTeach->count() + $theyWant->count()) * 10;
            if ($twoWay) {
                $score += 20;
            }

            // Small booster for good ratings, only once they have enough ratings.
            if ($student->ratings_received_count >= User::MIN_RATINGS_TO_SHOW) {
                $score += (int) round($student->ratings_received_avg_rating);
            }

            $badge = $twoWay
                ? 'Two-way match'
                : ($theyTeach->isNotEmpty() ? 'Can teach you' : 'Wants to learn from you');

            return [
                'student' => $student,
                'they_teach' => $theyTeach,
                'they_want' => $theyWant,
                'badge' => $badge,
                'score' => $score,
            ];
        })->filter()->sortByDesc('score')->values();

        // ---------- Part 2: search ----------
        $search = trim((string) $request->query('q', ''));
        $categoryId = (int) $request->query('category', 0);

        $results = null;

        if ($search !== '' || $categoryId > 0) {
            $results = User::query()
                ->where('role', 'student')
                ->where('id', '!=', $me->id)
                ->whereHas('userSkills', function ($query) use ($search, $categoryId) {
                    $query->where('type', 'teach')
                        ->whereHas('skill', function ($skillQuery) use ($search, $categoryId) {
                            if ($search !== '') {
                                // LOWER() + LIKE works on both SQLite and PostgreSQL (ilike is PostgreSQL only).
                                $skillQuery->whereRaw('LOWER(name) LIKE ?', ['%' . mb_strtolower($search) . '%']);
                            }
                            if ($categoryId > 0) {
                                $skillQuery->where('category_id', $categoryId);
                            }
                        });
                })
                ->with(['userSkills' => function ($query) {
                    $query->where('type', 'teach')->with('skill');
                }])
                ->withCount(['ratingsReceived', 'credentials as approved_credentials_count' => fn ($q) => $q->where('status', 'approved')])
                ->withAvg('ratingsReceived', 'rating')
                ->get();
        }

        return view('find-partners.index', [
            'matches' => $matches,
            'results' => $results,
            'search' => $search,
            'categoryId' => $categoryId,
            'categories' => Category::orderBy('name')->get(),
            'hasSkills' => $myLearnIds->isNotEmpty() || $myTeachIds->isNotEmpty(),
        ]);
    }
}