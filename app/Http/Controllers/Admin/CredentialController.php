<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MentorCredential;
use App\Notifications\SkillLinkNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

// Admins check the proof mentors submit and approve or reject it.
class CredentialController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status', 'pending');
        $status = in_array($status, ['pending', 'approved', 'rejected', 'all'], true) ? $status : 'pending';

        $credentials = MentorCredential::query()
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->with(['user', 'skill.category', 'reviewer'])
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $counts = MentorCredential::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('admin.credentials.index', [
            'credentials' => $credentials,
            'status' => $status,
            'counts' => $counts,
        ]);
    }

    // Approve or reject. Rejecting needs a short reason so the student knows what to fix.
    public function review(Request $request, MentorCredential $credential): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'rejected'])],
            'admin_note' => ['nullable', 'string', 'max:500', 'required_if:decision,rejected'],
        ], [
            'admin_note.required_if' => 'Write a short reason so the student knows what to fix.',
        ]);

        $credential->update([
            'status' => $data['decision'],
            'admin_note' => $data['admin_note'] ?? null,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        $verb = $data['decision'] === 'approved' ? 'approved' : 'rejected';

        $credential->user->notify(new SkillLinkNotification(
            $verb === 'approved' ? 'You are now verified!' : 'Credential not approved',
            $verb === 'approved'
                ? "Your proof for {$credential->skill->name} was approved. You now have a Verified badge."
                : "Your proof for {$credential->skill->name} was not approved: {$credential->admin_note}",
            route('credentials.index'),
            $verb === 'approved' ? 'badge-check' : 'x',
        ));

        return back()->with('status', "{$credential->user->name}'s credential was {$verb}.");
    }
}
