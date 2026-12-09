<?php

namespace App\Http\Controllers;

use App\Models\GroupSession;
use App\Models\LearningRequest;
use App\Models\SkillSession;
use App\Notifications\SkillLinkNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SkillSessionController extends Controller
{
    // List all of my sessions, grouped by status.
    public function index(Request $request): View
    {
        $me = $request->user();

        $sessions = SkillSession::query()
            ->whereHas('learningRequest', function ($query) use ($me) {
                $query->where(function ($group) use ($me) {
                    $group->where('learner_id', $me->id)
                        ->orWhere('teacher_id', $me->id);
                });
            })
            ->with(['learningRequest.learner', 'learningRequest.teacher', 'learningRequest.skill', 'ratings'])
            ->orderBy('scheduled_at')
            ->get();

        // Group sessions I lead as mentor or joined as a participant.
        $groupSessions = GroupSession::query()
            ->where(function ($query) use ($me) {
                $query->where('host_id', $me->id)
                    ->orWhereHas('participants', fn ($p) => $p->whereKey($me->id));
            })
            ->with(['skill.category', 'host', 'ratings'])
            ->withCount('participants')
            ->orderBy('scheduled_at')
            ->get();

        // Group sessions where the mentor marked me present (only those can be rated).
        $attendedIds = $me->joinedGroupSessions()->wherePivot('attended', true)->pluck('group_sessions.id');

        return view('sessions.index', [
            'me' => $me,
            'attendedIds' => $attendedIds,
            'upcoming' => $sessions->where('status', 'scheduled')->values(),
            'completed' => $sessions->where('status', 'completed')->sortByDesc('scheduled_at')->values(),
            'cancelled' => $sessions->where('status', 'cancelled')->sortByDesc('scheduled_at')->values(),
            'groupUpcoming' => $groupSessions->where('status', 'scheduled')->values(),
            'groupCompleted' => $groupSessions->where('status', 'completed')->sortByDesc('scheduled_at')->values(),
            'groupCancelled' => $groupSessions->where('status', 'cancelled')->sortByDesc('scheduled_at')->values(),
        ]);
    }

    // Show the form for scheduling a session on an accepted request.
    public function create(Request $request, LearningRequest $learningRequest): View|RedirectResponse
    {
        $this->abortUnlessParticipant($request, $learningRequest);

        if ($problem = $this->schedulingProblem($learningRequest)) {
            return redirect()->route('requests.index')->withErrors(['status' => $problem]);
        }

        $learningRequest->load(['learner', 'teacher', 'skill']);

        return view('sessions.create', [
            'learningRequest' => $learningRequest,
            'me' => $request->user(),
        ]);
    }

    // Save the session.
    public function store(Request $request, LearningRequest $learningRequest): RedirectResponse
    {
        $this->abortUnlessParticipant($request, $learningRequest);

        if ($problem = $this->schedulingProblem($learningRequest)) {
            return redirect()->route('requests.index')->withErrors(['status' => $problem]);
        }

        $data = $request->validate([
            'topic' => ['required', 'string', 'max:255'],
            'scheduled_at' => ['required', 'date', 'after:now'],
            'mode' => ['required', Rule::in(['online', 'in_person'])],
            'location_or_link' => ['required', 'string', 'max:255'],
        ]);

        // If an earlier session on this request was cancelled, reuse its row.
        SkillSession::updateOrCreate(
            ['learning_request_id' => $learningRequest->id],
            [
                'topic' => $data['topic'],
                'scheduled_at' => $data['scheduled_at'],
                'mode' => $data['mode'],
                'location_or_link' => $data['location_or_link'],
                'status' => 'scheduled',
            ]
        );

        // Tell the other person the session is on the calendar.
        $me = $request->user();
        $other = $me->id === $learningRequest->teacher_id ? $learningRequest->learner : $learningRequest->teacher;
        $other->notify(new SkillLinkNotification(
            'Session scheduled',
            "{$me->name} scheduled \"{$data['topic']}\" for " . \Illuminate\Support\Carbon::parse($data['scheduled_at'])->format('M j, g:i A') . '.',
            route('sessions.index'),
            'calendar',
        ));

        return redirect()->route('sessions.index')->with('status', 'Session scheduled.');
    }

    // Mark a session as completed (only once its scheduled time has arrived).
    public function complete(Request $request, SkillSession $skillSession): RedirectResponse
    {
        $this->abortUnlessParticipant($request, $skillSession->learningRequest);

        if ($skillSession->status !== 'scheduled') {
            return back()->withErrors(['status' => 'Only scheduled sessions can be completed.']);
        }

        if ($skillSession->scheduled_at->isFuture()) {
            return back()->withErrors([
                'status' => 'You can mark a session complete once its scheduled time has arrived.',
            ]);
        }

        $skillSession->update(['status' => 'completed']);

        return back()->with('status', 'Session marked as completed.');
    }

    // Cancel a session that has not happened yet.
    public function cancel(Request $request, SkillSession $skillSession): RedirectResponse
    {
        $this->abortUnlessParticipant($request, $skillSession->learningRequest);

        if ($skillSession->status !== 'scheduled') {
            return back()->withErrors(['status' => 'Only scheduled sessions can be cancelled.']);
        }

        $skillSession->update(['status' => 'cancelled']);

        return back()->with('status', 'Session cancelled.');
    }

    // Only the teacher or the learner of the request may touch its session.
    private function abortUnlessParticipant(Request $request, LearningRequest $learningRequest): void
    {
        abort_unless(
            in_array($request->user()->id, [$learningRequest->learner_id, $learningRequest->teacher_id]),
            403
        );
    }

    // Returns a message if the request cannot be scheduled, or null if it can.
    private function schedulingProblem(LearningRequest $learningRequest): ?string
    {
        if ($learningRequest->status !== 'accepted') {
            return 'Only accepted requests can be scheduled.';
        }

        $existing = $learningRequest->session;

        if ($existing && $existing->status !== 'cancelled') {
            return 'This request already has a session.';
        }

        return null;
    }
}