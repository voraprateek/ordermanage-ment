<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'products' => [
                'required',
                'array',
                'min:1',
            ],

            'products.*.product_id' => [
                'required',
                'integer',
                'distinct',
                'exists:products,id',
            ],

            'products.*.quantity' => [
                'required',
                'integer',
                'min:1',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'products.required' => 'Please add at least one product.',
            'products.min' => 'An order must contain at least one product.',
            'products.*.product_id.required' => 'Product ID is required.',
            'products.*.product_id.distinct' => 'Duplicate products are not allowed.',
            'products.*.product_id.exists' => 'One or more selected products do not exist.',
            'products.*.quantity.required' => 'Product quantity is required.',
            'products.*.quantity.min' => 'Product quantity must be at least 1.',
        ];
    }
}
