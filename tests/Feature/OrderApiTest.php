<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Jobs\SendOrderConfirmationEmail;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class OrderApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_placing_order_reduces_stock_and_exceeding_stock_returns_422(): void
    {
        Queue::fake();

        $customer = User::factory()->create(['role' => UserRole::Customer]);
        $product = Product::factory()->create(['stock_quantity' => 5, 'price' => 100.00]);
/** @var User $customer */
        // 1. Valid order (3 items) -> stock 2 bachega
        $response = $this->actingAs($customer, 'sanctum')
            ->postJson('/api/orders', [
                'items' => [
                    ['product_id' => $product->id, 'quantity' => 3],
                ],
            ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.total_amount', '300.00');

        $this->assertDatabaseHas('products', [
            'id'             => $product->id,
            'stock_quantity' => 2,
        ]);

        Queue::assertPushed(SendOrderConfirmationEmail::class);

        // 2. Exceeding stock (3 more items when only 2 left) -> 422 fail
        $failResponse = $this->actingAs($customer, 'sanctum')
            ->postJson('/api/orders', [
                'items' => [
                    ['product_id' => $product->id, 'quantity' => 3],
                ],
            ]);

        $failResponse->assertStatus(422)
            ->assertJsonPath('success', false);
    }

    public function test_customer_cannot_view_another_customers_order(): void
    {
        $customerA = User::factory()->create(['role' => UserRole::Customer]);
        $customerB = User::factory()->create(['role' => UserRole::Customer]);
/** @var User $customerB */
        $orderOfA = Order::create([
            'user_id'      => $customerA->id,
            'total_amount' => 150.00,
            'status'       => 'pending',
        ]);

        $response = $this->actingAs($customerB, 'sanctum')
            ->getJson("/api/orders/{$orderOfA->id}");

        $response->assertForbidden()
            ->assertJsonPath('success', false);
    }
}
