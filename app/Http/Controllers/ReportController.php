<?php

namespace App\Http\Controllers;

use App\Models\GroupSession;
use App\Models\Report;
use App\Models\User;
use App\Notifications\SkillLinkNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

// Students report a group session or another student. Admins review the report.
class ReportController extends Controller
{
    // The form. Opened with ?session=ID or ?user=ID.
    public function create(Request $request): View
    {
        [$session, $user] = $this->target($request);

        return view('reports.create', [
            'session' => $session,
            'reportedUser' => $user,
            'reasons' => Report::REASONS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $me = $request->user();
        [$session, $user] = $this->target($request);

        $data = $request->validate([
            'reason' => ['required', Rule::in(array_keys(Report::REASONS))],
            'details' => ['required', 'string', 'min:10', 'max:1000'],
        ], [
            'details.min' => 'Please explain what happened in at least 10 characters.',
        ]);

        // One open report per person per thing, so the same issue is not sent many times.
        $alreadyOpen = Report::query()
            ->where('reporter_id', $me->id)
            ->where('status', 'open')
            ->where('group_session_id', $session?->id)
            ->where('reported_user_id', $user?->id)
            ->exists();

        if ($alreadyOpen) {
            return redirect($this->backUrl($session, $user))
                ->withErrors(['status' => 'You already reported this. An admin will look at it soon.']);
        }

        Report::create([
            'reporter_id' => $me->id,
            'reported_user_id' => $user?->id,
            'group_session_id' => $session?->id,
            'reason' => $data['reason'],
            'details' => $data['details'],
            'status' => 'open',
        ]);

        $about = $session ? "the session \"{$session->topic}\"" : $user->name;

        Notification::send(User::where('role', 'admin')->get(), new SkillLinkNotification(
            'New report',
            "{$me->name} reported {$about}: " . Report::REASONS[$data['reason']] . '.',
            route('admin.reports.index'),
            'flag',
        ));

        return redirect($this->backUrl($session, $user))
            ->with('status', 'Thanks for reporting. An admin will review it. Your name is only shown to admins.');
    }

    // What is being reported: a session (and its mentor) or a student.
    private function target(Request $request): array
    {
        $me = $request->user();
        $session = $request->integer('session') ? GroupSession::with('host')->findOrFail($request->integer('session')) : null;
        $user = $session?->host ?? ($request->integer('user') ? User::findOrFail($request->integer('user')) : null);

        abort_if(! $session && ! $user, 404);
        abort_if($user && ($user->isAdmin() || $user->id === $me->id), 403, 'You cannot report this account.');

        return [$session, $user];
    }

    private function backUrl(?GroupSession $session, ?User $user): string
    {
        return $session ? route('group-sessions.show', $session) : route('students.show', $user);
    }
}
