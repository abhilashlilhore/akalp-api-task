<?php

namespace App\Console\Commands;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CancelExpiredOrders extends Command
{
    protected $signature = 'orders:cancel-expired';

    protected $description = 'Cancel pending orders older than 30 minutes and restore product stock';

    public function handle(): int
    {
        $expiredOrderIds = Order::where('status', OrderStatus::Pending)
            ->where('created_at', '<=', now()->subMinutes(30))
            ->pluck('id');

        $cancelledCount = 0;

        foreach ($expiredOrderIds as $orderId) {
            DB::transaction(function () use ($orderId, &$cancelledCount) {
                $order = Order::with('items')
                    ->where('id', $orderId)
                    ->where('status', OrderStatus::Pending)
                    ->lockForUpdate()
                    ->first();

                if (!$order) {
                    return;
                }

                foreach ($order->items as $item) {
                    Product::where('id', $item->product_id)
                        ->increment('stock_quantity', $item->quantity);
                }

                $order->update(['status' => OrderStatus::Cancelled]);
                $cancelledCount++;
            });
        }

        $this->info("Cancelled {$cancelledCount} expired order(s) and restored stock.");

        return self::SUCCESS;
    }
}
