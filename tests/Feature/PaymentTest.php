<?php

use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Payment\Contracts\PaymentGatewayInterface;
use App\Payment\PaymentContext;
use App\Payment\PaymentGatewayManager;
use App\Payment\PaymentResult;

beforeEach(function () {
    $this->user  = User::factory()->create();
    $this->token = auth('api')->login($this->user);
});

// ── Helpers ──────────────────────────────────────────────────────────────────

function stubGateway(string $method, PaymentResult $result): void
{
    $gateway = Mockery::mock(PaymentGatewayInterface::class);
    $gateway->shouldReceive('getName')->andReturn($method);
    $gateway->shouldReceive('process')
        ->with(Mockery::type(PaymentContext::class))
        ->andReturn($result);

    $manager = new PaymentGatewayManager();
    $manager->register($gateway);

    app()->instance(PaymentGatewayManager::class, $manager);
}

function confirmedOrder(User $user, float $total = 100.00): Order
{
    return Order::factory()->for($user)->create([
        'status'       => 'confirmed',
        'total_amount' => $total,
    ]);
}

// ── Processing payments ───────────────────────────────────────────────────────

it('processes a successful payment for a confirmed order', function () {
    stubGateway('credit_card', PaymentResult::success('TXN-TEST-123'));

    $order = confirmedOrder($this->user);

    $this->withToken($this->token)
        ->postJson("/api/orders/{$order->id}/payments", ['payment_method' => 'credit_card'])
        ->assertOk()
        ->assertJsonPath('data.status', 'successful')
        ->assertJsonPath('data.transaction_reference', 'TXN-TEST-123');

    expect(Payment::where('order_id', $order->id)->where('status', 'successful')->exists())
        ->toBeTrue();
});

it('records a failed payment when the gateway declines', function () {
    stubGateway('paypal', PaymentResult::failure('Card declined by issuer.'));

    $order = confirmedOrder($this->user, 50.00);

    $this->withToken($this->token)
        ->postJson("/api/orders/{$order->id}/payments", ['payment_method' => 'paypal'])
        ->assertStatus(402)
        ->assertJsonPath('data.status', 'failed');

    expect(Payment::where('order_id', $order->id)->where('status', 'failed')->exists())
        ->toBeTrue();
});

it('rejects payment for a non-confirmed order', function () {
    stubGateway('credit_card', PaymentResult::success('TXN-X'));

    $order = Order::factory()->for($this->user)->create(['status' => 'pending']);

    $response = $this->withToken($this->token)
        ->postJson("/api/orders/{$order->id}/payments", ['payment_method' => 'credit_card'])
        ->assertUnprocessable();

    expect($response->json('message'))->toContain('confirmed');
});

it('rejects an unsupported payment method', function () {
    $order = confirmedOrder($this->user);

    $this->withToken($this->token)
        ->postJson("/api/orders/{$order->id}/payments", ['payment_method' => 'bitcoin'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('payment_method');
});

// ── Listing payments ──────────────────────────────────────────────────────────

it('lists all payments for a specific order', function () {
    $order = Order::factory()->for($this->user)->create();
    Payment::factory()->count(3)->for($order)->create();

    $this->withToken($this->token)
        ->getJson("/api/orders/{$order->id}/payments")
        ->assertOk()
        ->assertJsonCount(3, 'data');
});

it('lists payments scoped to the authenticated user', function () {
    $myOrder    = Order::factory()->for($this->user)->create();
    $otherOrder = Order::factory()->for(User::factory()->create())->create();

    Payment::factory()->count(2)->for($myOrder)->create();
    Payment::factory()->count(5)->for($otherOrder)->create();

    $response = $this->withToken($this->token)
        ->getJson('/api/payments')
        ->assertOk();

    expect($response->json('meta.total'))->toBe(2);
});

it('paginates payments with a configurable page size', function () {
    $order = Order::factory()->for($this->user)->create();
    Payment::factory()->count(5)->for($order)->create();

    $this->withToken($this->token)
        ->getJson('/api/payments?per_page=3')
        ->assertOk()
        ->assertJsonCount(3, 'data');
});

// ── Single payment ────────────────────────────────────────────────────────────

it('retrieves a single payment by id', function () {
    $order   = Order::factory()->for($this->user)->create();
    $payment = Payment::factory()->for($order)->create();

    $this->withToken($this->token)
        ->getJson("/api/payments/{$payment->id}")
        ->assertOk()
        ->assertJsonPath('data.id', $payment->id);
});
