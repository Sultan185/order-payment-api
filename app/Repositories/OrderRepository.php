<?php

namespace App\Repositories;

use App\Models\Order;
use App\Repositories\Contracts\OrderRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class OrderRepository implements OrderRepositoryInterface
{
    public function __construct(private readonly Order $model) {}

    public function paginate(array $filters, int $perPage = 15): LengthAwarePaginator
    {
        return $this->model
            ->with('items')
            ->withCount('payments')
            ->when(isset($filters['status']), fn ($q) => $q->where('status', $filters['status']))
            ->when(isset($filters['user_id']), fn ($q) => $q->where('user_id', $filters['user_id']))
            ->latest()
            ->paginate($perPage);
    }

    public function findById(int $id): Order
    {
        return $this->model
            ->with(['items', 'payments', 'user'])
            ->findOrFail($id);
    }

    public function create(array $data): Order
    {
        return $this->model->create($data);
    }

    public function update(Order $order, array $data): Order
    {
        $order->update($data);

        return $order->fresh(['items', 'payments']);
    }

    public function delete(Order $order): bool
    {
        return (bool) $order->delete();
    }
}
