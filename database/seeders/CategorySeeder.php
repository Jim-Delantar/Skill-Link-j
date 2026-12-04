<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Skill;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            'Programming' => ['Python', 'JavaScript', 'PHP', 'Java', 'HTML & CSS', 'Database Design', 'Git & GitHub'],
            'Graphic Design' => ['Canva', 'Adobe Photoshop', 'Adobe Illustrator', 'Logo Design', 'Layout Design'],
            'Video Editing' => ['CapCut', 'Adobe Premiere Pro', 'DaVinci Resolve', 'Motion Graphics'],
            'Photography' => ['Basic Photography', 'Photo Editing', 'Lighting'],
            'Public Speaking' => ['Speech Delivery', 'Debate', 'Presentation Skills', 'Emceeing'],
            'Academic Skills' => ['Research Writing', 'Math Tutoring', 'Study Techniques', 'Time Management'],
            'Languages' => ['English', 'Filipino', 'Japanese', 'Korean'],
            'Music & Arts' => ['Guitar', 'Singing', 'Drawing', 'Digital Art'],
        ];

        foreach ($data as $categoryName => $skills) {
            $category = Category::firstOrCreate(['name' => $categoryName]);

            foreach ($skills as $skillName) {
                Skill::firstOrCreate([
                    'category_id' => $category->id,
                    'name' => $skillName,
                ]);
            }
        }
    }
}