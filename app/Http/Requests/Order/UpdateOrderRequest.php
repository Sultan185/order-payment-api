<?php

namespace App\Http\Requests\Order;

use App\Enums\OrderStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'customer_name'           => ['sometimes', 'string', 'max:150'],
            'customer_email'          => ['sometimes', 'email', 'max:255'],
            'customer_phone'          => ['nullable', 'string', 'max:20'],
            'status'                  => ['sometimes', Rule::enum(OrderStatus::class)],
            'notes'                   => ['nullable', 'string', 'max:1000'],
            'items'                   => ['sometimes', 'array', 'min:1'],
            'items.*.product_name'    => ['required_with:items', 'string', 'max:255'],
            'items.*.quantity'        => ['required_with:items', 'integer', 'min:1'],
            'items.*.unit_price'      => ['required_with:items', 'numeric', 'min:0.01'],
        ];
    }
}
