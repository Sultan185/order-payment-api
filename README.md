# Order & Payment Management API

A production-grade RESTful API built with Laravel 12 for managing customer orders and multi-gateway payment processing. Implements the Repository and Strategy design patterns for clean, testable, and extensible architecture.

## Tech Stack

| Component       | Technology                                  |
|-----------------|---------------------------------------------|
| Runtime         | PHP 8.4                                     |
| Framework       | Laravel 12                                  |
| Authentication  | JWT — `php-open-source-saver/jwt-auth`      |
| Database        | MySQL (configurable; SQLite for tests)       |
| Testing         | Pest v4 + pest-plugin-laravel               |
| Money Handling  | bcmath extension (no floating-point errors) |

---

## Quick Start

### 1. Install Dependencies

```bash
composer install
```

### 2. Configure Environment

```bash
cp .env.example .env
php artisan key:generate
php artisan jwt:secret
```

Open `.env` and set the following:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=order_payment_api
DB_USERNAME=root
DB_PASSWORD=secret

# Payment Gateways
CREDIT_CARD_API_KEY=your_cc_key
CREDIT_CARD_API_SECRET=your_cc_secret

PAYPAL_CLIENT_ID=your_paypal_client_id
PAYPAL_CLIENT_SECRET=your_paypal_client_secret
PAYPAL_MODE=sandbox

STRIPE_SECRET_KEY=sk_test_...
STRIPE_WEBHOOK_SECRET=whsec_...
```

### 3. Run Migrations & Start Server

```bash
php artisan migrate
php artisan serve
```

The API is available at `http://localhost:8000/api`.

---

## Running Tests

```bash
# All tests (52 tests, Unit + Feature)
php artisan test

# With coverage report
php artisan test --coverage
```

---

## API Reference

All protected endpoints require:

```
Authorization: Bearer <token>
Content-Type: application/json
Accept: application/json
```

### Authentication

| Method | Endpoint             | Auth | Description                          |
|--------|----------------------|------|--------------------------------------|
| POST   | `/auth/register`     | —    | Register and receive a JWT token     |
| POST   | `/auth/login`        | —    | Login and receive a JWT token        |
| POST   | `/auth/logout`       | ✓    | Invalidate the current token         |
| POST   | `/auth/refresh`      | ✓    | Issue a new token                    |
| GET    | `/auth/me`           | ✓    | Return the authenticated user        |

### Orders

| Method | Endpoint          | Auth | Description                                   |
|--------|-------------------|------|-----------------------------------------------|
| GET    | `/orders`         | ✓    | Paginated list of the current user's orders   |
| POST   | `/orders`         | ✓    | Create a new order                            |
| GET    | `/orders/{id}`    | ✓    | Get a single order                            |
| PUT    | `/orders/{id}`    | ✓    | Update an order (fields, items, or status)    |
| DELETE | `/orders/{id}`    | ✓    | Soft-delete an order (blocked if has payments)|

**Query parameters for** `GET /orders`:

| Parameter  | Type   | Description                                   |
|------------|--------|-----------------------------------------------|
| `status`   | string | Filter: `pending` \| `confirmed` \| `cancelled` |
| `per_page` | int    | Results per page (1–100, default 15)          |

### Payments

| Method | Endpoint                    | Auth | Description                              |
|--------|-----------------------------|------|------------------------------------------|
| GET    | `/payments`                 | ✓    | Paginated list of the current user's payments |
| GET    | `/payments/{id}`            | ✓    | Get a single payment                     |
| GET    | `/orders/{id}/payments`     | ✓    | All payments for a specific order        |
| POST   | `/orders/{id}/payments`     | ✓    | Process payment for a confirmed order    |

**Supported payment methods:** `credit_card`, `paypal`, `stripe`

---

## Example Requests

### Register

```bash
curl -s -X POST http://localhost:8000/api/auth/register \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "name": "John Doe",
    "email": "john@example.com",
    "password": "password123",
    "password_confirmation": "password123"
  }'
```

```json
{
  "message": "User registered successfully.",
  "user": { "id": 1, "name": "John Doe", "email": "john@example.com" },
  "token": "eyJ0eXAiOiJKV1QiLCJhbGci...",
  "token_type": "bearer"
}
```

### Create an Order

```bash
curl -s -X POST http://localhost:8000/api/orders \
  -H "Authorization: Bearer <token>" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "customer_name": "Jane Smith",
    "customer_email": "jane@example.com",
    "items": [
      { "product_name": "Widget A", "quantity": 2, "unit_price": 25.00 },
      { "product_name": "Widget B", "quantity": 1, "unit_price": 50.00 }
    ]
  }'
```

```json
{
  "message": "Order created successfully.",
  "data": {
    "id": 1,
    "customer_name": "Jane Smith",
    "total_amount": "100.00",
    "status": "pending",
    "items": [
      { "product_name": "Widget A", "quantity": 2, "unit_price": "25.00", "subtotal": "50.00" },
      { "product_name": "Widget B", "quantity": 1, "unit_price": "50.00", "subtotal": "50.00" }
    ]
  }
}
```

### Process a Payment

```bash
# First, confirm the order
curl -s -X PUT http://localhost:8000/api/orders/1 \
  -H "Authorization: Bearer <token>" \
  -H "Content-Type: application/json" \
  -d '{ "status": "confirmed" }'

# Then, process payment
curl -s -X POST http://localhost:8000/api/orders/1/payments \
  -H "Authorization: Bearer <token>" \
  -H "Content-Type: application/json" \
  -d '{ "payment_method": "stripe" }'
```

