<?php

namespace App\Http\Controllers;

use App\Models\SkillSession;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RatingController extends Controller
{
    // Show the rating form.
    public function create(Request $request, SkillSession $skillSession): View|RedirectResponse
    {
        $me = $request->user();

        $this->abortUnlessParticipant($me, $skillSession);

        if ($problem = $this->ratingProblem($skillSession, $me)) {
            return redirect()->route('sessions.index')->withErrors(['status' => $problem]);
        }

        $learningRequest = $skillSession->learningRequest()->with(['learner', 'teacher', 'skill'])->first();

        return view('ratings.create', [
            'skillSession' => $skillSession,
            'learningRequest' => $learningRequest,
            'other' => $this->otherPerson($learningRequest, $me),
            'iAmTeacher' => $learningRequest->teacher_id === $me->id,
        ]);
    }

    // Save the rating.
    public function store(Request $request, SkillSession $skillSession): RedirectResponse
    {
        $me = $request->user();

        $this->abortUnlessParticipant($me, $skillSession);

        if ($problem = $this->ratingProblem($skillSession, $me)) {
            return redirect()->route('sessions.index')->withErrors(['status' => $problem]);
        }

        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:500'],
        ]);

        $other = $this->otherPerson($skillSession->learningRequest, $me);

        try {
            $skillSession->ratings()->create([
                'rater_id' => $me->id,
                'ratee_id' => $other->id,
                'rating' => $data['rating'],
                'comment' => $data['comment'] ?? null,
            ]);
        } catch (UniqueConstraintViolationException) {
            return redirect()->route('sessions.index')
                ->withErrors(['status' => 'You already rated this session.']);
        }

        return redirect()->route('sessions.index')->with('status', 'Thanks for your feedback.');
    }

    // Only the teacher or the learner of the session may rate it.
    private function abortUnlessParticipant(User $me, SkillSession $skillSession): void
    {
        $learningRequest = $skillSession->learningRequest;

        abort_unless(
            in_array($me->id, [$learningRequest->learner_id, $learningRequest->teacher_id]),
            403
        );
    }

    // The other person in the session: the learner if I teach, the teacher if I learn.
    private function otherPerson($learningRequest, User $me): User
    {
        return $learningRequest->teacher_id === $me->id
            ? $learningRequest->learner
            : $learningRequest->teacher;
    }

    // Returns a message if I cannot rate this session, or null if I can.
    private function ratingProblem(SkillSession $skillSession, User $me): ?string
    {
        if ($skillSession->status !== 'completed') {
            return 'You can only rate a session after it is completed.';
        }

        $alreadyRated = $skillSession->ratings()->where('rater_id', $me->id)->exists();

        if ($alreadyRated) {
            return 'You already rated this session.';
        }

        return null;
    }
}