<?php

namespace App\Http\Controllers;

use App\Http\Requests\Payment\ProcessPaymentRequest;
use App\Http\Resources\PaymentResource;
use App\Models\Order;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Auth;

class PaymentController extends Controller
{
    public function __construct(private readonly PaymentService $paymentService) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = min((int) $request->query('per_page', 15), 100);

        return PaymentResource::collection(
            $this->paymentService->listAll($perPage, Auth::id())
        );
    }

    public function indexByOrder(Request $request, Order $order): AnonymousResourceCollection
    {
        $perPage = min((int) $request->query('per_page', 15), 100);

        return PaymentResource::collection($this->paymentService->listByOrder($order->id, $perPage));
    }

    public function show(Payment $payment): JsonResponse
    {
        $payment->loadMissing('order');

        return response()->json(['data' => new PaymentResource($payment)]);
    }

    public function process(ProcessPaymentRequest $request, Order $order): JsonResponse
    {
        $payment = $this->paymentService->process($order, $request->validated('payment_method'));

        $httpStatus = $payment->isSuccessful() ? 200 : 402;

        return response()->json([
            'message' => $payment->isSuccessful()
                ? 'Payment processed successfully.'
                : 'Payment processing failed.',
            'data' => new PaymentResource($payment),
        ], $httpStatus);
    }
}
