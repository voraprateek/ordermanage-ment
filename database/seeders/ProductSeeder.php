<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $products = [
            [
                'name' => 'Laptop',
                'sku' => 'PROD-001',
                'price' => 55000.00,
                'stock_quantity' => 20,
                'status' => 'active',
            ],
            [
                'name' => 'Smartphone',
                'sku' => 'PROD-002',
                'price' => 25000.00,
                'stock_quantity' => 30,
                'status' => 'active',
            ],
            [
                'name' => 'Keyboard',
                'sku' => 'PROD-003',
                'price' => 1500.00,
                'stock_quantity' => 50,
                'status' => 'active',
            ],
            [
                'name' => 'Mouse',
                'sku' => 'PROD-004',
                'price' => 800.00,
                'stock_quantity' => 40,
                'status' => 'active',
            ],
            [
                'name' => 'Monitor',
                'sku' => 'PROD-005',
                'price' => 12000.00,
                'stock_quantity' => 15,
                'status' => 'active',
            ],
            [
                'name' => 'Headphones',
                'sku' => 'PROD-006',
                'price' => 2500.00,
                'stock_quantity' => 25,
                'status' => 'inactive',
            ],
        ];

        foreach ($products as $product) {
            Product::updateOrCreate(
                ['sku' => $product['sku']],
                $product
            );
        }
    }
}
