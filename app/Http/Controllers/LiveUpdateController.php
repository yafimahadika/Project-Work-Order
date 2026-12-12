<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class LiveUpdateController extends Controller
{
    public function version(): JsonResponse
    {
        $version = Cache::remember('work-order-live-version', now()->addSeconds(2), function () {
            $tables = ['work_orders', 'work_order_assignments', 'work_order_reports', 'work_order_attachments', 'work_order_histories', 'customers', 'technicians', 'service_types', 'notifications'];
            $state = [];
            foreach ($tables as $table) {
                $state[$table] = DB::table($table)->selectRaw('MAX(updated_at) as updated_at, MAX(id) as latest_id')->first();
            }

            return hash('sha256', json_encode($state, JSON_THROW_ON_ERROR));
        });

        return response()->json(['version' => $version]);
    }
}
