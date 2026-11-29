<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\ProductStatus;
use App\Enums\UserRole;
use App\Jobs\SendOrderConfirmationEmail;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function listOrdersForUser(User $user): LengthAwarePaginator
    {
        return Order::with('items.product')
            ->when($user->role !== UserRole::Admin, fn ($q) => $q->where('user_id', $user->id))
            ->latest()
            ->paginate(15);
    }

    public function placeOrder(User $user, array $items): Order
    {
        $order = DB::transaction(function () use ($user, $items) {
            $total = 0;
            $orderItemsData = [];

            // Deadlock se bachne ke liye product_id ke hisab se sort karke lock lagayein
            $sortedItems = collect($items)->sortBy('product_id');

            foreach ($sortedItems as $item) {
                $product = Product::where('id', $item['product_id'])
                    ->where('status', ProductStatus::Active)
                    ->lockForUpdate()
                    ->first();

                if (!$product) {
                    throw ValidationException::withMessages([
                        'items' => ["Product ID {$item['product_id']} is inactive or unavailable."],
                    ]);
                }

                if ($product->stock_quantity < $item['quantity']) {
                    throw ValidationException::withMessages([
                        'items' => ["Insufficient stock for product '{$product->name}'. Available: {$product->stock_quantity}."],
                    ]);
                }

                $product->decrement('stock_quantity', $item['quantity']);

                $lineTotal = $product->price * $item['quantity'];
                $total += $lineTotal;

                $orderItemsData[] = [
                    'product_id' => $product->id,
                    'quantity'   => $item['quantity'],
                    'unit_price' => $product->price, // Order ke waqt ki price save hogi
                ];
            }

            $order = $user->orders()->create([
                'total_amount' => $total,
                'status'       => OrderStatus::Pending,
            ]);

            $order->items()->createMany($orderItemsData);

            return $order;
        });

        // Transaction commit hone ke baad hi email job dispatch karein
        SendOrderConfirmationEmail::dispatch($order);

        return $order->load('items.product');
    }
}
