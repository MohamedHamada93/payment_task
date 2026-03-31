<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentGatewayConfig;
use App\Models\User;
use App\Services\Payments\PaymentGatewayResolver;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    public function __construct(
        private readonly PaymentGatewayResolver $paymentGatewayResolver,
    ) {}

    public function getPayments(User $user, array $filters = []): LengthAwarePaginator
    {
        return Payment::query()
            ->with('order')
            ->whereHas('order', fn (Builder $query) => $query->where('user_id', $user->id))
            ->when(
                isset($filters['gateway']) && $filters['gateway'] !== null,
                fn (Builder $query) => $query->where('gateway', $filters['gateway']),
            )
            ->latest()
            ->paginate(15);
    }

    public function getOrderPayments(User $user, int $orderId): LengthAwarePaginator
    {
        $order = $this->resolveUserOrder($user, $orderId);

        return $order->payments()
            ->with('order')
            ->latest()
            ->paginate(15);
    }

    public function getPayment(User $user, int $paymentId): Payment
    {
        return Payment::query()
            ->with('order')
            ->whereKey($paymentId)
            ->whereHas('order', fn (Builder $query) => $query->where('user_id', $user->id))
            ->firstOrFail();
    }

    public function processPayment(User $user, array $data): Payment
    {
        return DB::transaction(function () use ($user, $data): Payment {
            $order = $this->resolveUserOrder($user, $data['order_id']);

            if ($order->status !== OrderStatus::Confirmed) {
                throw ValidationException::withMessages([
                    'order_id' => ['Payments can only be processed for confirmed orders.'],
                ]);
            }

            $gatewayName = $data['gateway'];
            $gatewayConfig = PaymentGatewayConfig::query()
                ->where('gateway_name', $gatewayName)
                ->first();

            if ($gatewayConfig === null) {
                throw ValidationException::withMessages([
                    'gateway' => ['The selected payment gateway does not exist.'],
                ]);
            }

            if (! $gatewayConfig->is_active) {
                throw ValidationException::withMessages([
                    'gateway' => ['The selected payment gateway is currently inactive.'],
                ]);
            }

            $gateway = $this->paymentGatewayResolver->resolve($gatewayName);
            $result = $gateway->process($order, $gatewayConfig);

            $payment = $order->payments()->create([
                'payment_reference' => 'PAY-'.Str::upper(Str::random(16)),
                'gateway' => $gatewayName,
                'status' => $result['status'],
                'amount' => $order->total_amount,
                'transaction_id' => $result['transaction_id'],
                'failure_reason' => $result['failure_reason'],
                'processed_at' => $result['processed_at'],
            ]);

            return $payment->load('order');
        });
    }

    private function resolveUserOrder(User $user, int $orderId): Order
    {
        return $user->orders()
            ->whereKey($orderId)
            ->firstOrFail();
    }
}
