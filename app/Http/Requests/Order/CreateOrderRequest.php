<?php

namespace App\Http\Requests\Order;

use Illuminate\Foundation\Http\FormRequest;

class CreateOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'customer_name'           => ['required', 'string', 'max:150'],
            'customer_email'          => ['required', 'email', 'max:255'],
            'customer_phone'          => ['nullable', 'string', 'max:20'],
            'notes'                   => ['nullable', 'string', 'max:1000'],
            'items'                   => ['required', 'array', 'min:1'],
            'items.*.product_name'    => ['required', 'string', 'max:255'],
            'items.*.quantity'        => ['required', 'integer', 'min:1'],
            'items.*.unit_price'      => ['required', 'numeric', 'min:0.01'],
        ];
    }
}
