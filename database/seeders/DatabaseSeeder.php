<?php

namespace Database\Seeders;

use App\Models\GroupSession;
use App\Models\MentorCredential;
use App\Models\Skill;
use App\Models\User;
use App\Models\UserSkill;
use App\Notifications\SkillLinkNotification;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Categories and skills must exist first.
        $this->call(CategorySeeder::class);

        // ADMIN account
        $admin = User::firstOrNew(['email' => 'admin@skilllink.test']);
        $admin->forceFill([
            'name' => 'SkillLink Admin',
            'password' => 'password',
            'role' => 'admin',
            'course' => null,
            'year_level' => null,
            'bio' => 'System administrator.',
            'email_verified_at' => now(),
        ])->save();

        // STUDENT accounts, with sample skills
        $students = [
            [
                'name' => 'Student One',
                'email' => 'student1@skilllink.test',
                'course' => 'BSIT',
                'year_level' => 3,
                'bio' => 'I love coding and want to get better at design.',
                'teach' => [['Python', 'advanced'], ['Git & GitHub', 'intermediate']],
                'learn' => [['Canva', 'beginner'], ['Photo Editing', 'beginner']],
            ],
            [
                'name' => 'Student Two',
                'email' => 'student2@skilllink.test',
                'course' => 'BSIT',
                'year_level' => 2,
                'bio' => 'Creative student who edits videos and designs posters.',
                'teach' => [['Canva', 'advanced'], ['CapCut', 'intermediate']],
                'learn' => [['Python', 'beginner'], ['Presentation Skills', 'beginner']],
            ],
            [
                'name' => 'Student Three',
                'email' => 'student3@skilllink.test',
                'course' => 'BSBA',
                'year_level' => 4,
                'bio' => 'Confident speaker and photographer.',
                'teach' => [['Presentation Skills', 'advanced'], ['Basic Photography', 'intermediate']],
                'learn' => [['CapCut', 'beginner'], ['Git & GitHub', 'beginner']],
            ],
            [
                'name' => 'Student Four',
                'email' => 'student4@skilllink.test',
                'course' => 'BSIT',
                'year_level' => 1,
                'bio' => 'First year, just starting to learn programming.',
                'teach' => [['Drawing', 'intermediate']],
                'learn' => [['Python', 'beginner'], ['HTML & CSS', 'beginner']],
            ],
            [
                'name' => 'Student Five',
                'email' => 'student5@skilllink.test',
                'course' => 'BSIT',
                'year_level' => 2,
                'bio' => 'Web developer in progress. I know the basics of Python.',
                'teach' => [['JavaScript', 'intermediate'], ['HTML & CSS', 'advanced']],
                'learn' => [['Python', 'intermediate']],
            ],
            [
                'name' => 'Student Six',
                'email' => 'student6@skilllink.test',
                'course' => 'BSCS',
                'year_level' => 3,
                'bio' => 'Backend developer who wants to try data analysis with Python.',
                'teach' => [['PHP', 'advanced'], ['Database Design', 'intermediate']],
                'learn' => [['Python', 'beginner']],
            ],
        ];

        foreach ($students as $data) {
            $user = User::firstOrNew(['email' => $data['email']]);
            $user->forceFill([
                'name' => $data['name'],
                'password' => 'password',
                'role' => 'student',
                'course' => $data['course'],
                'year_level' => $data['year_level'],
                'bio' => $data['bio'],
                'email_verified_at' => now(),
            ])->save();

            foreach (['teach', 'learn'] as $type) {
                foreach ($data[$type] as [$skillName, $level]) {
                    $skill = Skill::where('name', $skillName)->first();

                    if ($skill) {
                        UserSkill::firstOrCreate(
                            ['user_id' => $user->id, 'skill_id' => $skill->id, 'type' => $type],
                            ['level' => $level]
                        );
                    }
                }
            }
        }

        $this->seedGroupSessions();
        $this->seedCredentials();
        $this->seedNotifications();
    }

    // A few sample bell notifications so the demo accounts are not empty.
    // Skipped for anyone who already has notifications, so running the seeder twice adds nothing.
    private function seedNotifications(): void
    {
        $samples = [
            'student1@skilllink.test' => [
                ['You are now verified!', 'Your proof for Python was approved. You now have a Verified badge.', route('credentials.index'), 'badge-check'],
                ['New student joined', 'Student Four joined your session "Python basics: variables, loops, and lists".', route('sessions.index'), 'users'],
            ],
            'student3@skilllink.test' => [
                ['Rate your mentor', '"Intro to Git and GitHub" is done. Tell others how Student One did.', route('groups.index'), 'star'],
            ],
            'admin@skilllink.test' => [
                ['Credential to review', 'Student Five sent proof for HTML & CSS: "Personal portfolio website".', route('admin.credentials.index'), 'badge-check'],
            ],
        ];

        foreach ($samples as $email => $notes) {
            $user = User::where('email', $email)->first();

            if (! $user || $user->notifications()->exists()) {
                continue;
            }

            foreach ($notes as [$title, $message, $url, $icon]) {
                $user->notify(new SkillLinkNotification($title, $message, $url, $icon));
            }
        }
    }

    // Sample mentor proof: one approved (Verified badge), one waiting for the admin to review.
    private function seedCredentials(): void
    {
        $admin = User::where('email', 'admin@skilllink.test')->first();
        $one = User::where('email', 'student1@skilllink.test')->first();
        $five = User::where('email', 'student5@skilllink.test')->first();
        $python = Skill::where('name', 'Python')->first();
        $html = Skill::where('name', 'HTML & CSS')->first();

        if ($one && $python) {
            MentorCredential::firstOrCreate(
                ['user_id' => $one->id, 'title' => 'Python Essentials 1 (Cisco Networking Academy)'],
                [
                    'skill_id' => $python->id,
                    'type' => 'certificate',
                    'description' => 'Completed the course with a final exam score of 92%.',
                    'link' => 'https://www.netacad.com/courses/python-essentials-1',
                    'status' => 'approved',
                    'reviewed_by' => $admin?->id,
                    'reviewed_at' => now()->subDays(2),
                ]
            );
        }

        if ($five && $html) {
            MentorCredential::firstOrCreate(
                ['user_id' => $five->id, 'title' => 'Personal portfolio website'],
                [
                    'skill_id' => $html->id,
                    'type' => 'portfolio',
                    'description' => 'A responsive site I built from scratch with HTML and CSS.',
                    'link' => 'https://github.com/',
                    'status' => 'pending',
                ]
            );
        }
    }

    // Sample group study sessions so the Study Groups pages have something to show.
    private function seedGroupSessions(): void
    {
        $user = fn (string $n) => User::where('email', "student{$n}@skilllink.test")->first();
        $skill = fn (string $name) => Skill::where('name', $name)->first();

        $sessions = [
            [
                'host' => $user(1), 'skill' => $skill('Python'), 'level' => 'beginner',
                'topic' => 'Python basics: variables, loops, and lists',
                'description' => 'Bring a laptop with Python installed. We will write small programs together.',
                'scheduled_at' => now()->addDays(3)->setTime(15, 0), 'mode' => 'online',
                'location_or_link' => 'https://meet.google.com/abc-defg-hij', 'max' => 8,
                'status' => 'scheduled', 'participants' => [$user(2), $user(4), $user(6)],
            ],
            [
                'host' => $user(1), 'skill' => $skill('Python'), 'level' => 'intermediate',
                'topic' => 'Python functions and file handling',
                'description' => 'For students who already know loops and lists.',
                'scheduled_at' => now()->addDays(5)->setTime(13, 0), 'mode' => 'in_person',
                'location_or_link' => 'Computer Laboratory 2', 'max' => 6,
                'status' => 'scheduled', 'participants' => [$user(5)],
            ],
            [
                'host' => $user(5), 'skill' => $skill('HTML & CSS'), 'level' => 'beginner',
                'topic' => 'Build your first web page',
                'description' => null,
                'scheduled_at' => now()->addDays(4)->setTime(10, 0), 'mode' => 'online',
                'location_or_link' => 'https://meet.google.com/xyz-abcd-efg', 'max' => 10,
                'status' => 'scheduled', 'participants' => [$user(4)],
            ],
            [
                // Nobody joined yet, so it shows under "Recommended for you" for Python beginners.
                'host' => $user(1), 'skill' => $skill('Python'), 'level' => 'beginner',
                'topic' => 'Python practice: build a mini quiz game',
                'description' => 'Hands-on practice using if-statements, loops, and lists.',
                'scheduled_at' => now()->addDays(6)->setTime(16, 0), 'mode' => 'online',
                'location_or_link' => 'https://meet.google.com/py-quiz-game', 'max' => 10,
                'status' => 'scheduled', 'participants' => [],
            ],
            [
                'host' => $user(1), 'skill' => $skill('Git & GitHub'), 'level' => 'beginner',
                'topic' => 'Intro to Git and GitHub',
                'description' => 'Commits, branches, and pushing your first repository.',
                'scheduled_at' => now()->subDays(7)->setTime(14, 0), 'mode' => 'online',
                'location_or_link' => 'https://meet.google.com/git-intro-now', 'max' => 10,
                'status' => 'completed', 'participants' => [$user(3)],
            ],
        ];

        foreach ($sessions as $data) {
            if (! $data['host'] || ! $data['skill']) {
                continue;
            }

            $session = GroupSession::firstOrCreate(
                ['host_id' => $data['host']->id, 'topic' => $data['topic']],
                [
                    'skill_id' => $data['skill']->id,
                    'description' => $data['description'],
                    'level' => $data['level'],
                    'scheduled_at' => $data['scheduled_at'],
                    'mode' => $data['mode'],
                    'location_or_link' => $data['location_or_link'],
                    'max_participants' => $data['max'],
                    'status' => $data['status'],
                ]
            );

            $session->participants()->syncWithoutDetaching(
                collect($data['participants'])->filter()->pluck('id')->all()
            );

            // The finished session: everyone was present, and the mentor shared a link to review.
            if ($data['status'] === 'completed') {
                foreach ($session->participants as $participant) {
                    $session->participants()->updateExistingPivot($participant->id, ['attended' => true]);
                }

                $session->materials()->firstOrCreate(
                    ['title' => 'Git cheat sheet'],
                    ['link' => 'https://education.github.com/git-cheat-sheet-education.pdf']
                );
            }
        }
    }
}
