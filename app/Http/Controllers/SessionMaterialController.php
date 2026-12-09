<?php

namespace App\Http\Controllers;

use App\Models\GroupSession;
use App\Models\SessionMaterial;
use App\Notifications\SkillLinkNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

// Mentors share slides, notes, or links so learners can review after a session.
class SessionMaterialController extends Controller
{
    public function store(Request $request, GroupSession $groupSession): RedirectResponse
    {
        abort_unless($groupSession->host_id === $request->user()->id, 403);

        if ($groupSession->status === 'cancelled') {
            return back()->withErrors(['status' => 'You cannot add materials to a cancelled session.']);
        }

        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'link' => ['nullable', 'url', 'max:255', 'required_without:file'],
            'file' => ['nullable', 'file', 'max:10240', 'required_without:link',
                'mimes:pdf,ppt,pptx,doc,docx,xls,xlsx,txt,zip,jpg,jpeg,png'],
        ], [
            'link.required_without' => 'Add a link or upload a file.',
            'file.required_without' => 'Add a link or upload a file.',
            'file.max' => 'The file must be 10 MB or smaller.',
        ]);

        // Keep the original file name so learners know what they are downloading.
        $path = null;
        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $name = preg_replace('/[^A-Za-z0-9._-]+/', '-', $file->getClientOriginalName());
            $path = $file->storeAs("materials/{$groupSession->id}", time() . '-' . $name, 'local');
        }

        $groupSession->materials()->create([
            'title' => $data['title'],
            'link' => $data['link'] ?? null,
            'file_path' => $path,
        ]);

        // Let everyone who joined know there is something to review.
        Notification::send($groupSession->participants, new SkillLinkNotification(
            'New session material',
            "{$groupSession->host->name} shared \"{$data['title']}\" for \"{$groupSession->topic}\".",
            route('group-sessions.show', $groupSession),
            'document',
        ));

        return back()->with('status', 'Material shared with everyone who joined.');
    }

    public function destroy(Request $request, SessionMaterial $material): RedirectResponse
    {
        abort_unless($material->groupSession->host_id === $request->user()->id, 403);

        if ($material->file_path) {
            Storage::disk('local')->delete($material->file_path);
        }

        $material->delete();

        return back()->with('status', 'Material removed.');
    }

    // Download a material file: only the mentor, the students who joined, and admins.
    public function file(Request $request, SessionMaterial $material): StreamedResponse
    {
        $me = $request->user();
        $session = $material->groupSession;

        abort_unless($me->isAdmin() || $session->isMember($me), 403);
        abort_unless($material->file_path && Storage::disk('local')->exists($material->file_path), 404);

        return Storage::disk('local')->download($material->file_path, $material->fileName());
    }
}
