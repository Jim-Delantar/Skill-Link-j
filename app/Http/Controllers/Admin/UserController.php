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
            ->withCount(['teachingSkills', 'learningSkills', 'ratingsReceived'])
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.users.index', [
            'students' => $students,
            'search' => $search,
        ]);
    }

    public function destroy(User $user): RedirectResponse
    {
        // Admin accounts can never be removed from this page.
        abort_if($user->isAdmin(), 403);

        $name = $user->name;
        $user->delete();

        return back()->with('status', "{$name} was removed.");
    }
}
