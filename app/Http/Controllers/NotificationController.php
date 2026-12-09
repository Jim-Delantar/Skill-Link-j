<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

// The bell icon: list, open, and mark notifications as read.
class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        return view('notifications.index', [
            'notifications' => $request->user()->notifications()->paginate(15),
        ]);
    }

    // Mark one as read, then go to the page it is about.
    public function open(Request $request, string $id): RedirectResponse
    {
        $notification = $request->user()->notifications()->findOrFail($id);
        $notification->markAsRead();

        $path = $notification->data['url'] ?? '/dashboard';

        // Only follow paths inside SkillLink (like "/groups/1"), never to another website.
        if (! str_starts_with($path, '/') || str_starts_with($path, '//')) {
            $path = '/dashboard';
        }

        return redirect()->to(url($path));
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return back()->with('status', 'All notifications marked as read.');
    }
}
