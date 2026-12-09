<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\GroupSession;
use App\Models\Skill;
use App\Models\User;
use App\Models\UserSkill;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    private Skill $python;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $category = Category::create(['name' => 'Programming']);
        $this->python = Skill::create(['category_id' => $category->id, 'name' => 'Python']);
    }

    private function user(string $role = 'student', ?string $type = null, string $level = 'beginner'): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role])->save();

        if ($type) {
            UserSkill::create(['user_id' => $user->id, 'skill_id' => $this->python->id, 'type' => $type, 'level' => $level]);
        }

        return $user;
    }

    private function makeSession(User $host): GroupSession
    {
        return GroupSession::create([
            'skill_id' => $this->python->id, 'host_id' => $host->id, 'topic' => 'Loops',
            'level' => 'all', 'scheduled_at' => now()->addDay(), 'mode' => 'online',
            'location_or_link' => 'https://meet.example.com/x', 'max_participants' => 5, 'status' => 'scheduled',
        ]);
    }

    public function test_mentor_is_notified_when_a_student_joins(): void
    {
        $mentor = $this->user('student', 'teach', 'advanced');
        $learner = $this->user('student', 'learn');
        $session = $this->makeSession($mentor);

        $this->actingAs($learner)->post("/group-sessions/{$session->id}/join");

        $note = $mentor->notifications()->first();
        $this->assertNotNull($note);
        $this->assertSame('New student joined', $note->data['title']);
        $this->assertSame('/sessions', $note->data['url']);   // only the path is stored
    }

    public function test_participants_are_notified_on_cancel_and_complete(): void
    {
        $mentor = $this->user('student', 'teach', 'advanced');
        $learner = $this->user('student', 'learn');

        $cancelled = $this->makeSession($mentor);
        $cancelled->participants()->attach($learner->id);
        $this->actingAs($mentor)->patch("/group-sessions/{$cancelled->id}/cancel");
        $this->assertSame('Session cancelled', $learner->notifications()->latest()->first()->data['title']);

        $done = $this->makeSession($mentor);
        $done->participants()->attach($learner->id);
        $done->update(['scheduled_at' => now()->subHour()]);
        $this->actingAs($mentor)->patch("/group-sessions/{$done->id}/complete", ['attended' => [$learner->id]]);
        $this->assertTrue($learner->notifications()->get()->contains(fn ($n) => $n->data['title'] === 'Rate your mentor'));
    }

    public function test_admins_and_mentor_are_notified_about_credentials(): void
    {
        $admin = $this->user('admin');
        $mentor = $this->user('student', 'teach', 'advanced');

        $this->actingAs($mentor)->post('/credentials', [
            'skill_id' => $this->python->id, 'type' => 'portfolio', 'title' => 'My repo', 'link' => 'https://github.com/x',
        ]);
        $this->assertSame('Credential to review', $admin->notifications()->first()->data['title']);

        $credential = $mentor->credentials()->first();
        $this->actingAs($admin)->patch("/admin/credentials/{$credential->id}", ['decision' => 'approved']);
        $this->assertSame('You are now verified!', $mentor->notifications()->first()->data['title']);
    }

    public function test_bell_page_open_and_mark_all_read(): void
    {
        $mentor = $this->user('student', 'teach', 'advanced');
        $learner = $this->user('student', 'learn');
        $session = $this->makeSession($mentor);
        $this->actingAs($learner)->post("/group-sessions/{$session->id}/join");

        $this->actingAs($mentor)->get('/dashboard')->assertOk()->assertSee('1 unread');
        $this->actingAs($mentor)->get('/notifications')->assertOk()->assertSee('New student joined');

        $note = $mentor->notifications()->first();
        $this->actingAs($mentor)->get("/notifications/{$note->id}")->assertRedirect(url('/sessions'));
        $this->assertNotNull($note->fresh()->read_at);

        // Someone else cannot open my notification.
        $this->actingAs($learner)->get("/notifications/{$note->id}")->assertNotFound();

        $this->actingAs($learner)->post("/group-sessions/{$session->id}/leave", ['_method' => 'DELETE']);
        $this->actingAs($mentor)->post('/notifications/read-all')->assertSessionHasNoErrors();
        $this->assertSame(0, $mentor->unreadNotifications()->count());
    }
}
