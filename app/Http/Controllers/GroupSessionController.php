<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\GroupSession;
use App\Models\User;
use App\Notifications\SkillLinkNotification;
use Illuminate\Support\Facades\Notification;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

// Group study sessions: one mentor teaches many students from the same study group.
class GroupSessionController extends Controller
{
    // Ranking used to compare levels (a mentor must be at least the session's level).
    private const LEVEL_RANK = ['beginner' => 1, 'intermediate' => 2, 'advanced' => 3];

    // Form for hosting a new group session.
    public function create(Request $request, Category $category): View|RedirectResponse
    {
        $teachSkills = $this->myTeachSkills($request->user(), $category);

        if ($teachSkills->isEmpty()) {
            return redirect()->route('groups.show', $category)->withErrors([
                'status' => 'You need to teach at least one skill in this group before you can host a session.',
            ]);
        }

        return view('group-sessions.create', [
            'category' => $category,
            'teachSkills' => $teachSkills,
            'levels' => GroupSession::LEVELS,
        ]);
    }

    // Save the new group session.
    public function store(Request $request, Category $category): RedirectResponse
    {
        $me = $request->user();
        $teachSkills = $this->myTeachSkills($me, $category);

        $data = $request->validate([
            'skill_id' => ['required', Rule::in($teachSkills->pluck('skill_id')->all())],
            'topic' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'level' => ['required', Rule::in(array_keys(GroupSession::LEVELS))],
            'scheduled_at' => ['required', 'date', 'after:now'],
            'mode' => ['required', Rule::in(['online', 'in_person'])],
            'location_or_link' => ['required', 'string', 'max:255'],
            'max_participants' => ['required', 'integer', 'between:2,50'],
        ], [
            'skill_id.in' => 'Pick a skill from this group that you teach.',
        ]);

        // A mentor can only run a session at or below their own level.
        $myLevel = $teachSkills->firstWhere('skill_id', (int) $data['skill_id'])->level;

        if ($data['level'] !== 'all' && self::LEVEL_RANK[$data['level']] > self::LEVEL_RANK[$myLevel]) {
            return back()->withInput()->withErrors([
                'level' => 'Your level for this skill is ' . $myLevel . ', so you can only host sessions up to that level.',
            ]);
        }

        GroupSession::create($data + ['host_id' => $me->id, 'status' => 'scheduled']);

        return redirect()->route('groups.show', $category)->with('status', 'Group session created. Students in this group can now join.');
    }

    // Join a group session.
    public function join(Request $request, GroupSession $groupSession): RedirectResponse
    {
        $me = $request->user();

        if ($problem = $groupSession->joinProblem($me)) {
            return back()->withErrors(['status' => $problem]);
        }

        $groupSession->participants()->attach($me->id);

        // Tell the mentor someone joined.
        $groupSession->host->notify(new SkillLinkNotification(
            'New student joined',
            "{$me->name} joined your session \"{$groupSession->topic}\".",
            route('sessions.index'),
            'users',
        ));

        return back()->with('status', 'You joined "' . $groupSession->topic . '".');
    }

    // Leave a group session before it starts.
    public function leave(Request $request, GroupSession $groupSession): RedirectResponse
    {
        $me = $request->user();

        if (! $groupSession->hasParticipant($me)) {
            return back()->withErrors(['status' => 'You are not in this session.']);
        }

        if ($groupSession->status !== 'scheduled' || $groupSession->scheduled_at->isPast()) {
            return back()->withErrors(['status' => 'You can only leave a session before it starts.']);
        }

        $groupSession->participants()->detach($me->id);

        return back()->with('status', 'You left the session.');
    }

    // One group session: details, who joined, attendance, materials, rating, report.
    public function show(Request $request, GroupSession $groupSession): View
    {
        $me = $request->user();

        $groupSession->load(['skill.category', 'materials', 'participants' => fn ($q) => $q->orderBy('name'), 'host' => function ($query) {
            $query->withCount(['ratingsReceived', 'credentials as approved_credentials_count' => fn ($q) => $q->where('status', 'approved')])
                ->withAvg('ratingsReceived', 'rating');
        }]);

        $isHost = $groupSession->host_id === $me->id;
        $isParticipant = $groupSession->participants->contains('id', $me->id);

        return view('group-sessions.show', [
            'session' => $groupSession,
            'me' => $me,
            'isHost' => $isHost,
            'isParticipant' => $isParticipant,
            'isMember' => $isHost || $isParticipant,
            'joinProblem' => ($isHost || $isParticipant) ? null : $groupSession->joinProblem($me),
            'myRating' => $groupSession->ratings()->where('rater_id', $me->id)->first(),
            'canRate' => $this->ratingProblem($me, $groupSession) === null,
            'ratingCount' => $groupSession->ratings()->count(),
        ]);
    }

