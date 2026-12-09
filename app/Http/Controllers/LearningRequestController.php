<?php

namespace App\Http\Controllers;

use App\Models\LearningRequest;
use App\Models\User;
use App\Notifications\SkillLinkNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LearningRequestController extends Controller
{
    // Show requests I received (as a teacher) and requests I sent (as a learner).
    public function index(Request $request): View
    {
        $me = $request->user();

        return view('requests.index', [
            'received' => $me->receivedRequests()
                ->with(['learner', 'skill', 'session'])
                ->latest()
                ->get(),
            'sent' => $me->sentRequests()
                ->with(['teacher', 'skill', 'session'])
                ->latest()
                ->get(),
        ]);
    }

    // Send a learning request to a student.
    public function store(Request $request, User $user): RedirectResponse
    {
        $me = $request->user();

        abort_unless($me->role === 'student' && $user->role === 'student', 403);

        if ($me->id === $user->id) {
            return back()->withErrors(['skill_id' => 'You cannot send a request to yourself.']);
        }

        $data = $request->validate([
            'skill_id' => ['required', 'exists:skills,id'],
            'message' => ['nullable', 'string', 'max:500'],
        ]);

        // The student must really teach that skill.
        $teachesIt = $user->userSkills()
            ->where('type', 'teach')
            ->where('skill_id', $data['skill_id'])
            ->exists();

        if (! $teachesIt) {
            return back()
                ->withErrors(['skill_id' => 'This student does not teach that skill.'])
                ->withInput();
        }

        // No second pending request for the same skill.
        $alreadyPending = $me->sentRequests()
            ->where('teacher_id', $user->id)
            ->where('skill_id', $data['skill_id'])
            ->where('status', 'pending')
            ->exists();

        if ($alreadyPending) {
            return back()
                ->withErrors(['skill_id' => 'You already have a pending request for this skill.'])
                ->withInput();
        }

        $newRequest = $me->sentRequests()->create([
            'teacher_id' => $user->id,
            'skill_id' => $data['skill_id'],
            'message' => $data['message'] ?? null,
            'status' => 'pending',
        ]);

        $user->notify(new SkillLinkNotification(
            'New learning request',
            "{$me->name} wants to learn {$newRequest->skill->name} from you.",
            route('requests.index'),
            'inbox',
        ));

        return back()->with('status', 'Request sent to ' . $user->name . '.');
    }

    // The teacher accepts or declines a pending request.
    public function respond(Request $request, LearningRequest $learningRequest): RedirectResponse
    {
        abort_unless($learningRequest->teacher_id === $request->user()->id, 403);

        $data = $request->validate([
            'status' => ['required', Rule::in(['accepted', 'declined'])],
        ]);

        if ($learningRequest->status !== 'pending') {
            return back()->withErrors(['status' => 'This request was already answered or cancelled.']);
        }

        $learningRequest->update(['status' => $data['status']]);

        $learningRequest->learner->notify(new SkillLinkNotification(
            $data['status'] === 'accepted' ? 'Request accepted' : 'Request declined',
            $request->user()->name . ' ' . $data['status'] . ' your request to learn ' . $learningRequest->skill->name . '.',
            route('requests.index'),
            $data['status'] === 'accepted' ? 'check' : 'x',
        ));

        return back()->with('status', 'Request ' . $data['status'] . '.');
    }

    // The learner cancels their own pending request.
    public function cancel(Request $request, LearningRequest $learningRequest): RedirectResponse
    {
        abort_unless($learningRequest->learner_id === $request->user()->id, 403);

        if ($learningRequest->status !== 'pending') {
            return back()->withErrors(['status' => 'Only pending requests can be cancelled.']);
        }

        $learningRequest->update(['status' => 'cancelled']);

        return back()->with('status', 'Request cancelled.');
    }
}