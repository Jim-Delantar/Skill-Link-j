<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\UserSkill;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserSkillController extends Controller
{
    // Show the page with the form and the student's two lists.
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('my-skills.index', [
            'categories' => Category::with('skills')->orderBy('name')->get(),
            'teachSkills' => $user->userSkills()
                ->with('skill.category')
                ->where('type', 'teach')
                ->get(),
            'learnSkills' => $user->userSkills()
                ->with('skill.category')
                ->where('type', 'learn')
                ->get(),
        ]);
    }

    // Save a new skill to the student's "teach" or "learn" list.
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'skill_id' => ['required', 'exists:skills,id'],
            'type' => ['required', Rule::in(['teach', 'learn'])],
            'level' => ['required', Rule::in(['beginner', 'intermediate', 'advanced'])],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $alreadyAdded = $request->user()->userSkills()
            ->where('skill_id', $data['skill_id'])
            ->where('type', $data['type'])
            ->exists();

        if ($alreadyAdded) {
            return back()
                ->withErrors(['skill_id' => 'You already added this skill to that list.'])
                ->withInput();
        }

        $request->user()->userSkills()->create($data);

        return back()->with('status', 'Skill added.');
    }

    // Remove a skill, but only if it belongs to the logged-in student.
    public function destroy(Request $request, UserSkill $userSkill): RedirectResponse
    {
        abort_unless($userSkill->user_id === $request->user()->id, 403);

        $userSkill->delete();

        return back()->with('status', 'Skill removed.');
    }
}