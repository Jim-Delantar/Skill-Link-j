<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\GroupSession;
use App\Models\UserSkill;
use Illuminate\Http\Request;
use Illuminate\View\View;

// Study groups: each category (Programming, Graphic Design, ...) is one group.
// Inside a group, members are separated by expertise level.
class StudyGroupController extends Controller
{
    // The order the levels are shown in, highest first.
    public const LEVELS = ['advanced', 'intermediate', 'beginner'];

    // List of all study groups, plus my own group sessions.
    public function index(Request $request): View
    {
        $me = $request->user();

        // Every student's skill entry, so we can count members per group and level.
        $entries = UserSkill::query()
            ->whereHas('user', fn ($query) => $query->where('role', 'student'))
            ->with('skill')
            ->get()
            ->groupBy(fn (UserSkill $entry) => $entry->skill->category_id);

        $upcomingCounts = GroupSession::query()
            ->where('status', 'scheduled')
            ->where('scheduled_at', '>', now())
            ->with('skill')
            ->get()
            ->countBy(fn (GroupSession $session) => $session->skill->category_id);

        $groups = Category::orderBy('name')->withCount('skills')->get()->map(function (Category $category) use ($entries, $upcomingCounts, $me) {
            $groupEntries = $entries->get($category->id, collect());

            $levelCounts = [];
            foreach (self::LEVELS as $level) {
                $levelCounts[$level] = $groupEntries->where('level', $level)->pluck('user_id')->unique()->count();
            }

            return [
                'category' => $category,
                'members' => $groupEntries->pluck('user_id')->unique()->count(),
                'mentors' => $groupEntries->where('type', 'teach')->pluck('user_id')->unique()->count(),
                'levels' => $levelCounts,
                'upcoming' => $upcomingCounts->get($category->id, 0),
                'isMember' => $groupEntries->contains('user_id', $me->id),
            ];
        });

        // My groups first, then the biggest groups.
        $groups = $groups->sortBy([['isMember', 'desc'], ['members', 'desc']])->values();

        // Group sessions I run or joined that are still coming up.
        $mySessions = GroupSession::query()
            ->where('status', 'scheduled')
            ->where(function ($query) use ($me) {
                $query->where('host_id', $me->id)
                    ->orWhereHas('participants', fn ($p) => $p->whereKey($me->id));
            })
            ->with(['skill.category', 'host'])
            ->withCount('participants')
            ->orderBy('scheduled_at')
            ->get();

        // Completed group sessions I attended but have not rated yet.
        $toRate = GroupSession::query()
            ->where('status', 'completed')
            ->whereHas('attendees', fn ($p) => $p->whereKey($me->id))
            ->whereDoesntHave('ratings', fn ($r) => $r->where('rater_id', $me->id))
            ->with(['skill', 'host'])
            ->latest('scheduled_at')
            ->get();

        return view('groups.index', [
            'me' => $me,
            'groups' => $groups,
            'mySessions' => $mySessions,
            'toRate' => $toRate,
        ]);
    }

    // One study group: members separated by level, and its group sessions.
    public function show(Request $request, Category $category): View
    {
        $me = $request->user();
        $skillId = (int) $request->query('skill', 0);

        $category->load(['skills' => fn ($query) => $query->orderBy('name')]);

        // Everyone in this group (optionally only for one skill).
        $entries = UserSkill::query()
            ->whereIn('skill_id', $category->skills->pluck('id'))
            ->when($skillId > 0, fn ($query) => $query->where('skill_id', $skillId))
            ->whereHas('user', fn ($query) => $query->where('role', 'student'))
            ->with(['skill', 'user' => function ($query) {
                $query->withCount(['ratingsReceived', 'credentials as approved_credentials_count' => fn ($q) => $q->where('status', 'approved')])
                    ->withAvg('ratingsReceived', 'rating');
            }])
            ->get();

        // Separate by expertise: level -> list of students with their skills at that level.
        $tiers = [];
        foreach (self::LEVELS as $level) {
            $tiers[$level] = $entries->where('level', $level)
                ->groupBy('user_id')
                ->map(fn ($userEntries) => [
                    'user' => $userEntries->first()->user,
                    'teaches' => $userEntries->where('type', 'teach')->values(),
                    'learns' => $userEntries->where('type', 'learn')->values(),
                ])
                ->sortBy(fn ($row) => $row['user']->name)
                ->values();
        }

        $sessionQuery = GroupSession::query()
            ->whereIn('skill_id', $category->skills->pluck('id'))
            ->when($skillId > 0, fn ($query) => $query->where('skill_id', $skillId))
            ->with(['skill', 'participants', 'host' => function ($query) {
                $query->withCount(['credentials as approved_credentials_count' => fn ($q) => $q->where('status', 'approved')]);
            }])
            ->withCount('participants');

        $upcoming = (clone $sessionQuery)
            ->where('status', 'scheduled')
            ->orderBy('scheduled_at')
            ->get();

        $past = (clone $sessionQuery)
            ->where('status', 'completed')
            ->latest('scheduled_at')
            ->take(5)
            ->get();

        // Skills in this group I can teach, so I can host a session.
        $myTeachSkills = $me->userSkills()
            ->where('type', 'teach')
            ->whereIn('skill_id', $category->skills->pluck('id'))
            ->exists();

        return view('groups.show', [
            'me' => $me,
            'category' => $category,
            'skillId' => $skillId,
            'tiers' => $tiers,
            'memberCount' => $entries->pluck('user_id')->unique()->count(),
            'isMember' => $category->hasMember($me),
            'upcoming' => $upcoming,
            'past' => $past,
            'canHost' => $myTeachSkills,
        ]);
    }
}
