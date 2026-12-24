<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ProductUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        // Comme dans le LAB, PUT et PATCH acceptent une mise à jour partielle.
        return [
            'name' => 'sometimes|required|string|max:255',
            'description' => 'sometimes|nullable|string',
            'price' => 'sometimes|required|numeric|min:0|max:999999.99|decimal:0,2',
            'quantity' => 'sometimes|required|integer|min:0|max:2147483647',
            'category_id' => 'sometimes|nullable|integer|exists:categories,id',
        ];
    }
}
