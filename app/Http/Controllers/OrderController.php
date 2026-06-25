<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Http\Requests\Order\CreateOrderRequest;
use App\Http\Requests\Order\UpdateOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function __construct(private readonly OrderService $orderService) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'status'   => ['nullable', Rule::enum(OrderStatus::class)],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $filters = array_filter([
            'status'  => $request->query('status'),
            'user_id' => Auth::id(),
        ]);

        $perPage = (int) $request->query('per_page', 15);

        return OrderResource::collection($this->orderService->list($filters, $perPage));
    }

    public function store(CreateOrderRequest $request): JsonResponse
    {
        $order = $this->orderService->create(
            array_merge($request->validated(), ['user_id' => Auth::id()])
        );

        return response()->json([
            'message' => 'Order created successfully.',
            'data'    => new OrderResource($order),
        ], 201);
    }

    public function show(Order $order): JsonResponse
    {
        $this->authorize('view', $order);

        $order->loadMissing(['items', 'payments', 'user']);

        return response()->json(['data' => new OrderResource($order)]);
    }

    public function update(UpdateOrderRequest $request, Order $order): JsonResponse
    {
        $this->authorize('update', $order);

        $updated = $this->orderService->update($order, $request->validated());

        return response()->json([
            'message' => 'Order updated successfully.',
            'data'    => new OrderResource($updated),
        ]);
    }

    public function destroy(Order $order): JsonResponse
    {
        $this->authorize('delete', $order);

        $this->orderService->delete($order);

        return response()->json(['message' => 'Order deleted successfully.']);
    }
}
