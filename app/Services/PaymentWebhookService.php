<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Support\Facades\DB;

class PaymentWebhookService
{
    public function verifySignature(string $rawPayload, string $signatureHeader): bool
    {
        $secret = (string) config('services.payment.webhook_secret');

        if ($secret === '' || $signatureHeader === '') {
            return false;
        }

        $expectedSignature = hash_hmac('sha256', $rawPayload, $secret);

        return hash_equals($expectedSignature, $signatureHeader);
    }

    public function handlePayment(array $data): bool
    {
        return DB::transaction(function () use ($data) {
            // Idempotency check: agar transaction_id pehle process ho chuki hai toh kuch na karein
            if (Order::where('transaction_id', $data['transaction_id'])->exists()) {
                return false;
            }

            $order = Order::where('id', $data['order_id'])->lockForUpdate()->firstOrFail();

            // Agar order already paid ya cancelled hai toh duplicate update na karein
            if ($order->status !== OrderStatus::Pending) {
                return false;
            }

            $order->update([
                'status'         => OrderStatus::Paid,
                'transaction_id' => $data['transaction_id'],
            ]);

            return true;
        });
    }
}
