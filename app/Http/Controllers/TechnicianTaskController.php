<?php

namespace App\Http\Controllers;

use App\Models\Technician;
use App\Models\WorkOrder;
use App\Models\WorkOrderAssignment;
use App\Models\WorkOrderAttachment;
use App\Models\WorkOrderHistory;
use App\Models\WorkOrderReport;
use App\Models\User;
use App\Notifications\WorkOrderUpdateNotification;
use App\Services\CustomerWhatsAppNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TechnicianTaskController extends Controller
{
    public function index(Request $request): View
    {
        $this->ensureTechnician($request);
        $technician = $request->user()->technicianProfile;
        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', '');

        $query = WorkOrder::query()
            ->whereHas('assignments', fn ($q) => $q->where('technician_id', $technician?->id)->whereIn('status', ['assigned', 'accepted', 'in_progress', 'completed', 'cancelled']))
            ->with([
                'customer',
                'assignments' => fn ($q) => $q->where('technician_id', $technician?->id)->latest('assigned_at'),
                'reports' => fn ($q) => $q->where('technician_id', $technician?->id)->latest(),
                'histories' => fn ($q) => $q->latest('changed_at'),
            ]);

        if ($search !== '') {
            $query->where(fn ($q) => $q->where('wo_number', 'like', "%$search%")
                ->orWhere('title', 'like', "%$search%")
                ->orWhere('work_type', 'like', "%$search%")
                ->orWhereHas('customer', fn ($customer) => $customer->where('name', 'like', "%$search%")));
        }

        $validStatuses = ['assigned', 'scheduled', 'in_progress', 'pending_verification', 'completed', 'delayed'];
        if ($status !== '' && in_array($status, $validStatuses, true)) {
            $query->where('status', $status);
        } else {
            $status = '';
        }

        $tasks = $query->orderByRaw('CASE WHEN scheduled_at IS NULL THEN 1 ELSE 0 END')->orderBy('scheduled_at')->orderByDesc('created_at')->paginate(10)->withQueryString();
        $scope = WorkOrder::query()->whereHas('assignments', fn ($q) => $q->where('technician_id', $technician?->id)->whereIn('status', ['assigned', 'accepted', 'in_progress', 'completed', 'cancelled']));

        return view('technician-tasks.index', [
            'tasks' => $tasks,
            'search' => $search,
            'status' => $status,
            'totalTasks' => (clone $scope)->count(),
            'todayTasks' => (clone $scope)->whereDate('scheduled_at', today())->whereIn('status', ['assigned', 'scheduled', 'in_progress'])->count(),
            'activeTasks' => (clone $scope)->whereIn('status', ['assigned', 'scheduled', 'in_progress'])->count(),
            'pendingVerification' => (clone $scope)->where('status', 'pending_verification')->count(),
            'pendingCount' => (clone $scope)->whereIn('status', ['assigned', 'scheduled', 'in_progress'])->count(),
        ]);
    }

    public function accept(Request $request, WorkOrder $workOrder): RedirectResponse
    {
        $assignment = $this->assignmentFor($request, $workOrder, ['assigned']);
        $assignment->update(['status' => 'accepted', 'accepted_at' => now()]);
        WorkOrderHistory::create(['work_order_id' => $workOrder->id, 'changed_by' => $request->user()->id, 'from_status' => $workOrder->status, 'to_status' => $workOrder->status, 'notes' => 'Teknisi menerima penugasan.']);
        $workOrder->load('customer');
        if ($workOrder->customer) {
            app(CustomerWhatsAppNotifier::class)->send($workOrder->customer, 'Teknisi '.$request->user()->name.' telah menerima tugas dan akan menangani Work Order '.$workOrder->wo_number.'.', $workOrder);
        }

        return back()->with('success', 'Tugas berhasil diterima. Silakan mulai pekerjaan saat siap.');
    }

    public function start(Request $request, WorkOrder $workOrder): RedirectResponse
    {
        $assignment = $this->assignmentFor($request, $workOrder, ['accepted']);
        DB::transaction(function () use ($assignment, $workOrder, $request) {
            $from = $workOrder->status;
            $assignment->update(['status' => 'in_progress', 'started_at' => now()]);
            $workOrder->update(['status' => 'in_progress']);
            WorkOrderHistory::create(['work_order_id' => $workOrder->id, 'changed_by' => $request->user()->id, 'from_status' => $from, 'to_status' => 'in_progress', 'notes' => 'Teknisi mulai mengerjakan Work Order.']);
        });

        $workOrder->load('customer');
        if ($workOrder->customer) {
            app(CustomerWhatsAppNotifier::class)->send($workOrder->customer, 'Teknisi '.$request->user()->name.' mulai menangani Work Order '.$workOrder->wo_number.'. Kami akan mengabari Anda setelah ada perkembangan.', $workOrder);
        }

        return back()->with('success', 'Pekerjaan dimulai. Setelah selesai, kirim laporan hasil pekerjaan.');
    }

    public function submitReport(Request $request, WorkOrder $workOrder): RedirectResponse
    {
        $assignment = $this->assignmentFor($request, $workOrder, ['in_progress']);
        $validated = $request->validate([
            'work_summary' => ['required', 'string', 'max:5000'],
            'resolution' => ['nullable', 'string', 'max:5000'],
            'follow_up' => ['nullable', 'string', 'max:3000'],
            'duration_minutes' => ['nullable', 'integer', 'min:1', 'max:1440'],
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => ['file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ], [], ['work_summary' => 'ringkasan pekerjaan', 'resolution' => 'hasil penanganan', 'follow_up' => 'tindak lanjut', 'duration_minutes' => 'durasi pekerjaan']);

        $attachments = $request->file('attachments', []);
        if (collect($attachments)->sum(fn ($file) => $file->getSize()) > 10 * 1024 * 1024) {
            throw ValidationException::withMessages(['attachments' => 'Ukuran total semua lampiran maksimal 10 MB.']);
        }

        $storedPaths = [];
        try {
            DB::transaction(function () use ($validated, $assignment, $workOrder, $request, $attachments, &$storedPaths) {
                $report = WorkOrderReport::create([
                    'work_order_id' => $workOrder->id,
                    'technician_id' => $assignment->technician_id,
                    'work_summary' => $validated['work_summary'],
                    'resolution' => $validated['resolution'] ?? null,
                    'follow_up' => $validated['follow_up'] ?? null,
                    'duration_minutes' => $validated['duration_minutes'] ?? null,
                    'verification_status' => 'pending',
                ]);

                foreach ($attachments as $file) {
                    $path = $file->store('work-order-reports/'.$report->id, 'local');
                    $storedPaths[] = $path;
                    WorkOrderAttachment::create([
                        'work_order_id' => $workOrder->id,
                        'uploaded_by' => $request->user()->id,
                        'report_id' => $report->id,
                        'file_path' => $path,
                        'original_name' => basename($file->getClientOriginalName()),
                        'mime_type' => $file->getMimeType(),
                        'file_size' => $file->getSize(),
                    ]);
                }

                $assignment->update(['status' => 'completed', 'finished_at' => now()]);
                $workOrder->update(['status' => 'pending_verification']);
                WorkOrderHistory::create([
                    'work_order_id' => $workOrder->id,
                    'changed_by' => $request->user()->id,
                    'from_status' => 'in_progress',
                    'to_status' => 'pending_verification',
                    'notes' => 'Teknisi mengirim laporan pekerjaan untuk diverifikasi supervisor.',
                ]);
            });
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($storedPaths);
            throw $exception;
        }

        User::where('is_active', true)->whereHas('role', fn ($query) => $query->where('name', 'supervisor'))
            ->get()
            ->each(fn (User $supervisor) => $supervisor->notify(new WorkOrderUpdateNotification(
                'Laporan teknisi menunggu verifikasi',
                'Work Order '.$workOrder->wo_number.' menunggu pemeriksaan Anda.',
                route('supervisor-reviews.index'),
                $workOrder->id,
            )));

        $workOrder->load('customer');
        if ($workOrder->customer) {
            app(CustomerWhatsAppNotifier::class)->send($workOrder->customer, 'Teknisi telah mengirim hasil penanganan untuk Work Order '.$workOrder->wo_number.'. Laporan sedang diperiksa Supervisor; kami akan mengabari Anda setelah pemeriksaan selesai.', $workOrder);
        }

        return back()
            ->with('success', 'Laporan berhasil dikirim dan menunggu verifikasi Supervisor.')
            ->with('submitted_work_order_id', $workOrder->id);
    }

    private function assignmentFor(Request $request, WorkOrder $workOrder, array $statuses): WorkOrderAssignment
    {
        $this->ensureTechnician($request);
        $technicianId = $request->user()->technicianProfile?->id;
        abort_unless($technicianId, 403);

        return $workOrder->assignments()
            ->where('technician_id', $technicianId)
            ->whereIn('status', $statuses)
            ->whereNull('finished_at')
            ->firstOrFail();
    }

    private function ensureTechnician(Request $request): void
    {
        abort_unless($request->user()?->role?->name === 'technician', 403);
    }
}
