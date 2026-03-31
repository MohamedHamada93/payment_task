<?php

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\PaymentGatewayConfig;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tymon\JWTAuth\Facades\JWTAuth;

uses(DatabaseTransactions::class);

it('processes a payment for a confirmed order', function () {
    $user = User::factory()->create();
    $order = Order::query()->create([
        'user_id' => $user->id,
        'status' => OrderStatus::Confirmed,
        'total_amount' => '225.50',
    ]);

    PaymentGatewayConfig::query()->updateOrCreate([
        'gateway_name' => 'credit_card',
    ], [
        'gateway_name' => 'credit_card',
        'display_name' => 'Credit Card',
        'is_active' => true,
        'config' => ['merchant_id' => 'cc-demo'],
    ]);

    $response = authHeaders($this, $user)->postJson('/api/payments/process', [
        'order_id' => $order->id,
        'gateway' => 'credit_card',
    ]);

    $response
        ->assertCreated()
        ->assertJsonPath('data.order_id', $order->id)
        ->assertJsonPath('data.gateway', 'credit_card')
        ->assertJsonPath('data.amount', '225.50')
        ->assertJsonPath('data.status', PaymentStatus::Successful->value);

    $this->assertDatabaseHas('payments', [
        'order_id' => $order->id,
        'gateway' => 'credit_card',
        'amount' => '225.50',
        'status' => PaymentStatus::Successful->value,
    ]);
});

it('rejects payment for non confirmed orders', function () {
    $user = User::factory()->create();
    $order = Order::query()->create([
        'user_id' => $user->id,
        'status' => OrderStatus::Pending,
        'total_amount' => '120.00',
    ]);

    PaymentGatewayConfig::query()->updateOrCreate([
        'gateway_name' => 'credit_card',
    ], [
        'gateway_name' => 'credit_card',
        'display_name' => 'Credit Card',
        'is_active' => true,
        'config' => ['merchant_id' => 'cc-demo'],
    ]);

    $response = authHeaders($this, $user)->postJson('/api/payments/process', [
        'order_id' => $order->id,
        'gateway' => 'credit_card',
    ]);

    $response
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['order_id']);

    expect($order->payments()->count())->toBe(0);
});

it('rejects inactive gateways', function () {
    $user = User::factory()->create();
    $order = Order::query()->create([
        'user_id' => $user->id,
        'status' => OrderStatus::Confirmed,
        'total_amount' => '99.99',
    ]);

    PaymentGatewayConfig::query()->updateOrCreate([
        'gateway_name' => 'paypal',
    ], [
        'gateway_name' => 'paypal',
        'display_name' => 'PayPal',
        'is_active' => false,
        'config' => ['merchant_id' => 'paypal-demo'],
    ]);

    $response = authHeaders($this, $user)->postJson('/api/payments/process', [
        'order_id' => $order->id,
        'gateway' => 'paypal',
    ]);

    $response
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['gateway']);

    expect($order->payments()->count())->toBe(0);
});

function authHeaders(object $testCase, User $user): object
{
    $token = JWTAuth::fromUser($user);

    return $testCase->withHeaders([
        'Accept' => 'application/json',
        'Authorization' => 'Bearer '.$token,
    ]);
}
