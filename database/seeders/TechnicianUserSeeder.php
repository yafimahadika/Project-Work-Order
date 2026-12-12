<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\Technician;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use RuntimeException;

class TechnicianUserSeeder extends Seeder
{
    public function run(): void
    {
        $password = env('TECHNICIAN_INITIAL_PASSWORD');
        if (! is_string($password) || strlen($password) < 20) {
            throw new RuntimeException('Set TECHNICIAN_INITIAL_PASSWORD to a unique password of at least 20 characters.');
        }

        $email = 'teknisi@myrepublic.local';
        $suffix = 1;
        while (User::where('email', $email)->exists()) {
            $suffix++;
            $email = 'teknisi'.$suffix.'@myrepublic.local';
        }

        $role = Role::where('name', 'technician')->firstOrFail();
        $user = User::create([
            'role_id' => $role->id,
            'name' => $suffix === 1 ? 'Teknisi MyRepublic' : 'Teknisi MyRepublic '.$suffix,
            'email' => $email,
            'password' => $password,
            'is_active' => true,
        ]);

        $technician = Technician::create([
            'user_id' => $user->id,
            'employee_code' => 'TMP-'.Str::uuid(),
            'service_area' => 'Jakarta',
            'availability' => 'available',
        ]);
        $technician->update(['employee_code' => 'TKN-'.str_pad((string) $technician->id, 5, '0', STR_PAD_LEFT)]);

        $this->command?->info('Technician account created: '.$email.' ('.$technician->employee_code.')');
    }
}
