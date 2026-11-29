<?php

namespace App\Http\Requests\Product;

use App\Enums\ProductStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $productId = $this->route('product')?->id;

        return [
            'name'           => ['sometimes', 'string', 'max:255'],
            'sku'            => ['sometimes', 'string', 'max:100', Rule::unique('products', 'sku')->ignore($productId)],
            'price'          => ['sometimes', 'numeric', 'min:0.01'],
            'stock_quantity' => ['sometimes', 'integer', 'min:0'],
            'status'         => ['sometimes', Rule::enum(ProductStatus::class)],
        ];
    }
}
