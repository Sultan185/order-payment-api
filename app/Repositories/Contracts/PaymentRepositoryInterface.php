<?php

namespace App\Repositories\Contracts;

use App\Models\Payment;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface PaymentRepositoryInterface
{
    public function paginateByOrder(int $orderId, int $perPage = 15): LengthAwarePaginator;

    public function paginate(int $perPage = 15, ?int $userId = null): LengthAwarePaginator;

    public function findById(int $id): Payment;

    public function create(array $data): Payment;

    public function update(Payment $payment, array $data): Payment;
}
