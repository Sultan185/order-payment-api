<?php

namespace App\Http\Requests\Payment;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProcessPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $supportedMethods = app(\App\Payment\PaymentGatewayManager::class)->getSupportedMethods();

        return [
            'payment_method' => ['required', 'string', Rule::in($supportedMethods)],
        ];
    }

    public function messages(): array
    {
        $supportedMethods = implode(', ', app(\App\Payment\PaymentGatewayManager::class)->getSupportedMethods());

        return [
            'payment_method.in' => "The payment method must be one of: {$supportedMethods}.",
        ];
    }
}
