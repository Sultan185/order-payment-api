<?php

namespace App\Repositories;

use App\Models\Payment;
use App\Repositories\Contracts\PaymentRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class PaymentRepository implements PaymentRepositoryInterface
{
    public function __construct(private readonly Payment $model) {}

    public function paginateByOrder(int $orderId, int $perPage = 15): LengthAwarePaginator
    {
        return $this->model
            ->with('order')
            ->where('order_id', $orderId)
            ->latest()
            ->paginate($perPage);
    }

    public function paginate(int $perPage = 15, ?int $userId = null): LengthAwarePaginator
    {
        return $this->model
            ->with('order')
            ->when($userId, fn ($q) => $q->whereHas('order', fn ($q) => $q->where('user_id', $userId)))
            ->latest()
            ->paginate($perPage);
    }

    public function findById(int $id): Payment
    {
        return $this->model->with('order')->findOrFail($id);
    }

    public function create(array $data): Payment
    {
        return $this->model->create($data);
    }

    public function update(Payment $payment, array $data): Payment
    {
        $payment->update($data);

        return $payment->fresh('order');
    }
}
