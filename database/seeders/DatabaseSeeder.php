<?php

namespace Database\Seeders;

use App\Models\Skill;
use App\Models\User;
use App\Models\UserSkill;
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
    }
}