<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $students = User::query()
            ->where('role', 'student')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($group) use ($search) {
                    $group->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('course', 'like', "%{$search}%");
                });
            })
            ->withCount(['teachingSkills', 'learningSkills', 'ratingsReceived',
                'credentials as approved_credentials_count' => fn ($query) => $query->where('status', 'approved')])
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.users.index', [
            'students' => $students,
            'search' => $search,
        ]);
    }

    // Everything about one student: skills, credentials, sessions, and ratings.
    public function show(User $user): View
    {
        abort_if($user->isAdmin(), 404);

        $user->loadCount('ratingsReceived')->loadAvg('ratingsReceived', 'rating');

        return view('admin.users.show', [
            'student' => $user,
            'skills' => $user->userSkills()->with('skill.category')->get()->sortBy(fn ($s) => $s->skill->name)->values(),
            'credentials' => $user->credentials()->with('skill')->latest()->get(),
            'hosted' => $user->hostedGroupSessions()->with('skill')->withCount('participants')->latest('scheduled_at')->get(),
            'joined' => $user->joinedGroupSessions()->with(['skill', 'host'])->latest('scheduled_at')->get(),
            'ratings' => $user->ratingsReceived()->with('rater')->latest()->take(10)->get(),
        ]);
    }

    public function destroy(User $user): RedirectResponse
    {
        // Admin accounts can never be removed from this page.
        abort_if($user->isAdmin(), 403);

        $name = $user->name;
        $user->delete();

        // Go to the list (not back), because the student's own page no longer exists.
        return redirect()->route('admin.users.index')->with('status', "{$name} was removed.");
    }
}
