<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(RoleSeeder::class);

        $facultyRole = Role::where('name', 'Faculty')->first();
        $studentRole = Role::where('name', 'Student')->first();
        $adminRole = Role::where('name', 'Admin')->first();

        User::updateOrCreate(
            ['email' => 'admin@cvsu.edu.ph'],
            [
                'name' => 'Campus Admin',
                'password' => 'admin123',
                'role_id' => $adminRole->id,
                'employee_number' => 'ADM-0001',
                'email_verified_at' => now(),
            ]
        );

        User::updateOrCreate(
            ['email' => 'faculty1@cvsu.edu.ph'],
            [
                'name' => 'Faculty One',
                'password' => 'admin123',
                'role_id' => $facultyRole->id,
                'employee_number' => 'FAC-0001',
                'email_verified_at' => now(),
            ]
        );

        User::updateOrCreate(
            ['email' => 'student1@cvsu.edu.ph'],
            [
                'name' => 'Student One',
                'password' => 'admin123',
                'role_id' => $studentRole->id,
                'student_number' => '2026-00001',
                'email_verified_at' => now(),
            ]
        );

        User::updateOrCreate(
            ['email' => 'student2@cvsu.edu.ph'],
            [
                'name' => 'Student Two',
                'password' => 'admin123',
                'role_id' => $studentRole->id,
                'student_number' => '2026-00002',
                'email_verified_at' => now(),
            ]
        );
    }
}
