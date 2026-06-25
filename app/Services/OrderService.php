<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Exceptions\OrderDeletionException;
use App\Models\Order;
use App\Repositories\Contracts\OrderRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class OrderService
{
    public function __construct(
        private readonly OrderRepositoryInterface $orderRepository,
    ) {}

    public function list(array $filters, int $perPage = 15): LengthAwarePaginator
    {
        return $this->orderRepository->paginate($filters, $perPage);
    }

    public function find(int $id): Order
    {
        return $this->orderRepository->findById($id);
    }

    public function create(array $data): Order
    {
        return DB::transaction(function () use ($data) {
            $order = $this->orderRepository->create([
                'user_id'        => $data['user_id'],
                'customer_name'  => $data['customer_name'],
                'customer_email' => $data['customer_email'],
                'customer_phone' => $data['customer_phone'] ?? null,
                'notes'          => $data['notes'] ?? null,
                'status'         => OrderStatus::Pending,
                'total_amount'   => '0.00',
            ]);

            $total    = '0.00';
            $itemRows = [];

            foreach ($data['items'] as $item) {
                $subtotal = bcmul((string) $item['quantity'], (string) $item['unit_price'], 2);
                $total    = bcadd($total, $subtotal, 2);

                $itemRows[] = [
                    'product_name' => $item['product_name'],
                    'quantity'     => $item['quantity'],
                    'unit_price'   => $item['unit_price'],
                    'subtotal'     => $subtotal,
                ];
            }

            $order->items()->createMany($itemRows);
            $order->update(['total_amount' => $total]);

            return $order->fresh(['items', 'payments']);
        });
    }

    public function update(Order $order, array $data): Order
    {
        return DB::transaction(function () use ($order, $data) {
            $scalarFields = ['customer_name', 'customer_email', 'customer_phone', 'status', 'notes'];

            $updateFields = collect($scalarFields)
                ->filter(fn ($key) => array_key_exists($key, $data))
                ->mapWithKeys(fn ($key) => [$key => $data[$key]])
                ->all();

            if (array_key_exists('items', $data)) {
                $order->items()->delete();

                $total    = '0.00';
                $itemRows = [];

                foreach ($data['items'] as $item) {
                    $subtotal = bcmul((string) $item['quantity'], (string) $item['unit_price'], 2);
                    $total    = bcadd($total, $subtotal, 2);

                    $itemRows[] = [
                        'product_name' => $item['product_name'],
                        'quantity'     => $item['quantity'],
                        'unit_price'   => $item['unit_price'],
                        'subtotal'     => $subtotal,
                    ];
                }

                $order->items()->createMany($itemRows);
                $updateFields['total_amount'] = $total;
            }

            return $this->orderRepository->update($order, $updateFields);
        });
    }

    public function delete(Order $order): void
    {
        if ($order->hasPayments()) {
            throw new OrderDeletionException('Cannot delete an order that has associated payments.');
        }

        $this->orderRepository->delete($order);
    }
}
