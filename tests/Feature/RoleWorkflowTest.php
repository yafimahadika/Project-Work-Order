<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Role;
use App\Models\ServiceType;
use App\Models\Technician;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderAssignment;
use App\Models\WorkOrderHistory;
use App\Models\WorkOrderReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RoleWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_technician_report_can_be_returned_and_then_approved_by_supervisor(): void
    {
        Storage::fake('local');
        [$dispatcher, $supervisor, $technician, $workOrder] = $this->makeWorkOrder();
        $this->actingAs($technician)
            ->put(route('technician-tasks.accept', $workOrder))
            ->assertRedirect();
        $this->actingAs($technician)
            ->put(route('technician-tasks.start', $workOrder))
            ->assertRedirect();

        $this->actingAs($technician)->post(route('technician-tasks.report', $workOrder), [
            'work_summary' => 'Pemeriksaan dan perbaikan selesai dilakukan.',
            'resolution' => 'Konektor diganti dan koneksi diuji.',
            'duration_minutes' => 75,
            'attachments' => [UploadedFile::fake()->createWithContent('bukti.pdf', "%PDF-1.4\nfixture")],
        ])->assertRedirect();

        $workOrder->refresh();
        $this->assertSame('pending_verification', $workOrder->status);
        $report = WorkOrderReport::where('work_order_id', $workOrder->id)->firstOrFail();
        $attachment = $report->attachments()->firstOrFail();
        Storage::disk('local')->assertExists($attachment->file_path);
        $this->actingAs($supervisor)->get(route('work-order-attachments.download', $attachment))->assertOk();
        $otherTechnician = $this->makeUser('technician', 'other-technician@example.test');
        Technician::create(['user_id' => $otherTechnician->id, 'employee_code' => 'TKN-OTHER', 'service_area' => 'Bandung', 'availability' => 'available']);
        $this->actingAs($otherTechnician)->get(route('work-order-attachments.download', $attachment))->assertForbidden();

        $this->actingAs($supervisor)->get(route('supervisor-reviews.index'))->assertOk();
        $this->actingAs($supervisor)->post(route('supervisor-reviews.decide', $report), [
            'decision' => 'reject',
            'review_note' => 'Tambahkan hasil pengukuran sinyal.',
        ])->assertRedirect();
        $this->assertSame('in_progress', $workOrder->fresh()->status);
        $this->assertSame('rejected', $report->fresh()->verification_status);
        $this->assertStringContainsString('Tambahkan hasil pengukuran sinyal.', WorkOrderHistory::where('work_order_id', $workOrder->id)->latest('id')->value('notes'));

        $this->actingAs($technician)->get(route('technician-tasks.index'))->assertOk();
        $this->actingAs($technician)->post(route('technician-tasks.report', $workOrder), [
            'work_summary' => 'Pengukuran sinyal ditambahkan sesuai catatan.',
            'resolution' => 'Sinyal terukur stabil.',
        ])->assertRedirect();
        $secondReport = WorkOrderReport::where('work_order_id', $workOrder->id)->where('verification_status', 'pending')->firstOrFail();

        $this->actingAs($supervisor)->post(route('supervisor-reviews.decide', $secondReport), [
            'decision' => 'approve',
        ])->assertRedirect();

        $this->assertSame('completed', $workOrder->fresh()->status);
        $this->assertSame('approved', $secondReport->fresh()->verification_status);
        $this->assertDatabaseHas('notifications', ['notifiable_id' => $technician->id]);
    }

    public function test_technician_and_supervisor_cannot_use_dispatcher_or_administrator_routes(): void
    {
        [, $supervisor, $technician] = $this->makeWorkOrder();

        $this->actingAs($technician)->get(route('work-orders.index'))->assertForbidden();
        $this->actingAs($technician)->get(route('users.index'))->assertForbidden();
        $this->actingAs($supervisor)->post(route('services.save'), [
            'name' => 'Kategori Terlarang', 'is_active' => 1,
        ])->assertForbidden();
        $this->actingAs($supervisor)->get(route('supervisor-reviews.index'))->assertOk();
    }

    public function test_dispatcher_cancels_work_order_without_deleting_it(): void
    {
        [$dispatcher, , , $workOrder] = $this->makeWorkOrder();
        $this->actingAs($dispatcher)->post(route('work-orders.cancel', $workOrder), [
            'reason' => 'Pelanggan menjadwalkan ulang layanan.',
        ])->assertRedirect();

        $this->assertSame('cancelled', $workOrder->fresh()->status);
        $this->assertDatabaseHas('work_orders', ['id' => $workOrder->id]);
        $this->assertDatabaseHas('work_order_histories', ['work_order_id' => $workOrder->id, 'to_status' => 'cancelled']);
    }

    private function makeWorkOrder(): array
    {
        $dispatcher = $this->makeUser('dispatcher', 'dispatcher@example.test');
        $supervisor = $this->makeUser('supervisor', 'supervisor@example.test');
        $technicianUser = $this->makeUser('technician', 'technician@example.test');
        $technician = Technician::create(['user_id' => $technicianUser->id, 'employee_code' => 'TKN-TEST', 'service_area' => 'Jakarta', 'availability' => 'available']);
        $customer = Customer::create(['customer_code' => 'CUS-TEST', 'name' => 'Pelanggan Uji', 'address' => 'Jalan Uji 1', 'city' => 'Jakarta', 'status' => 'active']);
        $service = ServiceType::create(['name' => 'Instalasi Uji', 'is_active' => true]);
        $workOrder = WorkOrder::create([
            'wo_number' => 'WO-TEST-001',
            'customer_id' => $customer->id,
            'created_by' => $dispatcher->id,
            'title' => 'Pemasangan layanan uji',
            'work_type' => $service->name,
            'description' => 'Instalasi layanan internet di alamat pelanggan.',
            'service_address' => $customer->address,
            'priority' => 'normal',
            'status' => 'assigned',
            'scheduled_at' => now()->addDay(),
        ]);
        WorkOrderAssignment::create([
            'work_order_id' => $workOrder->id,
            'technician_id' => $technician->id,
            'assigned_by' => $dispatcher->id,
            'status' => 'assigned',
        ]);

        return [$dispatcher, $supervisor, $technicianUser, $workOrder];
    }

    private function makeUser(string $roleName, string $email): User
    {
        return User::create([
            'role_id' => Role::where('name', $roleName)->firstOrFail()->id,
            'name' => ucfirst($roleName).' Uji',
            'email' => $email,
            'password' => 'Strong-Test-Password-123',
            'is_active' => true,
        ]);
    }
}
