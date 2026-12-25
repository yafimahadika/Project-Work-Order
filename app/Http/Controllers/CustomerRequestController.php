<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Role;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderAttachment;
use App\Models\WorkOrderHistory;
use App\Services\CustomerWhatsAppNotifier;
use App\Services\CustomerIssueCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class CustomerRequestController extends Controller
{
    public function create(): View
    {
        $number = preg_replace('/\D+/', '', (string) config('services.whatsapp.customer_number'));
        if (str_starts_with($number, '0')) {
            $number = '62'.substr($number, 1);
        } elseif (str_starts_with($number, '8')) {
            $number = '62'.$number;
        }

        $whatsappUrl = strlen($number) >= 10 && strlen($number) <= 15
            ? 'https://wa.me/'.$number.'?text='.rawurlencode('Halo, saya ingin melaporkan kendala layanan MyRepublic.')
            : null;

        return view('customer-portal.index', [
            'serviceTypes' => CustomerIssueCatalog::active(),
            'whatsappUrl' => $whatsappUrl,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'service_number' => ['required', 'string', 'max:80'],
            'customer_name' => ['required', 'string', 'max:255'],
            'contact_phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+().\s-]+$/'],
            'issue_type' => ['required', 'string', 'max:100', Rule::exists('service_types', 'name')->where('is_active', true)],
            'description' => ['required', 'string', 'min:15', 'max:5000'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'contact_phone.regex' => 'Nomor WhatsApp hanya boleh berisi angka dan tanda +, spasi, kurung, atau strip.',
            'description.min' => 'Ceritakan kendala minimal 15 karakter agar tim kami bisa menindaklanjuti.',
            'photo.max' => 'Ukuran foto maksimal 5 MB.',
            'photo.mimes' => 'Foto harus berformat JPG, PNG, atau WebP.',
        ]);

        $serviceNumber = trim($validated['service_number']);
        $phone = preg_replace('/\D+/', '', $validated['contact_phone']);
        if (str_starts_with($phone, '0')) {
            $phone = '62'.substr($phone, 1);
        } elseif (str_starts_with($phone, '8')) {
            $phone = '62'.$phone;
        }

        if (strlen($phone) < 10 || strlen($phone) > 15) {
            throw ValidationException::withMessages([
                'contact_phone' => 'Masukkan nomor WhatsApp aktif dengan kode negara Indonesia, misalnya 0812… atau 62812…',
            ]);
        }

        $customer = Customer::query()
            ->where(fn ($query) => $query
                ->where('service_number', $serviceNumber)
                ->orWhere('customer_code', $serviceNumber))
            ->where('status', 'active')
            ->first();

        if (! $customer) {
            throw ValidationException::withMessages([
                'service_number' => 'ID layanan tidak ditemukan atau tidak aktif. Periksa kembali ID layanan atau ajukan laporan melalui WhatsApp Bot.',
            ]);
        }

        if (Str::lower(Str::squish($customer->name)) !== Str::lower(Str::squish($validated['customer_name']))) {
            throw ValidationException::withMessages([
                'customer_name' => 'Nama tidak cocok dengan ID layanan. Periksa penulisan nama terdaftar atau gunakan WhatsApp Bot.',
            ]);
        }

        $dispatcherRoleId = Role::query()->where('name', 'dispatcher')->value('id');
        $creator = User::query()
            ->where('role_id', $dispatcherRoleId)
            ->where('is_active', true)
            ->orderBy('id')
            ->first();

        if (! $creator) {
            throw ValidationException::withMessages([
                'request' => 'Laporan belum dapat dikirim karena layanan sedang tidak tersedia. Silakan coba kembali beberapa saat lagi.',
            ]);
        }

        $storedPath = null;
        try {
            $workOrder = DB::transaction(function () use ($validated, $customer, $creator, $phone, &$storedPath): WorkOrder {
                $workOrder = WorkOrder::create([
                    'wo_number' => 'WO-'.now()->format('ymd').'-'.Str::upper(Str::random(6)),
                    'customer_id' => $customer->id,
                    'created_by' => $creator->id,
                    'source_channel' => 'web',
                    'contact_phone' => $phone,
                    'title' => 'Komplain: '.$validated['issue_type'],
                    'work_type' => $validated['issue_type'],
                    'description' => trim($validated['description']),
                    'service_address' => trim(implode(', ', array_filter([
                        $customer->address,
                        $customer->city,
                        $customer->region,
                    ]))),
                    'priority' => 'normal',
                    'status' => 'pending_assignment',
                ]);

                WorkOrderHistory::create([
                    'work_order_id' => $workOrder->id,
                    'changed_by' => $creator->id,
                    'from_status' => null,
                    'to_status' => 'pending_assignment',
                    'notes' => 'Work Order dibuat pelanggan melalui Portal Web.',
                    'changed_at' => now(),
                ]);

                if ($validated['photo'] ?? null) {
                    $photo = $validated['photo'];
                    $storedPath = $photo->storeAs(
                        'customer-requests/'.$workOrder->id,
                        Str::uuid().'.'.$photo->extension(),
                        'local',
                    );

                    if (! $storedPath) {
                        throw new RuntimeException('Foto pendukung gagal disimpan.');
                    }

                    WorkOrderAttachment::create([
                        'work_order_id' => $workOrder->id,
                        'uploaded_by' => $creator->id,
                        'report_id' => null,
                        'file_path' => $storedPath,
                        'original_name' => Str::limit($photo->getClientOriginalName(), 180, ''),
                        'mime_type' => $photo->getMimeType(),
                        'file_size' => $photo->getSize(),
                    ]);
                }

                return $workOrder;
            });
        } catch (Throwable $exception) {
            if ($storedPath) {
                Storage::disk('local')->delete($storedPath);
            }

            throw $exception;
        }

        app(CustomerWhatsAppNotifier::class)->send(
            $customer,
            'Laporan Anda melalui Portal Web berhasil diterima dengan nomor Work Order '.$workOrder->wo_number.'. Dispatcher MyRepublic akan meninjau laporan dan mengatur penanganannya.',
            $workOrder,
        );

        return redirect()->route('customer-requests.create')->with('ticket', $workOrder->wo_number);
    }
}
