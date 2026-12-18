<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Akun Admin Demo (aman untuk repositori & retesting dosen)
        User::updateOrCreate(
            ['username' => 'admin_demo'],
            [
                'name' => 'Admin Demo',
                'email' => 'admin.demo@example.com',
                'role' => 'admin',
                'password' => Hash::make(env('DEMO_ADMIN_PASSWORD', 'DemoAdmin@123')),
            ]
        );

        // Akun Guru Demo
        User::updateOrCreate(
            ['username' => 'guru_demo'],
            [
                'name' => 'Guru Demo',
                'email' => 'guru.demo@example.com',
                'role' => 'teacher',
                'password' => Hash::make(env('DEMO_TEACHER_PASSWORD', 'DemoGuru@123')),
            ]
        );

        // Akun Orang Tua Demo
        User::updateOrCreate(
            ['username' => 'ortu_demo'],
            [
                'name' => 'Orang Tua Demo',
                'email' => 'ortu.demo@example.com',
                'role' => 'parent',
                'password' => Hash::make(env('DEMO_PARENT_PASSWORD', 'DemoOrtu@123')),
            ]
        );
    }
}