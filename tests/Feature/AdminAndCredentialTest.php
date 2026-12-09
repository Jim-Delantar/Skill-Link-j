<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\GroupSession;
use App\Models\MentorCredential;
use App\Models\Rating;
use App\Models\Skill;
use App\Models\User;
use App\Models\UserSkill;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminAndCredentialTest extends TestCase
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

    private function user(string $role = 'student', bool $teachesPython = false): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role])->save();

        if ($teachesPython) {
            UserSkill::create(['user_id' => $user->id, 'skill_id' => $this->python->id, 'type' => 'teach', 'level' => 'advanced']);
        }

        return $user;
    }

    private function groupSession(User $host, array $overrides = []): GroupSession
    {
        return GroupSession::create($overrides + [
            'skill_id' => $this->python->id,
            'host_id' => $host->id,
            'topic' => 'Python basics',
            'level' => 'all',
            'scheduled_at' => now()->addDay(),
            'mode' => 'online',
            'location_or_link' => 'https://meet.example.com/a',
            'max_participants' => 10,
            'status' => 'scheduled',
        ]);
    }

    public function test_mentor_submits_credential_with_file_and_admin_approves_it(): void
    {
        Storage::fake('local');
        $mentor = $this->user('student', true);
        $admin = $this->user('admin');

        $this->actingAs($mentor)->get('/credentials')->assertOk()->assertSee('Submit proof');

        $this->actingAs($mentor)->post('/credentials', [
            'skill_id' => $this->python->id,
            'type' => 'certificate',
            'title' => 'Python certificate',
            'file' => UploadedFile::fake()->create('cert.pdf', 200, 'application/pdf'),
        ])->assertSessionHasNoErrors();

        $credential = MentorCredential::first();
        $this->assertSame('pending', $credential->status);
        Storage::disk('local')->assertExists($credential->file_path);
        $this->assertFalse($mentor->isVerifiedMentor());

        // Another student cannot open the file while it is pending.
        $other = $this->user();
        $this->actingAs($other)->get("/credentials/{$credential->id}/file")->assertNotFound();

        // Admin sees it and approves it.
        $this->actingAs($admin)->get('/admin/credentials')->assertOk()->assertSee('Python certificate');
        $this->actingAs($admin)->get("/credentials/{$credential->id}/file")->assertOk();
        $this->actingAs($admin)->patch("/admin/credentials/{$credential->id}", ['decision' => 'approved'])->assertSessionHasNoErrors();

        $this->assertTrue($mentor->fresh()->isVerifiedMentor());
        $this->actingAs($other)->get("/credentials/{$credential->id}/file")->assertOk();
        $this->actingAs($other)->get("/students/{$mentor->id}")->assertOk()->assertSee('Verified proof of skill');
    }

    public function test_credential_needs_proof_and_a_skill_the_mentor_teaches(): void
    {
        $mentor = $this->user('student', true);
        $otherSkill = Skill::create(['category_id' => $this->python->category_id, 'name' => 'Java']);

        $this->actingAs($mentor)->post('/credentials', [
            'skill_id' => $this->python->id, 'type' => 'other', 'title' => 'No proof',
        ])->assertSessionHasErrors(['link', 'file']);

        $this->actingAs($mentor)->post('/credentials', [
            'skill_id' => $otherSkill->id, 'type' => 'other', 'title' => 'Wrong skill', 'link' => 'https://example.com',
        ])->assertSessionHasErrors('skill_id');
    }

    public function test_rejecting_needs_a_reason_and_students_cannot_review(): void
    {
        $mentor = $this->user('student', true);
        $admin = $this->user('admin');
        $credential = $mentor->credentials()->create([
            'skill_id' => $this->python->id, 'type' => 'portfolio', 'title' => 'Repo', 'link' => 'https://github.com/x', 'status' => 'pending',
        ]);

        $this->actingAs($mentor)->patch("/admin/credentials/{$credential->id}", ['decision' => 'approved'])->assertForbidden();

        $this->actingAs($admin)->patch("/admin/credentials/{$credential->id}", ['decision' => 'rejected'])
            ->assertSessionHasErrors('admin_note');

        $this->actingAs($admin)->patch("/admin/credentials/{$credential->id}", ['decision' => 'rejected', 'admin_note' => 'Link is broken'])
            ->assertSessionHasNoErrors();

        $this->assertSame('rejected', $credential->fresh()->status);
        $this->actingAs($mentor)->get('/credentials')->assertSee('Link is broken');
    }

    public function test_admin_group_sessions_page_and_cancel(): void
    {
        $admin = $this->user('admin');
        $host = $this->user('student', true);
        $session = $this->groupSession($host);

        $this->actingAs($admin)->get('/admin/group-sessions')->assertOk()->assertSee('Python basics');
        $this->actingAs($admin)->get('/admin/group-sessions?status=cancelled')->assertOk()->assertDontSee('Python basics');

        $this->actingAs($admin)->patch("/admin/group-sessions/{$session->id}/cancel")->assertSessionHasNoErrors();
        $this->assertSame('cancelled', $session->fresh()->status);

        $this->actingAs($host)->patch("/admin/group-sessions/{$session->id}/cancel")->assertForbidden();
    }

    public function test_admin_ratings_page_remove_comment_and_low_rated_list(): void
    {
        $admin = $this->user('admin');
        $mentor = $this->user('student', true);
        $session = $this->groupSession($mentor, ['status' => 'completed', 'scheduled_at' => now()->subDay()]);

        $ratings = collect(range(1, 3))->map(function ($i) use ($mentor, $session) {
            $rater = $this->user();
            $session->participants()->attach($rater->id);

            return Rating::create([
                'group_session_id' => $session->id, 'rater_id' => $rater->id, 'ratee_id' => $mentor->id,
                'rating' => 1, 'comment' => "Bad comment {$i}",
            ]);
        });

        $this->actingAs($admin)->get('/admin/ratings')->assertOk()
            ->assertSee('Bad comment 1')
            ->assertSee('Needs follow-up')
            ->assertSee($mentor->name);

        $this->actingAs($admin)->patch("/admin/ratings/{$ratings[0]->id}/remove-comment")->assertSessionHasNoErrors();
        $this->assertNull($ratings[0]->fresh()->comment);
        $this->assertSame(1, $ratings[0]->fresh()->rating);

        $this->actingAs($admin)->delete("/admin/ratings/{$ratings[1]->id}")->assertSessionHasNoErrors();
        $this->assertNull($ratings[1]->fresh());
    }

    public function test_admin_overview_and_student_details(): void
    {
        $admin = $this->user('admin');
        $mentor = $this->user('student', true);
        $this->groupSession($mentor);

        $this->actingAs($admin)->get('/admin')->assertOk()
            ->assertSee('Groups at a glance')
            ->assertSee('Recent group sessions')
            ->assertSee('Python basics');

        $this->actingAs($admin)->get("/admin/students/{$mentor->id}")->assertOk()
            ->assertSee($mentor->email)
            ->assertSee('Python basics');

        $this->actingAs($admin)->get("/admin/students/{$admin->id}")->assertNotFound();

        $this->actingAs($admin)->delete("/admin/students/{$mentor->id}")->assertRedirect('/admin/students');
    }
}