```json
{
  "message": "Payment processed successfully.",
  "data": {
    "id": 1,
    "payment_id": "PAY-550E8400-E29B-41D4-A716-446655440000",
    "amount": "100.00",
    "status": "successful",
    "payment_method": "stripe",
    "transaction_reference": "STRIPE-A1B2C3D4E5F6"
  }
}
```

---

## Business Rules

| Rule | Detail |
|------|--------|
| Payment eligibility | Only `confirmed` orders can be paid |
| Order deletion | Blocked if the order has any payment records |
| Order totals | Auto-calculated from line items using exact decimal arithmetic (bcmath) |
| Data isolation | Each user can only access their own orders and payments |
| Authorization | Accessing another user's order returns `403 Forbidden` |

---

## Error Responses

| Status | When |
|--------|------|
| `401 Unauthorized` | Missing or invalid JWT token |
| `403 Forbidden`    | Authenticated but not the resource owner |
| `404 Not Found`    | Resource does not exist |
| `422 Unprocessable`| Validation failure or business rule violation |
| `402 Payment Required` | Gateway declined the payment |
| `502 Bad Gateway`  | Payment gateway infrastructure error |

---

## Architecture Overview

```
app/
├── Enums/
│   ├── OrderStatus.php          # Backed enum: pending | confirmed | cancelled
│   └── PaymentStatus.php        # Backed enum: pending | successful | failed
├── Exceptions/
│   ├── GatewayException.php     # Infrastructure failures (gateway unreachable)
│   ├── OrderDeletionException.php
│   └── OrderNotConfirmedException.php
├── Http/
│   ├── Controllers/             # Thin — delegate all logic to services
│   ├── Requests/                # Form request classes with typed validation
│   └── Resources/               # JSON:API-style response transformation
├── Models/                      # Eloquent models with enum casts
├── Payment/
│   ├── Contracts/
│   │   └── PaymentGatewayInterface.php  # Strategy contract
│   ├── Gateways/
│   │   ├── CreditCardGateway.php
│   │   ├── PayPalGateway.php
│   │   └── StripeGateway.php
│   ├── PaymentContext.php        # Typed DTO passed to every gateway
│   ├── PaymentGatewayManager.php # Registry & resolver
│   └── PaymentResult.php        # Immutable value object for gateway results
├── Policies/
│   └── OrderPolicy.php          # Resource-level authorization
├── Repositories/
│   ├── Contracts/               # Repository interfaces
│   ├── OrderRepository.php
│   └── PaymentRepository.php
├── Services/
│   ├── OrderService.php         # Order CRUD + total recalculation
│   └── PaymentService.php       # Payment orchestration
└── Providers/
    ├── AppServiceProvider.php           # Policy registration
    ├── RepositoryServiceProvider.php    # Interface-to-implementation bindings
    └── PaymentServiceProvider.php       # Gateway registration
```

### Design Patterns

| Pattern          | Where                              | Why                                           |
|------------------|------------------------------------|-----------------------------------------------|
| Repository       | `Repositories/`                    | Decouples data access; swappable persistence  |
| Strategy         | `Payment/Gateways/`                | Add gateways without touching existing code   |
| Service Layer    | `Services/`                        | Keeps controllers thin; logic is reusable     |
| Value Object     | `Payment/PaymentResult.php`        | Immutable, type-safe gateway response         |
| DTO              | `Payment/PaymentContext.php`       | Typed, readonly payload for gateway calls     |
| Policy           | `Policies/OrderPolicy.php`         | Resource-level ownership authorization        |

---

## Adding a New Payment Gateway

The Strategy Pattern means you touch **exactly three files** and nothing else.

### Step 1 — Implement the Interface

```php
// app/Payment/Gateways/MpesaGateway.php
namespace App\Payment\Gateways;

use App\Exceptions\GatewayException;
use App\Payment\Contracts\PaymentGatewayInterface;
use App\Payment\PaymentContext;
use App\Payment\PaymentResult;
use Illuminate\Support\Str;

class MpesaGateway implements PaymentGatewayInterface
{
    public function __construct(
        private readonly string $consumerKey,
        private readonly string $consumerSecret,
    ) {}

    public function process(PaymentContext $context): PaymentResult
    {
        if (empty($this->consumerKey) || empty($this->consumerSecret)) {
            throw new GatewayException('M-Pesa gateway credentials are not configured.');
        }

        // Integrate with M-Pesa Daraja API here...

        return PaymentResult::success('MPESA-' . strtoupper(Str::random(10)), [
            'gateway'  => $this->getName(),
            'amount'   => $context->amount,
            'currency' => $context->currency,
        ]);
    }

    public function getName(): string
    {
        return 'mpesa';
    }
}
```

### Step 2 — Add Configuration

In `.env`:
```env
MPESA_CONSUMER_KEY=your_key
MPESA_CONSUMER_SECRET=your_secret
```

In `config/payment.php`:
```php
'mpesa' => [
    'consumer_key'    => env('MPESA_CONSUMER_KEY', ''),
    'consumer_secret' => env('MPESA_CONSUMER_SECRET', ''),
],
```

### Step 3 — Register the Gateway

In `app/Providers/PaymentServiceProvider.php`, add one line:

```php
$manager->register(new MpesaGateway(
    consumerKey:    config('payment.gateways.mpesa.consumer_key'),
    consumerSecret: config('payment.gateways.mpesa.consumer_secret'),
));
```

The gateway is immediately available. The validation in `ProcessPaymentRequest` picks up the new method automatically via `PaymentGatewayManager::getSupportedMethods()` — no further changes needed.

---

Built by [Mohamed Ashraf Sultan](https://sultan185.github.io/pro)
