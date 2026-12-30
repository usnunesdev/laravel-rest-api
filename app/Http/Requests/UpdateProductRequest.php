<?php

namespace App\Http\Requests;

use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProductRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('sku'))) {
            $this->merge(['sku' => mb_strtoupper(trim($this->input('sku')))]);
        }
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        /** @var Product $product */
        $product = $this->route('product');
        $required = $this->isMethod('PUT') ? 'required' : 'sometimes';

        return [
            'name' => [$required, 'string', 'max:160'],
            'sku' => [$required, 'string', 'max:64', 'regex:/^[A-Z0-9][A-Z0-9._-]*$/', Rule::unique('products', 'sku')->ignore($product)],
            'category_id' => [$required, 'integer', Rule::exists('categories', 'id')->where('active', true)],
            'price_cents' => [$required, 'integer', 'min:0', 'max:2147483647'],
            'active' => [$required, 'boolean'],
            'stock' => ['prohibited'],
        ];
    }

    public function after(): array
    {
        return [function ($validator): void {
            if ($this->isMethod('PATCH') && $this->safe()->all() === []) {
                $validator->errors()->add('name', 'Informe ao menos um campo para alteração.');
            }
        }];
    }
}