    // The mentor marks who showed up and completes the session (once its time has arrived).
    // Only students marked present can rate the mentor, so ratings come from real attendees.
    public function complete(Request $request, GroupSession $groupSession): RedirectResponse
    {
        $this->abortUnlessHost($request->user(), $groupSession);

        if ($groupSession->status !== 'scheduled') {
            return back()->withErrors(['status' => 'Only scheduled sessions can be completed.']);
        }

        if ($groupSession->scheduled_at->isFuture()) {
            return back()->withErrors(['status' => 'You can mark it completed once its scheduled time has arrived.']);
        }

        $data = $request->validate([
            'attended' => ['nullable', 'array'],
            'attended.*' => ['integer'],
        ]);

        $present = collect($data['attended'] ?? [])->map(fn ($id) => (int) $id);

        // Save present / absent for every participant.
        foreach ($groupSession->participants as $participant) {
            $groupSession->participants()->updateExistingPivot($participant->id, [
                'attended' => $present->contains($participant->id),
            ]);
        }

        $groupSession->update(['status' => 'completed']);

        // Ask only the students who attended to rate the mentor.
        Notification::send($groupSession->attendees()->get(), new SkillLinkNotification(
            'Rate your mentor',
            "\"{$groupSession->topic}\" is done. Tell others how {$groupSession->host->name} did.",
            route('group-sessions.show', $groupSession),
            'star',
        ));

        $count = $present->intersect($groupSession->participants->pluck('id'))->count();

        return redirect()->route('group-sessions.show', $groupSession)
            ->with('status', "Session completed. {$count} " . \Illuminate\Support\Str::plural('student', $count) . ' marked present and can now rate you.');
    }

    // The mentor cancels the session.
    public function cancel(Request $request, GroupSession $groupSession): RedirectResponse
    {
        $this->abortUnlessHost($request->user(), $groupSession);

        if ($groupSession->status !== 'scheduled') {
            return back()->withErrors(['status' => 'Only scheduled sessions can be cancelled.']);
        }

        $groupSession->update(['status' => 'cancelled']);

        // Let everyone who joined know.
        Notification::send($groupSession->participants, new SkillLinkNotification(
            'Session cancelled',
            "{$groupSession->host->name} cancelled \"{$groupSession->topic}\" ({$groupSession->scheduled_at->format('M j, g:i A')}).",
            route('sessions.index'),
            'x',
        ));

        return back()->with('status', 'Session cancelled.');
    }

    // Rating form: a participant rates the mentor.
    public function rateForm(Request $request, GroupSession $groupSession): View|RedirectResponse
    {
        if ($problem = $this->ratingProblem($request->user(), $groupSession)) {
            return redirect()->route('group-sessions.show', $groupSession)->withErrors(['status' => $problem]);
        }

        $groupSession->load(['skill', 'host'])->loadCount('participants');

        return view('group-sessions.rate', ['groupSession' => $groupSession]);
    }

    // Save the rating.
    public function rate(Request $request, GroupSession $groupSession): RedirectResponse
    {
        $me = $request->user();

        if ($problem = $this->ratingProblem($me, $groupSession)) {
            return redirect()->route('group-sessions.show', $groupSession)->withErrors(['status' => $problem]);
        }

        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $groupSession->ratings()->create([
                'rater_id' => $me->id,
                'ratee_id' => $groupSession->host_id,
                'rating' => $data['rating'],
                'comment' => $data['comment'] ?? null,
            ]);
        } catch (UniqueConstraintViolationException) {
            return redirect()->route('group-sessions.show', $groupSession)->withErrors(['status' => 'You already rated this session.']);
        }

        return redirect()->route('group-sessions.show', $groupSession)->with('status', 'Thanks for your feedback.');
    }

    // My teach entries for skills in this category.
    private function myTeachSkills(User $me, Category $category)
    {
        return $me->userSkills()
            ->where('type', 'teach')
            ->whereHas('skill', fn ($query) => $query->where('category_id', $category->id))
            ->with('skill')
            ->get()
            ->sortBy(fn ($entry) => $entry->skill->name)
            ->values();
    }

    private function abortUnlessHost(User $me, GroupSession $groupSession): void
    {
        abort_unless($groupSession->host_id === $me->id, 403);
    }

    // Returns why I cannot rate this session, or null if I can.
    private function ratingProblem(User $me, GroupSession $groupSession): ?string
    {
        if (! $groupSession->hasParticipant($me)) {
            return 'Only participants can rate this session.';
        }

        if ($groupSession->status !== 'completed') {
            return 'You can only rate a session after it is completed.';
        }

        if (! $groupSession->hasAttended($me)) {
            return 'Only students the mentor marked as present can rate this session.';
        }

        if ($groupSession->ratings()->where('rater_id', $me->id)->exists()) {
            return 'You already rated this session.';
        }

        return null;
    }
}
