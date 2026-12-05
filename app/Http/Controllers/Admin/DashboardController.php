<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\LearningRequest;
use App\Models\Rating;
use App\Models\Skill;
use App\Models\SkillSession;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        return view('admin.dashboard', [
            'studentCount' => User::where('role', 'student')->count(),
            'categoryCount' => Category::count(),
            'skillCount' => Skill::count(),
            'requestCount' => LearningRequest::count(),
            'pendingCount' => LearningRequest::where('status', 'pending')->count(),
            'sessionCount' => SkillSession::count(),
            'completedCount' => SkillSession::where('status', 'completed')->count(),
            'ratingCount' => Rating::count(),
            'recentStudents' => User::where('role', 'student')->latest()->take(5)->get(),
            'recentRequests' => LearningRequest::with(['learner', 'teacher', 'skill'])->latest()->take(5)->get(),
            'popularSkills' => Skill::with('category')
                ->withCount('userSkills')
                ->whereHas('userSkills')
                ->orderByDesc('user_skills_count')
                ->take(5)
                ->get(),
        ]);
    }
}
