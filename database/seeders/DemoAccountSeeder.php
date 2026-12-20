<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class DemoAccountSeeder extends Seeder
{
    public function run(): void
    {
        $password = (string) env('SIPARI_DEMO_PASSWORD', 'SipariDemo123!');
        $columns = Schema::getColumnListing('users');

        $accounts = [
            [
                'username' => '99990001',
                'name' => 'Admin Demo SIPARI',
                'email' => 'admin.demo@example.test',
                'role' => 'admin',
                'password' => Hash::make($password),
            ],
            [
                'username' => 'guru_demo',
                'name' => 'Guru Demo SIPARI',
                'email' => 'guru.demo@example.test',
                'role' => 'teacher',
                'password' => Hash::make($password),
            ],
            [
                'username' => '99990002',
                'name' => 'Orang Tua Demo SIPARI',
                'email' => 'ortu.demo@example.test',
                'role' => 'parent',
                'password' => Hash::make($password),
            ],
        ];

        foreach ($accounts as $account) {
            $existing = User::query()
                ->where('username', $account['username'])
                ->orWhere('email', $account['email'])
                ->first();

            $filteredValues = array_intersect_key($account, array_flip($columns));

            if ($existing) {
                $existing->update($filteredValues);
            } else {
                User::create($filteredValues);
            }
        }
    }
}