<?php

namespace App\Http\Controllers;

use App\Models\WorkOrder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $user = auth()->user();
        $baseQuery = WorkOrder::query();

        if ($user->role->name === 'technician') {
            $baseQuery->whereHas('assignments.technician', fn ($technician) => $technician->where('user_id', $user->id));
        }

        $today = Carbon::today();
        $stats = [
            'total' => (clone $baseQuery)->count(),
            'pending' => (clone $baseQuery)->where('status', 'pending_assignment')->count(),
            'awaiting_verification' => (clone $baseQuery)->where('status', 'pending_verification')->count(),
            'scheduled' => (clone $baseQuery)->whereIn('status', ['assigned', 'scheduled'])->count(),
            'in_progress' => (clone $baseQuery)->where('status', 'in_progress')->count(),
            'completed_today' => (clone $baseQuery)->where('status', 'completed')->whereDate('completed_at', $today)->count(),
            'delayed' => (clone $baseQuery)->where('status', 'delayed')->count(),
        ];

        $statusCounts = [
            'pending' => (clone $baseQuery)->whereIn('status', ['pending_assignment', 'pending_verification'])->count(),
            'scheduled' => (clone $baseQuery)->whereIn('status', ['assigned', 'scheduled'])->count(),
            'in_progress' => (clone $baseQuery)->where('status', 'in_progress')->count(),
            'completed' => (clone $baseQuery)->where('status', 'completed')->count(),
            'delayed' => (clone $baseQuery)->where('status', 'delayed')->count(),
        ];

        $chartTotal = array_sum($statusCounts);
        $colors = ['#7c35a3', '#4a91dc', '#f0a33e', '#49b580', '#df6781'];
        $segments = [];
        $offset = 0.0;

        foreach (array_values($statusCounts) as $index => $count) {
            if ($count === 0 || $chartTotal === 0) {
                continue;
            }

            $end = $offset + ($count / $chartTotal * 100);
            $segments[] = sprintf('%s %.2f%% %.2f%%', $colors[$index], $offset, $end);
            $offset = $end;
        }

        $donutStyle = $segments
            ? 'background: conic-gradient('.implode(', ', $segments).')'
            : 'background: #eeedf2';

        $orders = (clone $baseQuery)
            ->with(['customer', 'assignments.technician.user'])
            ->latest()
            ->paginate(3)
            ->withQueryString();

        $upcomingOrders = (clone $baseQuery)
            ->with('customer')
            ->whereNotNull('scheduled_at')
            ->where('scheduled_at', '>=', now())
            ->whereNotIn('status', ['completed', 'cancelled'])
            ->orderBy('scheduled_at')
            ->limit(3)
            ->get();

        $technicianCount = $user->role->name === 'technician'
            ? DB::table('work_order_assignments')->whereIn('work_order_id', (clone $baseQuery)->select('work_orders.id'))->whereIn('status', ['assigned', 'accepted', 'in_progress'])->whereNull('finished_at')->where('technician_id', $user->technicianProfile?->id)->distinct('technician_id')->count('technician_id')
            : DB::table('work_order_assignments')->whereIn('status', ['assigned', 'accepted', 'in_progress'])->whereNull('finished_at')->distinct('technician_id')->count('technician_id');

        return view('dashboard.index', [
            'stats' => $stats,
            'statusCounts' => $statusCounts,
            'chartTotal' => $chartTotal,
            'donutStyle' => $donutStyle,
            'orders' => $orders,
            'upcomingOrders' => $upcomingOrders,
            'technicianCount' => $technicianCount,
            'today' => $today->locale('id')->translatedFormat('l, d F Y'),
        ]);
    }
}
