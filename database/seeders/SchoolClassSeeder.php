<?php

namespace Database\Seeders;

use App\Models\SchoolClass;
use Illuminate\Database\Seeder;

class SchoolClassSeeder extends Seeder
{
    public function run(): void
    {
        $classes = [
            ['name' => 'Kelas A'],
            ['name' => 'Kelas B'],
        ];

        foreach ($classes as $classData) {
            SchoolClass::firstOrCreate(['name' => $classData['name']]);
        }
    }
}