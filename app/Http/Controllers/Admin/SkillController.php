<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\LearningRequest;
use App\Models\Skill;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SkillController extends Controller
{
    public function index(): View
    {
        $categories = Category::with(['skills' => function ($query) {
            $query->withCount('userSkills')->orderBy('name');
        }])->orderBy('name')->get();

        return view('admin.skills.index', ['categories' => $categories]);
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $data = $request->validate(
            ['category_name' => ['required', 'string', 'max:100', 'unique:categories,name']],
            [],
            ['category_name' => 'category name'],
        );

        Category::create(['name' => $data['category_name']]);

        return back()->with('status', 'Category added.');
    }

    public function destroyCategory(Category $category): RedirectResponse
    {
        if ($category->skills()->exists()) {
            return back()->withErrors(['status' => "Delete the skills inside \"{$category->name}\" first."]);
        }

        $category->delete();

        return back()->with('status', 'Category deleted.');
    }

    public function storeSkill(Request $request): RedirectResponse
    {
        $data = $request->validate(
            [
                'category_id' => ['required', 'exists:categories,id'],
                'skill_name' => [
                    'required', 'string', 'max:100',
                    Rule::unique('skills', 'name')->where('category_id', $request->input('category_id')),
                ],
            ],
            [],
            ['category_id' => 'category', 'skill_name' => 'skill name'],
        );

        Skill::create([
            'category_id' => $data['category_id'],
            'name' => $data['skill_name'],
        ]);

        return back()->with('status', 'Skill added.');
    }

    public function destroySkill(Skill $skill): RedirectResponse
    {
        // Deleting a skill that students use would also wipe their requests and sessions.
        $inUse = $skill->userSkills()->exists()
            || LearningRequest::where('skill_id', $skill->id)->exists();

        if ($inUse) {
            return back()->withErrors(['status' => "\"{$skill->name}\" is in use by students, so it can't be deleted."]);
        }

        $skill->delete();

        return back()->with('status', 'Skill deleted.');
    }
}
