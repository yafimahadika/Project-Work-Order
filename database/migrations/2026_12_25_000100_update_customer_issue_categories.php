<?php

use App\Services\CustomerIssueCatalog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const LEGACY_CATEGORIES = [
        'Aktivasi Layanan',
        'Gangguan Layanan',
        'Instalasi Internet',
        'Optimasi Sinyal',
        'Pemindahan ONT',
        'Perbaikan Jaringan',
        'Perbaikan Kabel Drop',
    ];

    public function up(): void
    {
        $now = now();
        $descriptions = [
            'Gangguan Koneksi Internet' => 'Koneksi internet terputus atau tidak dapat digunakan.',
            'Internet Lambat' => 'Kecepatan internet lebih lambat dari biasanya.',
            'Optimasi Wi-Fi / Sinyal' => 'Bantuan jangkauan Wi-Fi atau kualitas sinyal di lokasi pelanggan.',
            'Pemindahan Perangkat ONT' => 'Permintaan pemindahan posisi perangkat ONT.',
            'Perbaikan Kabel Drop' => 'Pemeriksaan atau perbaikan kabel drop menuju lokasi pelanggan.',
            'Perbaikan Infrastruktur Jaringan' => 'Pemeriksaan jaringan di luar perangkat dalam rumah pelanggan.',
            'Pengecekan / Penggantian Perangkat' => 'Pemeriksaan perangkat layanan dan penggantian jika diperlukan.',
        ];

        $rows = collect($descriptions)
            ->map(fn ($description, $name) => [
                'name' => $name,
                'description' => $description,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ])
            ->values()
            ->all();

        DB::table('service_types')->upsert(
            $rows,
            ['name'],
            ['description', 'is_active', 'updated_at'],
        );

        DB::table('service_types')
            ->whereNotIn('name', CustomerIssueCatalog::LABELS)
            ->update(['is_active' => false, 'updated_at' => $now]);
    }

    public function down(): void
    {
        $now = now();
        DB::table('service_types')
            ->whereIn('name', CustomerIssueCatalog::LABELS)
            ->update(['is_active' => false, 'updated_at' => $now]);
        DB::table('service_types')
            ->whereIn('name', self::LEGACY_CATEGORIES)
            ->update(['is_active' => true, 'updated_at' => $now]);
    }
};
