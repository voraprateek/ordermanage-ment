<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\SalesReportRequest;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;

class SalesReportController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService
    ) {}

    public function topProducts(SalesReportRequest $request): JsonResponse
    {
        $data = $request->validated();

        $products = $this->orderService->getTopSellingProducts(
            $data['date_from'],
            $data['date_to']
        );

        return response()->json([
            'success' => true,
            'message' => 'Top selling products retrieved successfully.',
            'data' => $products,
        ]);
    }
}