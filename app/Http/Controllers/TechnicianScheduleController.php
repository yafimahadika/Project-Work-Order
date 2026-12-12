<?php

namespace App\Http\Controllers;

use App\Models\Technician;
use App\Models\WorkOrder;
use App\Models\WorkOrderAssignment;
use App\Models\WorkOrderHistory;
use App\Notifications\WorkOrderUpdateNotification;
use App\Services\CustomerWhatsAppNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TechnicianScheduleController extends Controller
{
    private const STATUSES = [
        'pending_assignment' => 'Menunggu Penugasan',
        'assigned' => 'Ditugaskan',
        'scheduled' => 'Dijadwalkan',
        'in_progress' => 'Dalam Pengerjaan',
        'pending_verification' => 'Menunggu Verifikasi',
        'completed' => 'Selesai',
        'delayed' => 'Tertunda',
    ];

    public function index(Request $request): View
    {
        $user = $request->user();
        $role = $user->role->name;
        abort_unless(in_array($role, ['administrator', 'dispatcher', 'supervisor', 'technician'], true), 403);

        try {
            $weekStart = $request->filled('week')
                ? Carbon::parse($request->query('week'))->startOfWeek(Carbon::MONDAY)
                : Carbon::today()->startOfWeek(Carbon::MONDAY);
        } catch (\Throwable) {
            $weekStart = Carbon::today()->startOfWeek(Carbon::MONDAY);
        }

        $weekEnd = $weekStart->copy()->addDays(6);
        $selectedDay = $weekStart->copy();
        if ($request->filled('day')) {
            try {
                $candidate = Carbon::parse($request->query('day'));
                if ($candidate->betweenIncluded($weekStart, $weekEnd)) {
                    $selectedDay = $candidate;
                }
            } catch (\Throwable) {
                // Keep the first day of the selected week when an invalid day is supplied.
            }
        } elseif (Carbon::today()->betweenIncluded($weekStart, $weekEnd)) {
            $selectedDay = Carbon::today();
        }

        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', '');
        $technicianId = $role === 'technician'
            ? $user->technicianProfile?->id
            : ($request->filled('technician_id') ? (int) $request->query('technician_id') : null);

        $query = WorkOrder::query()
            ->whereNotNull('scheduled_at')
            ->where('scheduled_at', '>=', $weekStart->copy()->startOfDay())
            ->where('scheduled_at', '<', $weekStart->copy()->addDays(7)->startOfDay())
            ->whereNotIn('status', ['cancelled'])
            ->with(['customer', 'activeAssignment.technician.user', 'assignments.technician.user']);

        if ($role === 'technician') {
            if ($technicianId) {
                $query->whereHas('assignments', fn ($assignment) => $assignment->where('technician_id', $technicianId)->whereNull('finished_at'));
            } else {
                $query->whereRaw('1 = 0');
            }
        } elseif ($technicianId) {
            $query->whereHas('assignments', fn ($assignment) => $assignment->where('technician_id', $technicianId)->whereNull('finished_at'));
        }

        if ($search !== '') {
            $query->where(function ($builder) use ($search) {
                $like = '%'.$search.'%';
                $builder->where('wo_number', 'like', $like)
                    ->orWhere('title', 'like', $like)
                    ->orWhere('work_type', 'like', $like)
                    ->orWhereHas('customer', fn ($customer) => $customer->where('name', 'like', $like));
            });
        }

        if (array_key_exists($status, self::STATUSES)) {
            $query->where('status', $status);
        } else {
            $status = '';
        }

        $scheduledOrders = $query->orderBy('scheduled_at')->get();
        $ordersByDate = $scheduledOrders->groupBy(fn (WorkOrder $workOrder) => $workOrder->scheduled_at->format('Y-m-d'));
        $days = collect();

        for ($offset = 0; $offset < 7; $offset++) {
            $date = $weekStart->copy()->addDays($offset);
            $days->push([
                'date' => $date,
                'orders' => $ordersByDate->get($date->format('Y-m-d'), collect()),
            ]);
        }

        $selectedOrders = $ordersByDate->get($selectedDay->format('Y-m-d'), collect());
        $canManage = in_array($role, ['administrator', 'dispatcher'], true);

        return view('technician-schedule.index', [
            'days' => $days,
            'weekStart' => $weekStart,
            'weekEnd' => $weekEnd,
            'selectedDay' => $selectedDay,
            'selectedOrders' => $selectedOrders,
            'weekTotal' => $scheduledOrders->count(),
            'weekUnassigned' => $scheduledOrders->where('status', 'pending_assignment')->count(),
            'search' => $search,
            'status' => $status,
            'statusOptions' => self::STATUSES,
            'technicianId' => $technicianId,
            'technicians' => $role === 'technician' ? collect() : Technician::with('user')->whereHas('user', fn ($technicianUser) => $technicianUser->where('is_active', true))->orderBy('employee_code')->get(),
            'canManage' => $canManage,
            'weekLabel' => $weekStart->locale('id')->translatedFormat('d M').' – '.$weekEnd->locale('id')->translatedFormat('d M Y'),
            'previousWeek' => $weekStart->copy()->subWeek()->format('Y-m-d'),
            'nextWeek' => $weekStart->copy()->addWeek()->format('Y-m-d'),
        ]);
    }

    public function update(Request $request, WorkOrder $workOrder): RedirectResponse
    {
        abort_unless(in_array($request->user()->role->name, ['administrator', 'dispatcher'], true), 403);
        abort_if(in_array($workOrder->status, ['in_progress', 'pending_verification', 'completed', 'cancelled'], true), 403, 'Jadwal pekerjaan ini tidak dapat diubah pada status saat ini.');

        $validated = $request->validate([
            'scheduled_at' => ['required', 'date'],
            'technician_id' => ['nullable', 'exists:technicians,id'],
            'week' => ['nullable', 'date'],
            'day' => ['nullable', 'date'],
            'search' => ['nullable', 'string', 'max:120'],
            'status_filter' => ['nullable', 'string', 'max:40'],
            'technician_filter' => ['nullable', 'integer'],
        ], [], [
            'scheduled_at' => 'waktu jadwal',
            'technician_id' => 'teknisi',
        ]);

        $customerShouldBeNotified = false;
        DB::transaction(function () use ($validated, $workOrder, $request, &$customerShouldBeNotified) {
            $oldStatus = $workOrder->status;
            $oldSchedule = $workOrder->scheduled_at;
            $workOrder->scheduled_at = $validated['scheduled_at'];
            $scheduleChanged = ! $oldSchedule?->equalTo($workOrder->scheduled_at);

            $activeAssignment = $workOrder->assignments()
                ->whereNull('finished_at')
                ->whereIn('status', ['assigned', 'accepted', 'in_progress'])
                ->latest('assigned_at')
                ->first();
            $newTechnicianId = $validated['technician_id'] ?? null;
            $assignmentChanged = (string) ($activeAssignment?->technician_id ?? '') !== (string) ($newTechnicianId ?? '');
            $customerShouldBeNotified = $scheduleChanged || $assignmentChanged;
            $newStatus = $oldStatus;

            if ($assignmentChanged) {
                if ($activeAssignment) {
                    $activeAssignment->update(['status' => 'reassigned', 'finished_at' => now()]);
                }

                if ($newTechnicianId) {
                    WorkOrderAssignment::create([
                        'work_order_id' => $workOrder->id,
                        'technician_id' => $newTechnicianId,
                        'assigned_by' => $request->user()->id,
                        'status' => 'assigned',
                    ]);
                    Technician::with('user')->find($newTechnicianId)?->user?->notify(new WorkOrderUpdateNotification(
                        'Jadwal Work Order diperbarui',
                        'Anda ditugaskan ke '.$workOrder->wo_number.' pada '.$workOrder->scheduled_at->locale('id')->translatedFormat('d M Y, H.i').'.',
                        route('technician-tasks.index'),
                        $workOrder->id,
                    ));
                    $newStatus = 'assigned';
                } else {
                    $newStatus = 'pending_assignment';
                }
            }

            $workOrder->status = $newStatus;
            $workOrder->save();

            if ($oldStatus !== $newStatus || ! $oldSchedule?->equalTo($workOrder->scheduled_at)) {
                WorkOrderHistory::create([
                    'work_order_id' => $workOrder->id,
                    'changed_by' => $request->user()->id,
                    'from_status' => $oldStatus,
                    'to_status' => $newStatus,
                    'notes' => $oldStatus !== $newStatus
                        ? 'Jadwal atau penugasan Work Order diperbarui.'
                        : 'Jadwal diubah menjadi '.$workOrder->scheduled_at->locale('id')->translatedFormat('d M Y, H.i').'.',
                ]);
            }
        });

        if ($customerShouldBeNotified) {
            $updatedOrder = WorkOrder::with(['customer', 'activeAssignment.technician.user'])->find($workOrder->id);
            if ($updatedOrder?->customer) {
                $scheduleLabel = $updatedOrder->scheduled_at?->locale('id')->translatedFormat('d M Y, H.i');
                $technicianName = $updatedOrder->activeAssignment?->technician?->user?->name;
                $message = 'Pembaruan jadwal Work Order '.$updatedOrder->wo_number.': '.($scheduleLabel ?: 'jadwal belum ditetapkan').'.';
                $message .= $technicianName
                    ? ' Teknisi yang ditugaskan: '.$technicianName.'.'
                    : ' Teknisi masih menunggu penugasan Dispatcher.';
                app(CustomerWhatsAppNotifier::class)->send($updatedOrder->customer, $message, $updatedOrder);
            }
        }

        $scheduledDate = Carbon::parse($validated['scheduled_at']);

        return redirect()->route('technician-schedule.index', [
            'week' => $scheduledDate->copy()->startOfWeek(Carbon::MONDAY)->format('Y-m-d'),
            'day' => $scheduledDate->format('Y-m-d'),
            'search' => $validated['search'] ?? null,
            'status' => $validated['status_filter'] ?? null,
            'technician_id' => $validated['technician_filter'] ?? null,
        ])->with('success', 'Jadwal teknisi berhasil diperbarui.');
    }
}
