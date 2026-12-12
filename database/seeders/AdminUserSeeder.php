<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $password = env('ADMIN_INITIAL_PASSWORD');

        if (! is_string($password) || strlen($password) < 16) {
            throw new RuntimeException('Set ADMIN_INITIAL_PASSWORD to a temporary password of at least 16 characters.');
        }

        $role = Role::where('name', 'administrator')->firstOrFail();

        User::updateOrCreate(
            ['email' => 'admin@myrepublic.local'],
            [
                'role_id' => $role->id,
                'name' => 'Administrator MyRepublic',
                'password' => $password,
                'is_active' => true,
            ],
        );
    }
}
