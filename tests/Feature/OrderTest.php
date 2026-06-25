<?php

use App\Models\Order;
use App\Models\Payment;
use App\Models\User;

beforeEach(function () {
    $this->user  = User::factory()->create();
    $this->token = auth('api')->login($this->user);
});

// ── Helpers ──────────────────────────────────────────────────────────────────

function orderPayload(array $overrides = []): array
{
    return array_merge([
        'customer_name'  => 'Jane Doe',
        'customer_email' => 'jane@example.com',
        'customer_phone' => '+1234567890',
        'items'          => [
            ['product_name' => 'Widget A', 'quantity' => 2, 'unit_price' => 25.00],
            ['product_name' => 'Widget B', 'quantity' => 1, 'unit_price' => 50.00],
        ],
    ], $overrides);
}

// ── Creating orders ───────────────────────────────────────────────────────────

it('creates an order and auto-calculates the total', function () {
    $this->withToken($this->token)
        ->postJson('/api/orders', orderPayload())
        ->assertCreated()
        ->assertJsonPath('data.status', 'pending')
        ->assertJsonStructure(['data' => ['id', 'customer_name', 'items', 'total_amount', 'status']]);

    expect(Order::where('customer_email', 'jane@example.com')->exists())->toBeTrue()
        ->and(Order::first()->items()->count())->toBe(2);
});

it('rejects order creation without items', function () {
    $this->withToken($this->token)
        ->postJson('/api/orders', orderPayload(['items' => []]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('items');
});

it('rejects order creation with invalid item price', function () {
    $this->withToken($this->token)
        ->postJson('/api/orders', orderPayload([
            'items' => [['product_name' => 'X', 'quantity' => 1, 'unit_price' => 0]],
        ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('items.0.unit_price');
});

// ── Listing orders ────────────────────────────────────────────────────────────

it('returns paginated orders scoped to the authenticated user', function () {
    Order::factory()->count(5)->for($this->user)->create();
    Order::factory()->count(3)->create();

    $response = $this->withToken($this->token)
        ->getJson('/api/orders?per_page=3')
        ->assertOk()
        ->assertJsonStructure(['data', 'meta', 'links']);

    expect($response->json('data'))->toHaveCount(3)
        ->and($response->json('meta.total'))->toBe(5);
});

it('filters orders by status', function () {
    Order::factory()->for($this->user)->create(['status' => 'confirmed']);
    Order::factory()->for($this->user)->create(['status' => 'pending']);

    $response = $this->withToken($this->token)
        ->getJson('/api/orders?status=confirmed')
        ->assertOk();

    collect($response->json('data'))->each(
        fn ($order) => expect($order['status'])->toBe('confirmed')
    );
});

it('rejects invalid status filter', function () {
    $this->withToken($this->token)
        ->getJson('/api/orders?status=invalid')
        ->assertUnprocessable();
});

it('caps per_page at 100', function () {
    Order::factory()->count(5)->for($this->user)->create();

    $this->withToken($this->token)
        ->getJson('/api/orders?per_page=999')
        ->assertUnprocessable();
});

// ── Viewing a single order ────────────────────────────────────────────────────

it('shows a single order belonging to the user', function () {
    $order = Order::factory()->for($this->user)->create();

    $this->withToken($this->token)
        ->getJson("/api/orders/{$order->id}")
        ->assertOk()
        ->assertJsonPath('data.id', $order->id);
});

it('returns 403 when viewing another user\'s order', function () {
    $other = User::factory()->create();
    $order = Order::factory()->for($other)->create();

    $this->withToken($this->token)
        ->getJson("/api/orders/{$order->id}")
        ->assertForbidden();
});

// ── Updating orders ───────────────────────────────────────────────────────────

it('updates an order status', function () {
    $order = Order::factory()->for($this->user)->create(['status' => 'pending']);

    $this->withToken($this->token)
        ->putJson("/api/orders/{$order->id}", ['status' => 'confirmed'])
        ->assertOk()
        ->assertJsonPath('data.status', 'confirmed');
});

it('returns 403 when updating another user\'s order', function () {
    $order = Order::factory()->for(User::factory()->create())->create();

    $this->withToken($this->token)
        ->putJson("/api/orders/{$order->id}", ['status' => 'confirmed'])
        ->assertForbidden();
});

it('correctly updates items and recalculates total', function () {
    $order = Order::factory()->for($this->user)->create();

    $this->withToken($this->token)
        ->putJson("/api/orders/{$order->id}", [
            'items' => [
                ['product_name' => 'New Item', 'quantity' => 3, 'unit_price' => 10.00],
            ],
        ])
        ->assertOk();

    expect($order->fresh()->total_amount)->toBe('30.00');
});

// ── Deleting orders ───────────────────────────────────────────────────────────

it('soft-deletes an order with no payments', function () {
    $order = Order::factory()->for($this->user)->create();

    $this->withToken($this->token)
        ->deleteJson("/api/orders/{$order->id}")
        ->assertOk();

    $this->assertSoftDeleted('orders', ['id' => $order->id]);
});

it('cannot delete an order that has payments', function () {
    $order = Order::factory()->for($this->user)->create();
    Payment::factory()->for($order)->create();

    $this->withToken($this->token)
        ->deleteJson("/api/orders/{$order->id}")
        ->assertUnprocessable();

    $this->assertDatabaseHas('orders', ['id' => $order->id, 'deleted_at' => null]);
});

it('returns 403 when deleting another user\'s order', function () {
    $order = Order::factory()->for(User::factory()->create())->create();

    $this->withToken($this->token)
        ->deleteJson("/api/orders/{$order->id}")
        ->assertForbidden();
});
