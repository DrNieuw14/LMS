<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            ['name' => 'Faculty', 'description' => 'Manages courses, materials, assignments, and quizzes.'],
            ['name' => 'Student', 'description' => 'Enrolls in courses, submits work, and takes quizzes.'],
            ['name' => 'Admin', 'description' => 'Manages the course catalog, enrollments, and reporting.'],
        ];

        foreach ($roles as $role) {
            Role::updateOrCreate(['name' => $role['name']], $role);
        }
    }
}
