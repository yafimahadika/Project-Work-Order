<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_types', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        $now = now();
        DB::table('service_types')->insert(collect([
            'Gangguan Koneksi Internet',
            'Internet Lambat',
            'Optimasi Wi-Fi / Sinyal',
            'Pemindahan Perangkat ONT',
            'Perbaikan Kabel Drop',
            'Perbaikan Infrastruktur Jaringan',
            'Pengecekan / Penggantian Perangkat',
        ])->map(fn ($name) => ['name' => $name, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now])->all());
    }

    public function down(): void
    {
        Schema::dropIfExists('service_types');
    }
};
