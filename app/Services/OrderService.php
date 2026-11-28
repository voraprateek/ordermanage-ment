<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use App\Jobs\SendOrderConfirmationEmail;
use Illuminate\Support\Collection;

class OrderService
{
    /**
     * @param array<int, array{product_id: int, quantity: int}> $items
     */
    
    public function placeOrder(User $user, array $items): Order
    {
        $order = DB::transaction(function () use ($user, $items): Order {

            $productIds = array_column($items, 'product_id');

            $products = Product::query()
                ->whereIn('id', $productIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $totalInPaise = 0;
            $orderItems = [];

            foreach ($items as $item) {
                $product = $products->get($item['product_id']);

                if (
                    ! $product ||
                    $product->status !== 'active' ||
                    $product->stock_quantity < $item['quantity']
                ) {
                    throw ValidationException::withMessages([
                        'products' => [
                            "Insufficient stock or unavailable product: {$item['product_id']}.",
                        ],
                    ]);
                }

                $priceParts = explode('.', (string) $product->price);

                $rupees = (int) ($priceParts[0] ?? 0);

                $paise = (int) str_pad(
                    substr($priceParts[1] ?? '00', 0, 2),
                    2,
                    '0'
                );

                $unitPriceInPaise = ($rupees * 100) + $paise;

                $lineTotalInPaise = $unitPriceInPaise * $item['quantity'];

                $totalInPaise += $lineTotalInPaise;

                $orderItems[] = [
                    'product_id' => $product->id,
                    'quantity' => $item['quantity'],
                    'unit_price' => number_format(
                        $unitPriceInPaise / 100,
                        2,
                        '.',
                        ''
                    ),
                    'line_total' => number_format(
                        $lineTotalInPaise / 100,
                        2,
                        '.',
                        ''
                    ),
                ];

                $product->decrement(
                    'stock_quantity',
                    $item['quantity']
                );
            }

            $order = Order::query()->create([
                'user_id' => $user->id,
                'total_amount' => number_format(
                    $totalInPaise / 100,
                    2,
                    '.',
                    ''
                ),
                'status' => OrderStatus::PENDING,
            ]);

            $order->items()->createMany($orderItems);

            return $order->load('items.product');
        });

        // This executes only after the transaction commits.
        \Log::info('Order created successfully.', [
            'order_id' => $order->id,
        ]);

        // Dispatch confirmation email job.
        SendOrderConfirmationEmail::dispatch($order->id);

        return $order;
    }

    /**
     * Get paginated orders for the authenticated user.
     */
    public function getOrders(
        User $user,
        int $perPage = 10
    ): LengthAwarePaginator {
        $query = Order::query()
            ->with('items.product')
            ->latest();

        if ($user->role !== 'admin') {
            $query->where('user_id', $user->id);
        }

        return $query->paginate($perPage);
    }

    /**
     * Find an order with its items.
     */
    public function findOrder(int $orderId): Order
    {
        return Order::query()
            ->with('items.product')
            ->findOrFail($orderId);
    }

    public function getTopSellingProducts(
        string $dateFrom,
        string $dateTo
    ): Collection {
        return DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->whereIn('orders.status', ['paid', 'shipped'])
            ->whereBetween('orders.created_at', [
                $dateFrom . ' 00:00:00',
                $dateTo . ' 23:59:59',
            ])
            ->select(
                'products.id',
                'products.name',
                DB::raw('SUM(order_items.quantity) as total_quantity_sold'),
                DB::raw('SUM(order_items.line_total) as total_revenue')
            )
            ->groupBy('products.id', 'products.name')
            ->orderByDesc('total_quantity_sold')
            ->limit(5)
            ->get();
    }
}
