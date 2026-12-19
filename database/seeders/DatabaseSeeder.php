<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            SchoolClassSeeder::class,
            AdminUserSeeder::class,
            TeacherUserSeeder::class,
            ParentUserSeeder::class,
        ]);
    }
}