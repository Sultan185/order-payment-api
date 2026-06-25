<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Exceptions\OrderNotConfirmedException;
use App\Models\Order;
use App\Models\Payment;
use App\Payment\PaymentContext;
use App\Payment\PaymentGatewayManager;
use App\Repositories\Contracts\PaymentRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PaymentService
{
    public function __construct(
        private readonly PaymentRepositoryInterface $paymentRepository,
        private readonly PaymentGatewayManager      $gatewayManager,
    ) {}

    public function listByOrder(int $orderId, int $perPage = 15): LengthAwarePaginator
    {
        return $this->paymentRepository->paginateByOrder($orderId, $perPage);
    }

    public function listAll(int $perPage = 15, ?int $userId = null): LengthAwarePaginator
    {
        return $this->paymentRepository->paginate($perPage, $userId);
    }

    public function find(int $id): Payment
    {
        return $this->paymentRepository->findById($id);
    }

    public function process(Order $order, string $paymentMethod): Payment
    {
        if (! $order->isConfirmed()) {
            throw new OrderNotConfirmedException(
                'Payments can only be processed for orders in confirmed status. Current status: ' . $order->status->value
            );
        }

        return DB::transaction(function () use ($order, $paymentMethod) {
            $payment = $this->paymentRepository->create([
                'payment_id'     => 'PAY-' . strtoupper(Str::uuid()),
                'order_id'       => $order->id,
                'amount'         => $order->total_amount,
                'status'         => PaymentStatus::Pending,
                'payment_method' => $paymentMethod,
            ]);

            $gateway = $this->gatewayManager->resolve($paymentMethod);

            $context = new PaymentContext(
                paymentId: $payment->payment_id,
                orderId:   $order->id,
                amount:    (string) $order->total_amount,
                currency:  'USD',
            );

            $result = $gateway->process($context);

            return $this->paymentRepository->update($payment, [
                'status'                => $result->success ? PaymentStatus::Successful : PaymentStatus::Failed,
                'transaction_reference' => $result->transactionReference,
                'gateway_response'      => $result->rawResponse,
            ]);
        });
    }

    public function getSupportedMethods(): array
    {
        return $this->gatewayManager->getSupportedMethods();
    }
}
