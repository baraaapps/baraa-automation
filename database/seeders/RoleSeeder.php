<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            ['name' => 'admin', 'label' => 'مدير', 'permissions' => Role::PERMISSIONS['admin']],
            ['name' => 'editor', 'label' => 'محرر', 'permissions' => Role::PERMISSIONS['editor']],
            ['name' => 'viewer', 'label' => 'مشاهد', 'permissions' => Role::PERMISSIONS['viewer']],
        ];

        foreach ($roles as $role) {
            Role::updateOrCreate(['name' => $role['name']], $role);
        }
    }
}
