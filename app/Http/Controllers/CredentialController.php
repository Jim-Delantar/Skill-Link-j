<?php

namespace App\Http\Controllers;

use App\Models\MentorCredential;
use App\Models\User;
use App\Notifications\SkillLinkNotification;
use Illuminate\Support\Facades\Notification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

// Students prove they really know a skill they teach. An admin then approves or rejects it.
class CredentialController extends Controller
{
    // My credentials page: the form plus everything I submitted.
    public function index(Request $request): View
    {
        $me = $request->user();

        $teachSkills = $me->userSkills()
            ->where('type', 'teach')
            ->with('skill.category')
            ->get()
            ->sortBy(fn ($entry) => $entry->skill->name)
            ->values();

        $credentials = $me->credentials()->with('skill')->latest()->get();

        return view('credentials.index', [
            'teachSkills' => $teachSkills,
            'credentials' => $credentials,
            'types' => MentorCredential::TYPES,
        ]);
    }

    // Submit a new credential for review.
    public function store(Request $request): RedirectResponse
    {
        $me = $request->user();
        $teachSkillIds = $me->userSkills()->where('type', 'teach')->pluck('skill_id')->all();

        $data = $request->validate([
            'skill_id' => ['required', Rule::in($teachSkillIds)],
            'type' => ['required', Rule::in(array_keys(MentorCredential::TYPES))],
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'link' => ['nullable', 'url', 'max:255', 'required_without:file'],
            'file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096', 'required_without:link'],
        ], [
            'skill_id.in' => 'Pick one of the skills you teach. Add it in My Skills first if it is missing.',
            'link.required_without' => 'Add a link or upload a file as proof.',
            'file.required_without' => 'Add a link or upload a file as proof.',
            'file.max' => 'The file must be 4 MB or smaller.',
        ]);

        // Files go to the private disk (storage/app/private), so only allowed people can open them.
        $path = $request->hasFile('file')
            ? $request->file('file')->store('credentials', 'local')
            : null;

        $credential = $me->credentials()->create([
            'skill_id' => $data['skill_id'],
            'type' => $data['type'],
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'link' => $data['link'] ?? null,
            'file_path' => $path,
            'status' => 'pending',
        ]);

        // Tell the admins there is something to review.
        Notification::send(User::where('role', 'admin')->get(), new SkillLinkNotification(
            'Credential to review',
            "{$me->name} sent proof for {$credential->skill->name}: \"{$credential->title}\".",
            route('admin.credentials.index'),
            'badge-check',
        ));

        return back()->with('status', 'Credential submitted. An admin will review it soon.');
    }

    // Remove one of my credentials (and its file).
    public function destroy(Request $request, MentorCredential $credential): RedirectResponse
    {
        abort_unless($credential->user_id === $request->user()->id, 403);

        if ($credential->file_path) {
            Storage::disk('local')->delete($credential->file_path);
        }

        $credential->delete();

        return back()->with('status', 'Credential removed.');
    }

    // Show the uploaded file. Owner and admins can always see it; others only once it is approved.
    public function file(Request $request, MentorCredential $credential): StreamedResponse
    {
        $me = $request->user();

        $allowed = $credential->user_id === $me->id
            || $me->isAdmin()
            || $credential->status === 'approved';

        abort_unless($allowed && $credential->file_path && Storage::disk('local')->exists($credential->file_path), 404);

        return Storage::disk('local')->response($credential->file_path);
    }
}
