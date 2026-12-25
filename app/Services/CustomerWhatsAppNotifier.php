<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\WhatsAppComplaint;
use App\Models\WorkOrder;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class CustomerWhatsAppNotifier
{
    public function send(Customer $customer, string $message, ?WorkOrder $workOrder = null): bool
    {
        $phone = preg_replace('/\D+/', '', (string) ($workOrder?->contact_phone ?: $customer->phone));
        if ($phone === '' && $workOrder) {
            $phone = preg_replace('/\D+/', '', (string) WhatsAppComplaint::query()
                ->where('work_order_id', $workOrder->id)
                ->where('customer_id', $customer->id)
                ->whereNotNull('sender_phone')
                ->where('sender_phone', '!=', '')
                ->latest('id')
                ->value('sender_phone'));
        }

        if ($phone === '') {
            Log::info('Notifikasi WhatsApp pelanggan dilewati karena nomor telepon tidak tersedia.', [
                'customer_id' => $customer->id,
                'work_order_id' => $workOrder?->id,
            ]);
            return false;
        }

        if (str_starts_with($phone, '0')) {
            $phone = '62'.substr($phone, 1);
        } elseif (str_starts_with($phone, '8')) {
            $phone = '62'.$phone;
        }

        try {
            $response = Http::acceptJson()
                ->withHeader('X-WhatsApp-Bridge-Token', (string) config('services.whatsapp.bridge_token'))
                ->timeout(4)
                ->post((string) config('services.whatsapp.notify_url'), [
                    'phone' => $phone,
                    'message' => $message,
                ]);

            if (! $response->successful()) {
                Log::warning('Pengiriman notifikasi WhatsApp pelanggan gagal.', [
                    'customer_id' => $customer->id,
                    'http_status' => $response->status(),
                ]);

                return false;
            }

            return true;
        } catch (Throwable $exception) {
            Log::warning('Bridge WhatsApp pelanggan tidak tersedia.', [
                'customer_id' => $customer->id,
                'error' => $exception->getMessage(),
            ]);

            return false;
        }
    }
}
