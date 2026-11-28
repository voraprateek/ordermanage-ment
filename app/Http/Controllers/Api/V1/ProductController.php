<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ProductIndexRequest;
use App\Http\Requests\Api\V1\StoreProductRequest;
use App\Http\Requests\Api\V1\UpdateProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Services\ProductService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Log;
use Throwable;

use App\Models\User;

class ProductController extends Controller
{
    public function __construct(
        private readonly ProductService $productService
    ) {}

    /**
     * List products.
     */
    public function index(
        ProductIndexRequest $request
    ): AnonymousResourceCollection {
        $user = $request->user();

        abort_unless($user instanceof User, 401);

        $products = $this->productService->getProducts(
            $user,
            $request->validated()
        );

        return ProductResource::collection($products);
    }

    /**
     * Store a new product.
     */
    public function store(StoreProductRequest $request): JsonResponse
    {
        try {
            $product = $this->productService->createProduct(
                $request->validated()
            );

            return (new ProductResource($product))
                ->response()
                ->setStatusCode(201);

        } catch (Throwable $exception) {
            Log::error('Product creation failed.', [
                'exception' => $exception,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Unable to create product.',
                'data' => null,
            ], 500);
        }
    }

    /**
     * Show product details.
     */
    public function show(Product $product): ProductResource
    {
        if ($product->status !== 'active' &&
            request()->user()?->role === 'customer') {
            abort(404);
        }

        return new ProductResource($product);
    }

    /**
     * Update product.
     */
    public function update(
        UpdateProductRequest $request,
        Product $product
    ): JsonResponse {
        try {
            $updatedProduct = $this->productService->updateProduct(
                $product,
                $request->validated()
            );

            return (new ProductResource($updatedProduct))
                ->response();

        } catch (Throwable $exception) {
            Log::error('Product update failed.', [
                'product_id' => $product->id,
                'exception' => $exception,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Unable to update product.',
                'data' => null,
            ], 500);
        }
    }

    /**
     * Soft delete product.
     */
    public function destroy(Product $product): JsonResponse
    {
        try {
            $this->productService->deleteProduct($product);

            return response()->json([
                'success' => true,
                'message' => 'Product deleted successfully.',
                'data' => null,
            ]);

        } catch (Throwable $exception) {
            Log::error('Product deletion failed.', [
                'product_id' => $product->id,
                'exception' => $exception,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Unable to delete product.',
                'data' => null,
            ], 500);
        }
    }
}
