<?php

namespace App\Services;

use App\Models\Product;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class ProductService
{
    /**
     * Get paginated products with optional search.
     */
    public function getProducts(
        User $user,
        array $filters
    ): LengthAwarePaginator {
        $query = Product::query();

        // Customers can only see active products.
        if ($user->role === 'customer') {
            $query->where('status', 'active');
        }

        if (!empty($filters['search'])) {
            $search = $filters['search'];

            $query->where(function (Builder $builder) use ($search): void {
                $builder->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%");
            });
        }

        return $query->latest()->paginate(
            (int) ($filters['per_page'] ?? 10)
        );
    }

    /**
     * Create a product.
     */
    public function createProduct(array $data): Product
    {
        return Product::create($data);
    }

    /**
     * Update a product.
     */
    public function updateProduct(Product $product, array $data): Product
    {
        $product->update($data);

        return $product->refresh();
    }

    /**
     * Soft delete a product.
     */
    public function deleteProduct(Product $product): bool
    {
        return (bool) $product->delete();
    }
}
