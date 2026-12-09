<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StudentController extends Controller
{
    public function show(Request $request, User $user): View
    {
        // Only student profiles are public. Admin accounts are not.
        abort_unless($user->role === 'student', 404);

        $me = $request->user();

        $user->loadCount('ratingsReceived');
        $user->loadAvg('ratingsReceived', 'rating');

        $teachSkills = $user->userSkills()
            ->with('skill.category')
            ->where('type', 'teach')
            ->get();

        $learnSkills = $user->userSkills()
            ->with('skill.category')
            ->where('type', 'learn')
            ->get();

        // Skills I already have a pending request for with this student.
        $pendingSkillIds = $me->sentRequests()
            ->where('teacher_id', $user->id)
            ->where('status', 'pending')
            ->pluck('skill_id');

        $requestableSkills = $teachSkills->whereNotIn('skill_id', $pendingSkillIds)->values();

        $canRequest = $me->role === 'student' && $me->id !== $user->id;

        // Proof the admin approved, shown so learners can trust this mentor.
        $approvedCredentials = $user->credentials()
            ->where('status', 'approved')
            ->with('skill')
            ->latest('reviewed_at')
            ->get();

        $reviews = $user->ratingsReceived()
            ->with('rater')
            ->latest()
            ->take(5)
            ->get();

        return view('students.show', [
            'student' => $user,
            'teachSkills' => $teachSkills,
            'learnSkills' => $learnSkills,
            'requestableSkills' => $requestableSkills,
            'pendingSkillIds' => $pendingSkillIds,
            'canRequest' => $canRequest,
            'reviews' => $reviews,
            'approvedCredentials' => $approvedCredentials,
        ]);
    }
}