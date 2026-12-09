<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\GroupSession;
use App\Models\Report;
use App\Models\Skill;
use App\Models\User;
use App\Models\UserSkill;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

// Session page, attendance, materials, reports, reminders, and recommendations.
class SessionFeaturesTest extends TestCase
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

    private function makeSession(User $host, array $overrides = []): GroupSession
    {
        return GroupSession::create($overrides + [
            'skill_id' => $this->python->id, 'host_id' => $host->id, 'topic' => 'Python loops',
            'level' => 'beginner', 'scheduled_at' => now()->addDays(2), 'mode' => 'online',
            'location_or_link' => 'https://meet.example.com/secret', 'max_participants' => 5, 'status' => 'scheduled',
        ]);
    }

    public function test_session_page_hides_link_until_joined(): void
    {
        $mentor = $this->user('student', 'teach', 'advanced');
        $learner = $this->user('student', 'learn');
        $session = $this->makeSession($mentor);

        $this->actingAs($learner)->get("/group-sessions/{$session->id}")
            ->assertOk()->assertSee('Python loops')->assertSee('shown after you join')->assertDontSee('meet.example.com/secret');

        $session->participants()->attach($learner->id);

        $this->actingAs($learner)->get("/group-sessions/{$session->id}")
            ->assertOk()->assertSee('meet.example.com/secret')->assertSee('Report this session');
    }

    public function test_mentor_takes_attendance_on_session_page(): void
    {
        $mentor = $this->user('student', 'teach', 'advanced');
        $here = $this->user('student', 'learn');
        $away = $this->user('student', 'learn');
        $session = $this->makeSession($mentor, ['scheduled_at' => now()->subMinutes(30)]);
        $session->participants()->attach([$here->id, $away->id]);

        $this->actingAs($mentor)->get("/group-sessions/{$session->id}")->assertOk()->assertSee('Save attendance');

        $this->actingAs($mentor)->patch("/group-sessions/{$session->id}/complete", ['attended' => [$here->id]])
            ->assertRedirect("/group-sessions/{$session->id}");

        $this->assertTrue($session->hasAttended($here));
        $this->assertFalse($session->hasAttended($away));

        // Only the attendee is asked to rate.
        $this->assertSame('Rate your mentor', $here->notifications()->first()->data['title']);
        $this->assertSame(0, $away->notifications()->count());

        $this->actingAs($away)->get("/group-sessions/{$session->id}")->assertSee('did not mark you as present');
    }

    public function test_materials_are_shared_and_private(): void
    {
        Storage::fake('local');
        $mentor = $this->user('student', 'teach', 'advanced');
        $learner = $this->user('student', 'learn');
        $outsider = $this->user('student', 'learn');
        $session = $this->makeSession($mentor);
        $session->participants()->attach($learner->id);

        // Only the mentor can add materials.
        $this->actingAs($learner)->post("/group-sessions/{$session->id}/materials", ['title' => 'x', 'link' => 'https://x.com'])->assertForbidden();

        $this->actingAs($mentor)->post("/group-sessions/{$session->id}/materials", [
            'title' => 'Slides',
            'file' => UploadedFile::fake()->create('loops.pdf', 300, 'application/pdf'),
        ])->assertSessionHasNoErrors();

        $material = $session->materials()->first();
        Storage::disk('local')->assertExists($material->file_path);
        $this->assertSame('New session material', $learner->notifications()->first()->data['title']);

        $this->actingAs($learner)->get("/group-sessions/{$session->id}")->assertSee('Slides');
        $this->actingAs($learner)->get("/materials/{$material->id}/file")->assertOk();
        $this->actingAs($outsider)->get("/materials/{$material->id}/file")->assertForbidden();

        // A link-only material also works; needs a link or a file.
        $this->actingAs($mentor)->post("/group-sessions/{$session->id}/materials", ['title' => 'Nothing'])->assertSessionHasErrors(['link', 'file']);
        $this->actingAs($mentor)->post("/group-sessions/{$session->id}/materials", ['title' => 'Repo', 'link' => 'https://github.com/x'])->assertSessionHasNoErrors();
        $this->assertSame(2, $session->materials()->count());

        $this->actingAs($mentor)->delete("/materials/{$material->id}")->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing($material->file_path);
    }

    public function test_students_report_and_admin_handles_it(): void
    {
        $admin = $this->user('admin');
        $mentor = $this->user('student', 'teach', 'advanced');
        $learner = $this->user('student', 'learn');
        $session = $this->makeSession($mentor);

        $this->actingAs($learner)->get("/reports/new?session={$session->id}")->assertOk()->assertSee('Report a session');

        $this->actingAs($learner)->post("/reports?session={$session->id}", ['reason' => 'spam', 'details' => 'short'])
            ->assertSessionHasErrors('details');

        $this->actingAs($learner)->post("/reports?session={$session->id}", ['reason' => 'spam', 'details' => 'This session is fake and the link is spam.'])
            ->assertRedirect("/group-sessions/{$session->id}");

        $report = Report::first();
        $this->assertSame($mentor->id, $report->reported_user_id);
        $this->assertSame('New report', $admin->notifications()->first()->data['title']);

        // Sending the same report again is blocked while it is open.
        $this->actingAs($learner)->post("/reports?session={$session->id}", ['reason' => 'spam', 'details' => 'Reporting the same thing again.'])
            ->assertSessionHasErrors('status');

        // Students cannot report themselves or admins.
        $this->actingAs($learner)->get("/reports/new?user={$learner->id}")->assertForbidden();
        $this->actingAs($learner)->get("/reports/new?user={$admin->id}")->assertForbidden();

        $this->actingAs($admin)->get('/admin/reports')->assertOk()->assertSee('This session is fake');
        $this->actingAs($admin)->get('/admin')->assertSee('1 open report');
        $this->actingAs($admin)->patch("/admin/reports/{$report->id}", ['decision' => 'resolved', 'admin_note' => 'Cancelled it'])
            ->assertSessionHasNoErrors();
        $this->assertSame('resolved', $report->fresh()->status);
        $this->actingAs($learner)->patch("/admin/reports/{$report->id}", ['decision' => 'dismissed'])->assertForbidden();
    }

    public function test_reminders_are_sent_once_for_sessions_within_an_hour(): void
    {
        $mentor = $this->user('student', 'teach', 'advanced');
        $learner = $this->user('student', 'learn');
        $soon = $this->makeSession($mentor, ['topic' => 'Soon', 'scheduled_at' => now()->addMinutes(40)]);
        $soon->participants()->attach($learner->id);
        $later = $this->makeSession($mentor, ['topic' => 'Later', 'scheduled_at' => now()->addHours(5)]);
        $later->participants()->attach($learner->id);

        $this->artisan('skilllink:send-reminders')->assertSuccessful();
        $this->artisan('skilllink:send-reminders')->assertSuccessful(); // second run sends nothing new

        $this->assertSame(1, $learner->notifications()->count());
        $this->assertSame(1, $mentor->notifications()->count());
        $this->assertStringContainsString('"Soon" starts in', $learner->notifications()->first()->data['message']);
        $this->assertNotNull($soon->fresh()->reminder_sent_at);
        $this->assertNull($later->fresh()->reminder_sent_at);

        // The dashboard also shows a "starting soon" banner.
        $this->actingAs($learner)->get('/dashboard')->assertSee('Starting very soon');
    }

    public function test_recommended_sessions_match_skills_and_level(): void
    {
        $mentor = $this->user('student', 'teach', 'advanced');
        $beginner = $this->user('student', 'learn', 'beginner');

        $match = $this->makeSession($mentor, ['topic' => 'Beginner Python', 'level' => 'beginner']);
        $this->makeSession($mentor, ['topic' => 'Advanced Python', 'level' => 'advanced']);   // wrong level
        $this->makeSession($mentor, ['topic' => 'Old Python', 'scheduled_at' => now()->subDay()]); // in the past

        $recommended = GroupSession::recommendedFor($beginner);
        $this->assertSame(['Beginner Python'], $recommended->pluck('topic')->all());

        $this->actingAs($beginner)->get('/dashboard')->assertSee('Recommended for you')->assertSee('Beginner Python')->assertDontSee('Advanced Python');

        // Once joined, it is no longer recommended.
        $match->participants()->attach($beginner->id);
        $this->assertTrue(GroupSession::recommendedFor($beginner)->isEmpty());
    }
}
