<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ProductStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0|max:999999.99|decimal:0,2',
            'quantity' => 'required|integer|min:0|max:2147483647',
            'category_id' => 'nullable|integer|exists:categories,id',
        ];
    }
}
