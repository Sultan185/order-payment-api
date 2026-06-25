<?php

use App\Models\User;

it('allows a user to register and returns a token', function () {
    $this->postJson('/api/auth/register', [
        'name'                  => 'John Doe',
        'email'                 => 'john@example.com',
        'password'              => 'password123',
        'password_confirmation' => 'password123',
    ])
    ->assertCreated()
    ->assertJsonStructure([
        'message', 'token', 'token_type',
        'user' => ['id', 'name', 'email'],
    ])
    ->assertJsonPath('token_type', 'bearer');

    expect(User::where('email', 'john@example.com')->exists())->toBeTrue();
});

it('rejects registration when email is already taken', function () {
    User::factory()->create(['email' => 'john@example.com']);

    $this->postJson('/api/auth/register', [
        'name'                  => 'Another John',
        'email'                 => 'john@example.com',
        'password'              => 'password123',
        'password_confirmation' => 'password123',
    ])
    ->assertUnprocessable()
    ->assertJsonValidationErrors('email');
});

it('rejects registration with mismatched passwords', function () {
    $this->postJson('/api/auth/register', [
        'name'                  => 'John Doe',
        'email'                 => 'john@example.com',
        'password'              => 'password123',
        'password_confirmation' => 'different',
    ])
    ->assertUnprocessable()
    ->assertJsonValidationErrors('password');
});

it('allows a registered user to log in', function () {
    User::factory()->create([
        'email'    => 'test@example.com',
        'password' => bcrypt('password123'),
    ]);

    $this->postJson('/api/auth/login', [
        'email'    => 'test@example.com',
        'password' => 'password123',
    ])
    ->assertOk()
    ->assertJsonStructure(['message', 'user', 'token', 'token_type'])
    ->assertJsonPath('token_type', 'bearer');
});

it('rejects login with wrong credentials', function () {
    User::factory()->create(['email' => 'test@example.com']);

    $this->postJson('/api/auth/login', [
        'email'    => 'test@example.com',
        'password' => 'wrong_password',
    ])
    ->assertUnauthorized()
    ->assertJsonPath('message', 'Invalid credentials.');
});

it('returns the authenticated user profile', function () {
    $user  = User::factory()->create();
    $token = auth('api')->login($user);

    $this->withToken($token)
        ->getJson('/api/auth/me')
        ->assertOk()
        ->assertJsonPath('user.email', $user->email);
});

it('refreshes the JWT token', function () {
    $user  = User::factory()->create();
    $token = auth('api')->login($user);

    $this->withToken($token)
        ->postJson('/api/auth/refresh')
        ->assertOk()
        ->assertJsonStructure(['token']);
});

it('logs out and invalidates the token', function () {
    $user  = User::factory()->create();
    $token = auth('api')->login($user);

    $this->withToken($token)
        ->postJson('/api/auth/logout')
        ->assertOk()
        ->assertJsonPath('message', 'Logged out successfully.');
});

it('blocks unauthenticated access to protected endpoints', function () {
    $this->getJson('/api/auth/me')->assertUnauthorized();
    $this->getJson('/api/orders')->assertUnauthorized();
    $this->getJson('/api/payments')->assertUnauthorized();
});
