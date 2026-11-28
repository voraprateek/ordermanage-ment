<?php

namespace App\Http\Controllers\Api\V1;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;

use App\Http\Requests\Api\V1\OrderIndexRequest;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class OrderController extends Controller
{
    use AuthorizesRequests;
    public function __construct(
        private readonly OrderService $orderService
    ) {}

    /**
     * List orders.
     */
    public function index(
        OrderIndexRequest $request
    ): AnonymousResourceCollection {
        $user = $request->user();

        abort_unless($user instanceof User, 401);

        $this->authorize('viewAny', \App\Models\Order::class);

        $orders = $this->orderService->getOrders(
            $user,
            (int) $request->validated('per_page', 10)
        );

        return OrderResource::collection($orders);
    }

    /**
     * Show order details.
     */
    public function show(
        \App\Models\Order $order
    ): OrderResource {
        $this->authorize('view', $order);

        return new OrderResource(
            $order->load('items.product')
        );
    }

    public function store(StoreOrderRequest $request): JsonResponse
    {
        $user = $request->user();

        abort_unless($user instanceof User, 401);

        $order = $this->orderService->placeOrder(
            $user,
            $request->validated()['products']
        );

        return (new OrderResource($order))
            ->response()
            ->setStatusCode(201);
    }
}
