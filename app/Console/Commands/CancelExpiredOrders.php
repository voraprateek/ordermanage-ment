<?php

namespace App\Console\Commands;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CancelExpiredOrders extends Command
{
    protected $signature = 'orders:cancel-expired';

    protected $description = 'Cancel pending orders older than 30 minutes and restore stock';

    public function handle(): int
    {
        $cutoff = now()->subMinutes(30);
        $cancelledCount = 0;

        Order::query()
            ->where('status', OrderStatus::PENDING->value)
            ->where('created_at', '<=', $cutoff)
            ->select('id')
            ->chunkById(100, function ($orders) use ($cutoff, &$cancelledCount) {
                foreach ($orders as $orderRecord) {
                    $cancelled = DB::transaction(function () use ($orderRecord, $cutoff) {
                        $order = Order::query()
                            ->whereKey($orderRecord->id)
                            ->lockForUpdate()
                            ->first();

                        // Recheck status because payment may have completed
                        // after the initial query.
                        if (
                            ! $order ||
                            $order->status !== OrderStatus::PENDING ||
                            $order->created_at->gt($cutoff)
                        ) {
                            return false;
                        }

                        $items = DB::table('order_items')
                            ->where('order_id', $order->id)
                            ->orderBy('product_id')
                            ->get();

                        foreach ($items as $item) {
                            DB::table('products')
                                ->where('id', $item->product_id)
                                ->lockForUpdate()
                                ->first();

                            DB::table('products')
                                ->where('id', $item->product_id)
                                ->increment('stock_quantity', $item->quantity);
                        }

                        $order->update([
                            'status' => OrderStatus::CANCELLED,
                        ]);

                        return true;
                    });

                    if ($cancelled) {
                        $cancelledCount++;
                    }
                }
            });

        $this->info("Cancelled {$cancelledCount} expired order(s).");

        return self::SUCCESS;
    }
}