<?php

namespace App\Http\Controllers;

use App\Models\WorkOrder;
use App\Models\WorkOrderAssignment;
use App\Models\WorkOrderHistory;
use App\Models\WorkOrderReport;
use App\Notifications\WorkOrderUpdateNotification;
use App\Services\CustomerWhatsAppNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SupervisorReviewController extends Controller
{
    public function index(): View
    {
        $reports = WorkOrderReport::with(['workOrder.customer', 'technician.user', 'attachments'])
            ->where('verification_status', 'pending')
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('supervisor-reviews.index', compact('reports'));
    }

    public function decide(Request $request, WorkOrderReport $report): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', 'in:approve,reject'],
            'review_note' => ['nullable', 'string', 'max:2000', 'required_if:decision,reject'],
        ], [], ['review_note' => 'catatan verifikasi']);

        $technicianUserId = null;
        DB::transaction(function () use ($report, $validated, $request, &$technicianUserId) {
            $lockedReport = WorkOrderReport::whereKey($report->id)->lockForUpdate()->firstOrFail();
            abort_unless($lockedReport->verification_status === 'pending', 409, 'Laporan ini sudah ditinjau.');

            $workOrder = WorkOrder::whereKey($lockedReport->work_order_id)->lockForUpdate()->firstOrFail();
            abort_unless($workOrder->status === 'pending_verification', 409, 'Work Order tidak lagi menunggu verifikasi.');
            $assignment = WorkOrderAssignment::where('work_order_id', $workOrder->id)
                ->where('technician_id', $lockedReport->technician_id)
                ->latest('assigned_at')
                ->lockForUpdate()
                ->first();
            abort_unless($assignment, 409, 'Penugasan teknisi untuk laporan ini tidak ditemukan.');

            $technicianUserId = $assignment->technician()->with('user')->first()?->user?->id;
            $approved = $validated['decision'] === 'approve';
            $lockedReport->update([
                'verification_status' => $approved ? 'approved' : 'rejected',
                'verified_by' => $request->user()->id,
                'verified_at' => now(),
            ]);

            $fromStatus = $workOrder->status;
            if ($approved) {
                $assignment->update(['status' => 'completed', 'finished_at' => $assignment->finished_at ?? now()]);
                $workOrder->update(['status' => 'completed', 'completed_at' => now()]);
                $notes = 'Laporan teknisi disetujui Supervisor.';
                $toStatus = 'completed';
            } else {
                $assignment->update(['status' => 'in_progress', 'finished_at' => null]);
                $workOrder->update(['status' => 'in_progress', 'completed_at' => null]);
                $notes = 'Laporan dikembalikan untuk perbaikan. Catatan Supervisor: '.$validated['review_note'];
                $toStatus = 'in_progress';
            }

            WorkOrderHistory::create([
                'work_order_id' => $workOrder->id,
                'changed_by' => $request->user()->id,
                'from_status' => $fromStatus,
                'to_status' => $toStatus,
                'notes' => $notes,
            ]);
        });

        if ($technicianUserId) {
            $technician = \App\Models\User::find($technicianUserId);
            $technician?->notify(new WorkOrderUpdateNotification(
                $validated['decision'] === 'approve' ? 'Laporan disetujui' : 'Laporan perlu diperbaiki',
                $validated['decision'] === 'approve'
                    ? 'Laporan Work Order '.$report->workOrder->wo_number.' disetujui Supervisor.'
                    : 'Laporan Work Order '.$report->workOrder->wo_number.' dikembalikan: '.$validated['review_note'],
                route('technician-tasks.index'),
                $report->work_order_id,
            ));
        }

        $workOrder = WorkOrder::with('customer')->find($report->work_order_id);
        if ($workOrder?->customer) {
            $customerMessage = $validated['decision'] === 'approve'
                ? 'Work Order '.$workOrder->wo_number.' telah selesai dan laporan penanganannya disetujui Supervisor. Terima kasih telah menggunakan layanan MyRepublic.'
                : 'Supervisor meminta tindak lanjut tambahan untuk Work Order '.$workOrder->wo_number.'. Teknisi akan melanjutkan penanganan dan kami akan memberi kabar pada perkembangan berikutnya.';
            app(CustomerWhatsAppNotifier::class)->send($workOrder->customer, $customerMessage, $workOrder);
        }

        return back()->with('success', $validated['decision'] === 'approve'
            ? 'Laporan disetujui dan Work Order ditutup.'
            : 'Laporan dikembalikan kepada teknisi untuk diperbaiki.');
    }
}
