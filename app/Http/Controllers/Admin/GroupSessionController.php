<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\GroupSession;
use App\Notifications\SkillLinkNotification;
use Illuminate\Support\Facades\Notification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

// Admins watch every group session and can cancel ones that break the rules.
class GroupSessionController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status', 'all');
        $status = in_array($status, ['scheduled', 'completed', 'cancelled', 'all'], true) ? $status : 'all';
        $categoryId = (int) $request->query('group', 0);
        $search = trim((string) $request->query('q', ''));

        $sessions = GroupSession::query()
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->when($categoryId > 0, fn ($query) => $query->whereHas('skill', fn ($s) => $s->where('category_id', $categoryId)))
            ->when($search !== '', function ($query) use ($search) {
                $term = '%' . mb_strtolower($search) . '%';
                $query->where(function ($q) use ($term) {
                    $q->whereRaw('LOWER(topic) LIKE ?', [$term])
                        ->orWhereHas('host', fn ($h) => $h->whereRaw('LOWER(name) LIKE ?', [$term]));
                });
            })
            ->with(['skill.category', 'host', 'participants'])
            ->withCount('participants')
            ->withAvg('ratings', 'rating')
            ->orderByRaw("CASE WHEN status = 'scheduled' THEN 0 ELSE 1 END")
            ->orderBy('scheduled_at', 'desc')
            ->paginate(10)
            ->withQueryString();

        $counts = GroupSession::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('admin.group-sessions.index', [
            'sessions' => $sessions,
            'status' => $status,
            'categoryId' => $categoryId,
            'search' => $search,
            'counts' => $counts,
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    // Cancel a scheduled session (fake, spam, wrong link, inappropriate topic...).
    public function cancel(GroupSession $groupSession): RedirectResponse
    {
        if ($groupSession->status !== 'scheduled') {
            return back()->withErrors(['status' => 'Only scheduled sessions can be cancelled.']);
        }

        $groupSession->update(['status' => 'cancelled']);

        // The mentor and every participant are told an admin cancelled it.
        Notification::send(
            $groupSession->participants->concat([$groupSession->host]),
            new SkillLinkNotification(
                'Session cancelled by admin',
                "\"{$groupSession->topic}\" was cancelled by a SkillLink admin because it did not follow the rules.",
                route('sessions.index'),
                'x',
            )
        );

        return back()->with('status', "\"{$groupSession->topic}\" was cancelled.");
    }
}
