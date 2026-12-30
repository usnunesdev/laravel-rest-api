<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'q' => ['sometimes', 'string', 'max:160'],
            'category_id' => ['sometimes', 'integer', 'min:1'],
            'active' => ['sometimes', 'boolean'],
            'min_price_cents' => ['sometimes', 'integer', 'min:0'],
            'max_price_cents' => ['sometimes', 'integer', 'min:0', 'gte:min_price_cents'],
            'sort' => ['sometimes', 'string', Rule::in(['name', '-name', 'price_cents', '-price_cents', 'created_at', '-created_at'])],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }
}
