<?php

namespace App\Services;

use App\Models\ServiceType;
use Illuminate\Support\Collection;

class CustomerIssueCatalog
{
    public const LABELS = [
        'Gangguan Koneksi Internet',
        'Internet Lambat',
        'Optimasi Wi-Fi / Sinyal',
        'Pemindahan Perangkat ONT',
        'Perbaikan Kabel Drop',
        'Perbaikan Infrastruktur Jaringan',
        'Pengecekan / Penggantian Perangkat',
    ];

    public static function active(): Collection
    {
        $order = array_flip(self::LABELS);

        return ServiceType::query()
            ->where('is_active', true)
            ->whereIn('name', self::LABELS)
            ->get(['name'])
            ->sortBy(fn (ServiceType $serviceType) => $order[$serviceType->name])
            ->values();
    }
}
