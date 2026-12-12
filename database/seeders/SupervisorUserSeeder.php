<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class SupervisorUserSeeder extends Seeder
{
    public function run(): void
    {
        $password = env('SUPERVISOR_INITIAL_PASSWORD');
        if (! is_string($password) || strlen($password) < 20) {
            throw new RuntimeException('Set SUPERVISOR_INITIAL_PASSWORD to a unique password of at least 20 characters.');
        }

        if (User::where('email', 'supervisor@myrepublic.local')->exists()) {
            throw new RuntimeException('The supervisor account already exists; its password was not changed.');
        }

        User::create([
            'role_id' => Role::where('name', 'supervisor')->firstOrFail()->id,
            'name' => 'Supervisor MyRepublic',
            'email' => 'supervisor@myrepublic.local',
            'password' => $password,
            'is_active' => true,
        ]);
    }
}
