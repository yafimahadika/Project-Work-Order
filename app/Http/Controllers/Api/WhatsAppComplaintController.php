<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Role;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderAttachment;
use App\Models\WorkOrderHistory;
use App\Models\WhatsAppComplaint;
use App\Services\CustomerIssueCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class WhatsAppComplaintController extends Controller
{
    public function lookup(Request $request): JsonResponse
    {
        $this->authorizeBridge($request);
        $validated = $request->validate(['service_number' => ['required', 'string', 'max:80']]);
        $customer = Customer::where(fn ($query) => $query
            ->where('service_number', trim($validated['service_number']))
            ->orWhere('customer_code', trim($validated['service_number'])))
            ->where('status', 'active')
            ->first();

        return response()->json([
            'ok' => true,
            'registered' => (bool) $customer,
            'profile' => $customer ? [
                'name' => $customer->name,
                'service_number' => $customer->service_number ?: $customer->customer_code,
                'address' => $customer->address,
                'city' => $customer->city,
                'region' => $customer->region,
            ] : null,
        ]);
    }

    public function serviceTypes(Request $request): JsonResponse
    {
        $this->authorizeBridge($request);

        return response()->json([
            'ok' => true,
            'service_types' => CustomerIssueCatalog::active(),
        ]);
    }

    public function __invoke(Request $request): JsonResponse
    {
        $this->authorizeBridge($request);

        $validated = $request->validate([
            'external_reference' => ['required', 'string', 'max:100'],
            'sender_phone' => ['required', 'string', 'max:30'],
            'customer_name' => ['required', 'string', 'max:255'],
            'service_number' => ['required', 'string', 'max:80'],
            'service_address' => ['required', 'string', 'max:2000'],
            'issue_type' => ['required', 'string', 'max:100', Rule::exists('service_types', 'name')->where('is_active', true)],
            'description' => ['required', 'string', 'max:5000'],
            'photo_base64' => ['nullable', 'string', 'max:7000000'],
            'photo_mime' => ['nullable', 'string', 'in:image/jpeg,image/png,image/webp'],
        ]);

        $existing = WhatsAppComplaint::with('workOrder')->where('external_reference', $validated['external_reference'])->first();
        if ($existing?->workOrder) {
            return response()->json(['ok' => true, 'duplicate' => true, 'work_order' => $existing->workOrder->wo_number]);
        }

        $dispatcherRole = Role::where('name', 'dispatcher')->value('id');
        $creator = User::where('role_id', $dispatcherRole)->where('is_active', true)->orderBy('id')->first();
        abort_unless($creator, 503, 'Tidak ada akun Dispatcher aktif untuk mencatat komplain WhatsApp.');

        $phone = preg_replace('/\D+/', '', $validated['sender_phone']);
        $serviceNumber = trim($validated['service_number']);

        $result = DB::transaction(function () use ($validated, $existing, $creator, $phone, $serviceNumber): array {
            $intake = $existing ?? WhatsAppComplaint::create([
                'external_reference' => $validated['external_reference'],
                'sender_phone' => $phone,
                'payload' => collect($validated)->except(['photo_base64'])->all(),
                'status' => 'processing',
            ]);

            $customer = Customer::where(fn ($query) => $query
                ->where('service_number', $serviceNumber)
                ->orWhere('customer_code', $serviceNumber))
                ->where('status', 'active')
                ->lockForUpdate()
                ->first();

            abort_unless($customer, 422, 'Nomor pelanggan atau ID layanan belum terdaftar atau tidak aktif.');

            $workOrder = WorkOrder::create([
                'wo_number' => 'WO-'.now()->format('ymd').'-'.Str::upper(Str::random(6)),
                'customer_id' => $customer->id,
                'created_by' => $creator->id,
                'source_channel' => 'whatsapp',
                'contact_phone' => $phone,
                'title' => 'Komplain: '.$validated['issue_type'],
                'work_type' => $validated['issue_type'],
                'description' => $validated['description'],
                'service_address' => $validated['service_address'],
                'priority' => 'normal',
                'status' => 'pending_assignment',
            ]);

            WorkOrderHistory::create([
                'work_order_id' => $workOrder->id,
                'changed_by' => $creator->id,
                'from_status' => null,
                'to_status' => 'pending_assignment',
                'notes' => 'Work Order dibuat dari komplain WhatsApp oleh bot lokal.',
                'changed_at' => now(),
            ]);

            $photoPath = $this->storePhoto($validated['photo_base64'] ?? null, $validated['photo_mime'] ?? null, $workOrder, $creator);

            $intake->update([
                'customer_id' => $customer->id,
                'work_order_id' => $workOrder->id,
                'status' => 'created',
                'photo_path' => $photoPath,
                'payload' => collect($validated)->except(['photo_base64'])->all(),
            ]);

            return ['work_order' => $workOrder->wo_number, 'customer_code' => $customer->customer_code];
        });

        return response()->json(['ok' => true] + $result, 201);
    }

    private function authorizeBridge(Request $request): void
    {
        $bridgeToken = (string) config('services.whatsapp.bridge_token');
        abort_if($bridgeToken === '', 503, 'WhatsApp local bridge belum dikonfigurasi.');
        abort_unless(hash_equals($bridgeToken, (string) $request->header('X-WhatsApp-Bridge-Token')), 401);
    }

    private function storePhoto(?string $encoded, ?string $mime, WorkOrder $workOrder, User $uploader): ?string
    {
        if (! $encoded) {
            return null;
        }

        $contents = base64_decode($encoded, true);
        if (! $contents || strlen($contents) > 5 * 1024 * 1024) {
            throw ValidationException::withMessages(['photo_base64' => 'Foto tidak valid atau ukurannya melebihi 5 MB.']);
        }

        $extension = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime ?? ''] ?? null;
        if (! $extension || (new \finfo(FILEINFO_MIME_TYPE))->buffer($contents) !== $mime) {
            throw ValidationException::withMessages(['photo_base64' => 'Format foto harus JPG, PNG, atau WebP.']);
        }

        $path = 'whatsapp-complaints/'.$workOrder->id.'/'.Str::uuid().'.'.$extension;
        Storage::disk('local')->put($path, $contents);
        WorkOrderAttachment::create([
            'work_order_id' => $workOrder->id,
            'uploaded_by' => $uploader->id,
            'report_id' => null,
            'file_path' => $path,
            'original_name' => 'foto-komplain.'.$extension,
            'mime_type' => $mime,
            'file_size' => strlen($contents),
        ]);

        return $path;
    }
}
