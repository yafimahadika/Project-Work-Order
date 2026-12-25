<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Technician;
use App\Models\ServiceType;
use App\Models\WorkOrder;
use App\Models\WorkOrderAssignment;
use App\Models\WorkOrderHistory;
use App\Notifications\WorkOrderUpdateNotification;
use App\Services\CustomerWhatsAppNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class WorkOrderController extends Controller
{
    private const STATUSES = [
        'pending_assignment' => 'Menunggu Penugasan',
        'assigned' => 'Ditugaskan',
        'scheduled' => 'Dijadwalkan',
        'in_progress' => 'Dalam Pengerjaan',
        'pending_verification' => 'Menunggu Verifikasi',
        'completed' => 'Selesai',
        'delayed' => 'Tertunda',
        'cancelled' => 'Dibatalkan',
    ];

    public function index(Request $request): View
    {
        abort_unless(in_array($request->user()->role->name, ['administrator', 'dispatcher', 'supervisor'], true), 403);

        $query = WorkOrder::query()->with(['customer', 'assignments.technician.user', 'activeAssignment.technician.user'])->withCount('reports');
        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', '');
        $allowedStatuses = array_keys(self::STATUSES);
        $sortBy = in_array($request->query('sort_by'), ['created_at', 'wo_number', 'scheduled_at', 'priority'], true)
            ? $request->query('sort_by')
            : 'created_at';
        $direction = $request->query('direction') === 'asc' ? 'asc' : 'desc';

        if ($search !== '') {
            $query->where(function ($builder) use ($search) {
                $like = '%'.$search.'%';
                $builder->where('wo_number', 'like', $like)
                    ->orWhere('title', 'like', $like)
                    ->orWhere('work_type', 'like', $like)
                    ->orWhere('service_address', 'like', $like)
                    ->orWhereHas('customer', fn ($customer) => $customer->where('name', 'like', $like));
            });
        }

        if (in_array($status, $allowedStatuses, true)) {
            $query->where('status', $status);
        } else {
            $status = '';
        }

        $perPage = 10;
        $lastPage = max(1, (int) ceil((clone $query)->count() / $perPage));
        $page = min($lastPage, max(1, (int) $request->query('page', 1)));
        $workOrders = $query
            ->orderBy($sortBy, $direction)
            ->orderBy('id', $direction)
            ->paginate($perPage, ['*'], 'page', $page)
            ->withQueryString();

        $pendingCount = WorkOrder::where('status', 'pending_assignment')->count();
        $canManage = in_array($request->user()->role->name, ['administrator', 'dispatcher'], true);
        $initialModal = old('_form_context') ?: ($request->query('modal') === 'create' && $canManage ? 'create' : null);

        return view('work-orders.index', [
            'workOrders' => $workOrders,
            'customers' => Customer::orderBy('name')->get(),
            'technicians' => Technician::with('user')->whereHas('user', fn ($user) => $user->where('is_active', true))->orderBy('employee_code')->get(),
            'serviceTypes' => ServiceType::orderBy('name')->get(),
            'statusOptions' => self::STATUSES,
            'pendingCount' => $pendingCount,
            'totalCount' => WorkOrder::count(),
            'canManage' => $canManage,
            'isAdministrator' => $request->user()->role->name === 'administrator',
            'initialModal' => $initialModal,
            'filters' => compact('search', 'status', 'sortBy', 'direction'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeManagement($request);

        $validated = $request->validate([
            'customer_id' => ['nullable', 'required_without:new_customer_name', 'exists:customers,id'],
            'new_customer_name' => ['nullable', 'required_without:customer_id', 'string', 'max:255'],
            'new_customer_phone' => ['nullable', 'string', 'max:30'],
            'new_customer_email' => ['nullable', 'email', 'max:255'],
            'new_customer_address' => ['nullable', 'required_with:new_customer_name', 'string', 'max:2000'],
            'new_customer_city' => ['nullable', 'string', 'max:100'],
            'title' => ['required', 'string', 'max:255'],
            'work_type' => ['required', Rule::exists('service_types', 'name')->where('is_active', true)],
            'description' => ['required', 'string', 'max:5000'],
            'service_address' => ['nullable', 'string', 'max:2000'],
            'priority' => ['required', 'in:low,normal,high,urgent'],
            'scheduled_at' => ['nullable', 'date'],
            'technician_id' => ['nullable', 'exists:technicians,id'],
        ], [], [
            'customer_id' => 'pelanggan',
            'new_customer_name' => 'nama pelanggan',
            'new_customer_address' => 'alamat pelanggan',
            'title' => 'judul Work Order',
            'work_type' => 'jenis pekerjaan',
            'description' => 'deskripsi pekerjaan',
            'priority' => 'prioritas',
            'scheduled_at' => 'jadwal',
            'technician_id' => 'teknisi',
        ]);

        $createdWorkOrderId = null;
        DB::transaction(function () use ($validated, $request, &$createdWorkOrderId) {
            if (! empty($validated['customer_id'])) {
                $customer = Customer::findOrFail($validated['customer_id']);
            } else {
                $customer = Customer::create([
                    'customer_code' => 'TMP-'.Str::uuid(),
                    'name' => $validated['new_customer_name'],
                    'phone' => $validated['new_customer_phone'] ?? null,
                    'email' => $validated['new_customer_email'] ?? null,
                    'address' => $validated['new_customer_address'],
                    'city' => $validated['new_customer_city'] ?? null,
                    'status' => 'active',
                ]);
                $customer->update(['customer_code' => 'CUS-'.str_pad((string) $customer->id, 6, '0', STR_PAD_LEFT)]);
            }

            $status = empty($validated['technician_id']) ? 'pending_assignment' : 'assigned';
            $workOrder = WorkOrder::create([
                'wo_number' => 'TMP-'.Str::uuid(),
                'customer_id' => $customer->id,
                'created_by' => $request->user()->id,
                'source_channel' => 'manual',
                'title' => $validated['title'],
                'work_type' => $validated['work_type'],
                'description' => $validated['description'],
                'service_address' => $validated['service_address'] ?: $customer->address,
                'priority' => $validated['priority'],
                'status' => $status,
                'scheduled_at' => $validated['scheduled_at'] ?? null,
            ]);
            $workOrder->update(['wo_number' => 'WO-'.now()->format('Ymd').'-'.str_pad((string) $workOrder->id, 6, '0', STR_PAD_LEFT)]);
            $createdWorkOrderId = $workOrder->id;

            if (! empty($validated['technician_id'])) {
                WorkOrderAssignment::create([
                    'work_order_id' => $workOrder->id,
                    'technician_id' => $validated['technician_id'],
                    'assigned_by' => $request->user()->id,
                    'status' => 'assigned',
                ]);
                Technician::with('user')->find($validated['technician_id'])?->user?->notify(new WorkOrderUpdateNotification(
                    'Work Order baru ditugaskan',
                    'Anda mendapat tugas '.$workOrder->wo_number.' — '.$workOrder->title.'.',
                    route('technician-tasks.index'),
                    $workOrder->id,
                ));
            }

            WorkOrderHistory::create([
                'work_order_id' => $workOrder->id,
                'changed_by' => $request->user()->id,
                'from_status' => null,
                'to_status' => $status,
                'notes' => 'Work Order dibuat.',
            ]);
        });

        $createdWorkOrder = WorkOrder::with(['customer', 'activeAssignment.technician.user'])->find($createdWorkOrderId);
        if ($createdWorkOrder?->customer) {
            $technicianName = $createdWorkOrder->activeAssignment?->technician?->user?->name;
            $schedule = $createdWorkOrder->scheduled_at?->locale('id')->translatedFormat('d M Y, H.i');
            $message = $technicianName
                ? 'Work Order '.$createdWorkOrder->wo_number.' telah dibuat. Teknisi '.$technicianName.' akan menangani kendala Anda'.($schedule ? ' pada '.$schedule.'.' : '. Jadwal akan diinformasikan kembali setelah ditetapkan.')
                : 'Laporan Anda telah diterima dengan nomor Work Order '.$createdWorkOrder->wo_number.' dan sedang menunggu penugasan teknisi.';
            app(CustomerWhatsAppNotifier::class)->send($createdWorkOrder->customer, $message, $createdWorkOrder);
        }

        return redirect()->route('work-orders.index')->with('success', 'Work Order berhasil dibuat.');
    }

    public function update(Request $request, WorkOrder $workOrder): RedirectResponse
    {
        $this->authorizeManagement($request);
        abort_if(in_array($workOrder->status, ['pending_verification', 'completed', 'cancelled'], true), 403, 'Work Order yang menunggu verifikasi atau sudah ditutup tidak dapat diubah.');

        $validated = $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'title' => ['required', 'string', 'max:255'],
            'work_type' => ['required', Rule::exists('service_types', 'name')->where(fn ($query) => $query->where('is_active', true)->orWhere('name', $workOrder->work_type))],
            'description' => ['required', 'string', 'max:5000'],
            'service_address' => ['required', 'string', 'max:2000'],
            'priority' => ['required', 'in:low,normal,high,urgent'],
            'scheduled_at' => ['nullable', 'date'],
            'technician_id' => ['nullable', 'exists:technicians,id'],
        ], [], [
            'customer_id' => 'pelanggan',
            'title' => 'judul Work Order',
            'work_type' => 'jenis pekerjaan',
            'description' => 'deskripsi pekerjaan',
            'service_address' => 'alamat layanan',
            'priority' => 'prioritas',
            'scheduled_at' => 'jadwal',
            'technician_id' => 'teknisi',
        ]);

        $customerUpdateReason = null;
        DB::transaction(function () use ($validated, $workOrder, $request, &$customerUpdateReason) {
            $oldStatus = $workOrder->status;
            $oldCustomerId = $workOrder->customer_id;
            $oldTitle = $workOrder->title;
            $oldType = $workOrder->work_type;
            $oldDescription = $workOrder->description;
            $oldAddress = $workOrder->service_address;
            $oldPriority = $workOrder->priority;
            $oldSchedule = $workOrder->scheduled_at;
            $workOrder->update([
                'customer_id' => $validated['customer_id'],
                'title' => $validated['title'],
                'work_type' => $validated['work_type'],
                'description' => $validated['description'],
                'service_address' => $validated['service_address'],
                'priority' => $validated['priority'],
                'scheduled_at' => $validated['scheduled_at'] ?? null,
            ]);

            $activeAssignment = $workOrder->assignments()
                ->whereNull('finished_at')
                ->whereIn('status', ['assigned', 'accepted', 'in_progress'])
                ->latest('assigned_at')
                ->first();
            $newTechnicianId = $validated['technician_id'] ?? null;

            if ((string) ($activeAssignment?->technician_id ?? '') !== (string) ($newTechnicianId ?? '')) {
                if ($activeAssignment) {
                    $activeAssignment->update(['status' => 'reassigned', 'finished_at' => now()]);
                }

                $nextStatus = $newTechnicianId ? 'assigned' : 'pending_assignment';

                if ($newTechnicianId) {
                    WorkOrderAssignment::create([
                        'work_order_id' => $workOrder->id,
                        'technician_id' => $newTechnicianId,
                        'assigned_by' => $request->user()->id,
                        'status' => 'assigned',
                    ]);
                    Technician::with('user')->find($newTechnicianId)?->user?->notify(new WorkOrderUpdateNotification(
                        'Penugasan Work Order diperbarui',
                        'Anda ditugaskan ke '.$workOrder->wo_number.' — '.$workOrder->title.'.',
                        route('technician-tasks.index'),
                        $workOrder->id,
                    ));
                }

                if ($nextStatus !== $oldStatus) {
                    $workOrder->update(['status' => $nextStatus]);
                    WorkOrderHistory::create([
                        'work_order_id' => $workOrder->id,
                        'changed_by' => $request->user()->id,
                        'from_status' => $oldStatus,
                        'to_status' => $nextStatus,
                        'notes' => $newTechnicianId ? 'Teknisi Work Order diperbarui.' : 'Penugasan teknisi dilepas.',
                    ]);
                }

                $customerUpdateReason = 'assignment';
            } elseif ($oldSchedule?->format('Y-m-d H:i:s') !== $workOrder->scheduled_at?->format('Y-m-d H:i:s')) {
                $customerUpdateReason = 'schedule';
            }

            if ($customerUpdateReason === null && (
                (string) $oldCustomerId !== (string) $workOrder->customer_id
                || $oldTitle !== $workOrder->title
                || $oldType !== $workOrder->work_type
                || $oldDescription !== $workOrder->description
                || $oldAddress !== $workOrder->service_address
                || $oldPriority !== $workOrder->priority
            )) {
                $customerUpdateReason = 'details';
            }
        });

        if ($customerUpdateReason) {
            $updatedOrder = WorkOrder::with(['customer', 'activeAssignment.technician.user'])->find($workOrder->id);
            if ($updatedOrder?->customer) {
                $technicianName = $updatedOrder->activeAssignment?->technician?->user?->name;
                $schedule = $updatedOrder->scheduled_at?->locale('id')->translatedFormat('d M Y, H.i');
                $message = match ($customerUpdateReason) {
                    'assignment' => $technicianName
                        ? 'Pembaruan Work Order '.$updatedOrder->wo_number.': teknisi '.$technicianName.' akan menangani kendala Anda'.($schedule ? ' pada '.$schedule.'.' : '. Jadwal akan diinformasikan setelah ditetapkan.')
                        : 'Pembaruan Work Order '.$updatedOrder->wo_number.': penugasan teknisi dilepas dan Dispatcher sedang mengatur penugasan kembali.',
                    'schedule' => 'Jadwal Work Order '.$updatedOrder->wo_number.' diperbarui menjadi '.($schedule ?: 'belum ditetapkan').'.',
                    default => 'Detail Work Order '.$updatedOrder->wo_number.' telah diperbarui oleh tim MyRepublic.',
                };
                app(CustomerWhatsAppNotifier::class)->send($updatedOrder->customer, $message, $updatedOrder);
            }
        }

        return redirect()->route('work-orders.index', $request->only(['search', 'status', 'sort_by', 'direction', 'page']))
            ->with('success', 'Work Order berhasil diperbarui.');
    }

    public function cancel(Request $request, WorkOrder $workOrder): RedirectResponse
    {
        $this->authorizeManagement($request);
        $validated = $request->validate(['reason' => ['required', 'string', 'max:1000']], [], ['reason' => 'alasan pembatalan']);

        $cancelledWorkOrderId = $workOrder->id;
        DB::transaction(function () use ($workOrder, $validated, $request) {
            $lockedOrder = WorkOrder::whereKey($workOrder->id)->lockForUpdate()->firstOrFail();
            abort_if(in_array($lockedOrder->status, ['completed', 'pending_verification', 'cancelled'], true), 409, 'Work Order ini sudah selesai atau sedang menunggu verifikasi sehingga tidak dapat dibatalkan.');

            $previousStatus = $lockedOrder->status;
            $activeAssignment = $lockedOrder->assignments()
                ->whereNull('finished_at')
                ->whereIn('status', ['assigned', 'accepted', 'in_progress'])
                ->latest('assigned_at')
                ->first();
            $activeAssignment?->update(['status' => 'cancelled', 'finished_at' => now()]);
            $lockedOrder->update(['status' => 'cancelled']);
            $activeAssignment?->technician?->user?->notify(new WorkOrderUpdateNotification(
                'Work Order dibatalkan',
                $lockedOrder->wo_number.' dibatalkan. Alasan: '.$validated['reason'],
                route('technician-tasks.index'),
                $lockedOrder->id,
            ));

            WorkOrderHistory::create([
                'work_order_id' => $lockedOrder->id,
                'changed_by' => $request->user()->id,
                'from_status' => $previousStatus,
                'to_status' => 'cancelled',
                'notes' => 'Work Order dibatalkan. Alasan: '.$validated['reason'],
            ]);
        });

        $cancelledWorkOrder = WorkOrder::with('customer')->find($cancelledWorkOrderId);
        if ($cancelledWorkOrder?->customer) {
            app(CustomerWhatsAppNotifier::class)->send(
                $cancelledWorkOrder->customer,
                'Work Order '.$cancelledWorkOrder->wo_number.' telah dibatalkan. Alasan: '.$validated['reason'].'. Jika Anda memerlukan bantuan, silakan hubungi layanan pelanggan MyRepublic.',
                $cancelledWorkOrder,
            );
        }

        return redirect()->route('work-orders.index', $request->only(['search', 'status', 'sort_by', 'direction', 'page']))
            ->with('success', 'Work Order dibatalkan. Data dan riwayatnya tetap tersimpan.');
    }

    public function destroy(Request $request, WorkOrder $workOrder): RedirectResponse
    {
        abort_unless($request->user()->role->name === 'administrator', 403);
        abort_if(
            $workOrder->status !== 'pending_assignment'
                || $workOrder->assignments()->exists()
                || $workOrder->reports()->exists(),
            422,
            'Work Order yang sudah diproses tidak dapat dihapus. Gunakan pembatalan agar riwayat tetap tercatat.'
        );

        $customer = $workOrder->customer;
        $number = $workOrder->wo_number;
        $workOrder->delete();
        if ($customer) {
            app(CustomerWhatsAppNotifier::class)->send($customer, 'Work Order '.$number.' ditutup sebelum penugasan teknisi. Jika Anda masih memerlukan bantuan, silakan kirim laporan baru melalui WhatsApp MyRepublic.', $workOrder);
        }

        return redirect()->route('work-orders.index')->with('success', 'Work Order belum diproses berhasil dihapus.');
    }

    private function authorizeManagement(Request $request): void
    {
        abort_unless(in_array($request->user()->role->name, ['administrator', 'dispatcher'], true), 403);
    }
}
