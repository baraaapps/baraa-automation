<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            ['name' => 'مدير النظام', 'email' => 'admin@baraaapps.com', 'password' => 'admin123', 'role' => 'admin'],
            ['name' => 'محرر', 'email' => 'editor@baraaapps.com', 'password' => 'editor123', 'role' => 'editor'],
            ['name' => 'مشاهد', 'email' => 'viewer@baraaapps.com', 'password' => 'viewer123', 'role' => 'viewer'],
        ];

        foreach ($users as $user) {
            User::updateOrCreate(
                ['email' => $user['email']],
                [
                    'name' => $user['name'],
                    'password' => Hash::make($user['password']),
                    'role' => $user['role'],
                ],
            );
        }
    }
}
