<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            SchoolClassSeeder::class,
        ]);

        $privateSeeders = [
            'Database\\Seeders\\AdminUserSeeder',
            'Database\\Seeders\\TeacherUserSeeder',
            'Database\\Seeders\\ParentUserSeeder',
        ];

        $allPrivateExist = count(array_filter(
            $privateSeeders,
            static fn (string $class): bool => class_exists($class)
        )) === count($privateSeeders);

        if ($allPrivateExist) {
            $this->call($privateSeeders);
            return;
        }

        $this->call([
            DemoAccountSeeder::class,
        ]);
    }
}