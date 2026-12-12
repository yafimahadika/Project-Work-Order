<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class DispatcherUserSeeder extends Seeder
{
    public function run(): void
    {
        $password = env('DISPATCHER_INITIAL_PASSWORD');
        if (! is_string($password) || strlen($password) < 20) {
            throw new RuntimeException('Set DISPATCHER_INITIAL_PASSWORD to a unique password of at least 20 characters.');
        }

        $email = 'dispatcher@myrepublic.local';
        $suffix = 1;
        while (User::where('email', $email)->exists()) {
            $suffix++;
            $email = 'dispatcher'.$suffix.'@myrepublic.local';
        }

        $role = Role::where('name', 'dispatcher')->firstOrFail();
        User::create([
            'role_id' => $role->id,
            'name' => $suffix === 1 ? 'Dispatcher MyRepublic' : 'Dispatcher MyRepublic '.$suffix,
            'email' => $email,
            'password' => $password,
            'is_active' => true,
        ]);

        $this->command?->info('Dispatcher account created: '.$email);
    }
}
