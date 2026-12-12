<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $roles = [
            ['name' => 'administrator', 'label' => 'Administrator', 'description' => 'Mengelola pengguna dan data sistem.'],
            ['name' => 'dispatcher', 'label' => 'Dispatcher', 'description' => 'Mengatur Work Order, pelanggan, jadwal, dan penugasan teknisi.'],
            ['name' => 'technician', 'label' => 'Teknisi', 'description' => 'Menjalankan tugas dan membuat laporan pekerjaan.'],
            ['name' => 'supervisor', 'label' => 'Supervisor', 'description' => 'Memantau dan memverifikasi pekerjaan.'],
        ];

        foreach ($roles as $role) {
            Role::updateOrCreate(['name' => $role['name']], $role);
        }
    }
}
