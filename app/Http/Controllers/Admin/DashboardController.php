<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\GroupSession;
use App\Models\LearningRequest;
use App\Models\MentorCredential;
use App\Models\Rating;
use App\Models\Report;
use App\Models\Skill;
use App\Models\SkillSession;
use App\Models\User;
use App\Models\UserSkill;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        // Members of each group (category), counted per expertise level.
        $entries = UserSkill::query()
            ->whereHas('user', fn ($query) => $query->where('role', 'student'))
            ->with('skill')
            ->get()
            ->groupBy(fn (UserSkill $entry) => $entry->skill->category_id);

        $groups = Category::orderBy('name')->get()->map(function (Category $category) use ($entries) {
            $groupEntries = $entries->get($category->id, collect());

            return [
                'category' => $category,
                'members' => $groupEntries->pluck('user_id')->unique()->count(),
                'mentors' => $groupEntries->where('type', 'teach')->pluck('user_id')->unique()->count(),
                'beginner' => $groupEntries->where('level', 'beginner')->pluck('user_id')->unique()->count(),
                'intermediate' => $groupEntries->where('level', 'intermediate')->pluck('user_id')->unique()->count(),
                'advanced' => $groupEntries->where('level', 'advanced')->pluck('user_id')->unique()->count(),
            ];
        })->sortByDesc('members')->values();

        return view('admin.dashboard', [
            'studentCount' => User::where('role', 'student')->count(),
            'categoryCount' => Category::count(),
            'skillCount' => Skill::count(),

            // Group sessions
            'groupSessionCount' => GroupSession::count(),
            'groupUpcomingCount' => GroupSession::where('status', 'scheduled')->where('scheduled_at', '>', now())->count(),
            'groupThisWeekCount' => GroupSession::where('status', 'scheduled')->whereBetween('scheduled_at', [now(), now()->addWeek()])->count(),
            'groupCompletedCount' => GroupSession::where('status', 'completed')->count(),

            // Mentors and ratings
            'verifiedMentorCount' => MentorCredential::where('status', 'approved')->distinct('user_id')->count('user_id'),
            'pendingCredentialCount' => MentorCredential::where('status', 'pending')->count(),
            'openReportCount' => Report::where('status', 'open')->count(),
            'ratingCount' => Rating::count(),
            'averageRating' => Rating::avg('rating'),

            // One-on-one
            'requestCount' => LearningRequest::count(),
            'pendingCount' => LearningRequest::where('status', 'pending')->count(),
            'sessionCount' => SkillSession::count(),

            'groups' => $groups,
            'recentGroupSessions' => GroupSession::with(['skill.category', 'host'])->withCount('participants')->latest()->take(5)->get(),
            'pendingCredentials' => MentorCredential::where('status', 'pending')->with(['user', 'skill'])->latest()->take(4)->get(),
            'recentStudents' => User::where('role', 'student')->latest()->take(5)->get(),
        ]);
    }
}
