<?php

namespace App\Console\Commands;

use App\Models\GroupSession;
use App\Notifications\SkillLinkNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

// Sends "Your session starts in 1 hour" to the mentor and everyone who joined.
// Runs automatically every 5 minutes while `php artisan schedule:work` is running,
// or once by hand with: php artisan skilllink:send-reminders
class SendSessionReminders extends Command
{
    protected $signature = 'skilllink:send-reminders';

    protected $description = 'Remind mentors and students about group sessions starting within the next hour';

    public function handle(): int
    {
        $sessions = GroupSession::query()
            ->where('status', 'scheduled')
            ->whereNull('reminder_sent_at')
            ->whereBetween('scheduled_at', [now(), now()->addHour()])
            ->with(['host', 'participants'])
            ->get();

        foreach ($sessions as $session) {
            $minutes = max(1, (int) round(now()->diffInMinutes($session->scheduled_at)));

            Notification::send(
                $session->participants->concat([$session->host]),
                new SkillLinkNotification(
                    'Session starts soon',
                    "\"{$session->topic}\" starts in {$minutes} " . ($minutes === 1 ? 'minute' : 'minutes') . ' (' . $session->scheduled_at->format('g:i A') . ').',
                    route('group-sessions.show', $session),
                    'clock',
                )
            );

            // Remember it, so nobody gets the same reminder twice.
            $session->update(['reminder_sent_at' => now()]);
        }

        $this->info("Sent reminders for {$sessions->count()} " . ($sessions->count() === 1 ? 'session' : 'sessions') . '.');

        return self::SUCCESS;
    }
}
