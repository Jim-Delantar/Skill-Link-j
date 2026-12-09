<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\GroupSession;
use App\Models\Skill;
use App\Models\User;
use App\Models\UserSkill;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudyGroupTest extends TestCase
{
    use RefreshDatabase;

    private Category $programming;
    private Skill $python;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $this->programming = Category::create(['name' => 'Programming']);
        $this->python = Skill::create(['category_id' => $this->programming->id, 'name' => 'Python']);
    }

    private function student(array $skills = []): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => 'student'])->save();

        foreach ($skills as [$type, $level]) {
            UserSkill::create(['user_id' => $user->id, 'skill_id' => $this->python->id, 'type' => $type, 'level' => $level]);
        }

        return $user;
    }

    private function makeSession(User $host, array $overrides = []): GroupSession
    {
        return GroupSession::create($overrides + [
            'skill_id' => $this->python->id,
            'host_id' => $host->id,
            'topic' => 'Python basics',
            'level' => 'beginner',
            'scheduled_at' => now()->addDays(2),
            'mode' => 'online',
            'location_or_link' => 'https://meet.example.com/x',
            'max_participants' => 2,
            'status' => 'scheduled',
        ]);
    }

    public function test_group_pages_show_members_by_level(): void
    {
        $mentor = $this->student([['teach', 'advanced']]);
        $learner = $this->student([['learn', 'beginner']]);
        $this->makeSession($mentor);

        $this->actingAs($learner)->get('/groups')
            ->assertOk()
            ->assertSee('Programming Group');

        $this->actingAs($learner)->get('/groups/' . $this->programming->id)
            ->assertOk()
            ->assertSee($mentor->name)
            ->assertSee('Advanced')
            ->assertSee('Python basics')
            ->assertSee('Join session');
    }

    public function test_mentor_can_host_up_to_their_own_level_only(): void
    {
        $mentor = $this->student([['teach', 'intermediate']]);

        $form = [
            'skill_id' => $this->python->id,
            'topic' => 'Loops',
            'scheduled_at' => now()->addDay()->format('Y-m-d H:i'),
            'mode' => 'online',
            'location_or_link' => 'https://meet.example.com/y',
            'max_participants' => 5,
        ];

        $this->actingAs($mentor)->post("/groups/{$this->programming->id}/sessions", $form + ['level' => 'advanced'])
            ->assertSessionHasErrors('level');

        $this->actingAs($mentor)->post("/groups/{$this->programming->id}/sessions", $form + ['level' => 'beginner'])
            ->assertRedirect("/groups/{$this->programming->id}");

        $this->assertDatabaseHas('group_sessions', ['topic' => 'Loops', 'host_id' => $mentor->id]);
    }

    public function test_student_without_teach_skill_cannot_host(): void
    {
        $learner = $this->student([['learn', 'beginner']]);

        $this->actingAs($learner)->get("/groups/{$this->programming->id}/sessions/create")
            ->assertRedirect("/groups/{$this->programming->id}");
    }

    public function test_join_follows_level_and_capacity_rules(): void
    {
        $mentor = $this->student([['teach', 'advanced']]);
        $session = $this->makeSession($mentor);

        $wrongLevel = $this->student([['learn', 'intermediate']]);
        $this->actingAs($wrongLevel)->post("/group-sessions/{$session->id}/join")->assertSessionHasErrors('status');

        $noSkill = $this->student();
        $this->actingAs($noSkill)->post("/group-sessions/{$session->id}/join")->assertSessionHasErrors('status');

        $a = $this->student([['learn', 'beginner']]);
        $b = $this->student([['learn', 'beginner']]);
        $c = $this->student([['learn', 'beginner']]);

        $this->actingAs($a)->post("/group-sessions/{$session->id}/join")->assertSessionHasNoErrors();
        $this->actingAs($b)->post("/group-sessions/{$session->id}/join")->assertSessionHasNoErrors();
        $this->actingAs($c)->post("/group-sessions/{$session->id}/join")->assertSessionHasErrors('status'); // full

        $this->assertSame(2, $session->participants()->count());

        $this->actingAs($a)->delete("/group-sessions/{$session->id}/leave")->assertSessionHasNoErrors();
        $this->assertSame(1, $session->participants()->count());
    }

    public function test_only_host_can_complete_and_participants_rate_host(): void
    {
        $mentor = $this->student([['teach', 'advanced']]);
        $learner = $this->student([['learn', 'beginner']]);
        $absent = $this->student([['learn', 'beginner']]);
        $session = $this->makeSession($mentor);
        $session->participants()->attach([$learner->id, $absent->id]);
        $session->update(['scheduled_at' => now()->subHour()]);

        $this->actingAs($learner)->patch("/group-sessions/{$session->id}/complete")->assertForbidden();
        // Mentor marks only $learner as present.
        $this->actingAs($mentor)->patch("/group-sessions/{$session->id}/complete", ['attended' => [$learner->id]])
            ->assertSessionHasNoErrors();
        $this->assertSame('completed', $session->fresh()->status);

        // The absent student cannot rate.
        $this->actingAs($absent)->get("/group-sessions/{$session->id}/rate")->assertRedirect("/group-sessions/{$session->id}");
        $this->actingAs($absent)->post("/group-sessions/{$session->id}/rate", ['rating' => 1])->assertSessionHasErrors('status');

        $this->actingAs($learner)->get('/groups')->assertSee('Rate your mentors');
        $this->actingAs($learner)->get("/group-sessions/{$session->id}/rate")->assertOk();
        $this->actingAs($learner)->post("/group-sessions/{$session->id}/rate", ['rating' => 5, 'comment' => 'Great'])
            ->assertRedirect("/group-sessions/{$session->id}");

        $this->assertDatabaseHas('ratings', ['group_session_id' => $session->id, 'ratee_id' => $mentor->id, 'rating' => 5]);

        // Rating twice is blocked.
        $this->actingAs($learner)->post("/group-sessions/{$session->id}/rate", ['rating' => 4])
            ->assertSessionHasErrors('status');
    }

    public function test_group_sessions_show_on_dashboard_and_sessions_page(): void
    {
        $mentor = $this->student([['teach', 'advanced']]);
        $learner = $this->student([['learn', 'beginner']]);
        $session = $this->makeSession($mentor, ['topic' => 'Python for beginners']);
        $session->participants()->attach($learner->id);

        $this->actingAs($learner)->get('/dashboard')
            ->assertOk()
            ->assertSee('Python for beginners')
            ->assertSee('Mentor: ' . $mentor->name);

        $this->actingAs($learner)->get('/sessions')
            ->assertOk()
            ->assertSee('Python for beginners')
            ->assertSee('Group');

        $this->actingAs($mentor)->get('/sessions')
            ->assertOk()
            ->assertSee('You are the mentor');
    }

    public function test_dashboard_and_admin_still_work(): void
    {
        $student = $this->student([['learn', 'beginner']]);
        $this->actingAs($student)->get('/dashboard')->assertOk()->assertSee('Study groups');

        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $this->actingAs($admin)->get('/groups')->assertRedirect(route('admin.dashboard'));
    }
}
