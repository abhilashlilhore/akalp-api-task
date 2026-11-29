<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentWebhookTest extends TestCase
{
    use RefreshDatabase;

    public function test_webhook_with_wrong_signature_is_rejected(): void
    {
        config(['services.payment.webhook_secret' => 'test_secret_123']);

        $customer = User::factory()->create(['role' => UserRole::Customer]);
        $order = Order::create([
            'user_id'      => $customer->id,
            'total_amount' => 200.00,
            'status'       => OrderStatus::Pending,
        ]);

        $payload = [
            'order_id'       => $order->id,
            'transaction_id' => 'txn_abc_001',
            'status'         => 'paid',
        ];

        $response = $this->postJson('/api/webhooks/payment', $payload, [
            'X-Signature' => 'wrong_invalid_signature',
        ]);

        $response->assertUnauthorized()
            ->assertJsonPath('success', false);

        $this->assertDatabaseHas('orders', [
            'id'     => $order->id,
            'status' => OrderStatus::Pending->value,
        ]);
    }

    public function test_valid_webhook_marks_order_paid_and_duplicate_is_idempotent(): void
    {
        $secret = 'test_secret_123';
        config(['services.payment.webhook_secret' => $secret]);

        $customer = User::factory()->create(['role' => UserRole::Customer]);
        $order1 = Order::create([
            'user_id'      => $customer->id,
            'total_amount' => 200.00,
            'status'       => OrderStatus::Pending,
        ]);
        $order2 = Order::create([
            'user_id'      => $customer->id,
            'total_amount' => 300.00,
            'status'       => OrderStatus::Pending,
        ]);

        // 1. First webhook call -> Marks order1 paid
        $payload1 = [
            'order_id'       => $order1->id,
            'transaction_id' => 'txn_unique_999',
            'status'         => 'paid',
        ];
        $raw1 = json_encode($payload1);
        $sig1 = hash_hmac('sha256', $raw1, $secret);

        $this->call('POST', '/api/webhooks/payment', [], [], [], [
            'CONTENT_TYPE'     => 'application/json',
            'HTTP_ACCEPT'      => 'application/json',
            'HTTP_X_SIGNATURE' => $sig1,
        ], $raw1)->assertOk();

        $this->assertDatabaseHas('orders', [
            'id'             => $order1->id,
            'status'         => OrderStatus::Paid->value,
            'transaction_id' => 'txn_unique_999',
        ]);

        // 2. Repeated webhook with same transaction_id targeting another order -> Does nothing
        $payload2 = [
            'order_id'       => $order2->id,
            'transaction_id' => 'txn_unique_999',
            'status'         => 'paid',
        ];
        $raw2 = json_encode($payload2);
        $sig2 = hash_hmac('sha256', $raw2, $secret);

        $this->call('POST', '/api/webhooks/payment', [], [], [], [
            'CONTENT_TYPE'     => 'application/json',
            'HTTP_ACCEPT'      => 'application/json',
            'HTTP_X_SIGNATURE' => $sig2,
        ], $raw2)->assertOk()
          ->assertJsonPath('message', 'Webhook already processed (idempotent).');

        // order2 must remain pending
        $this->assertDatabaseHas('orders', [
            'id'     => $order2->id,
            'status' => OrderStatus::Pending->value,
        ]);
    }
}
