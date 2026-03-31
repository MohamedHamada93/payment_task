<?php

namespace App\Services\Payments\Gateways;

use App\Contracts\Payments\PaymentGatewayInterface;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\PaymentGatewayConfig;
use Illuminate\Support\Str;

class CreditCardGateway implements PaymentGatewayInterface
{
    public function process(Order $order, PaymentGatewayConfig $gatewayConfig): array
    {
        $config = $gatewayConfig->config ?? [];
        $shouldFail = (bool) ($config['simulate_failure'] ?? false);

        return [
            'status' => $shouldFail ? PaymentStatus::Failed : PaymentStatus::Successful,
            'transaction_id' => $shouldFail ? null : 'CC-'.Str::upper(Str::random(12)),
            'failure_reason' => $shouldFail ? 'Credit card transaction was declined.' : null,
            'processed_at' => now(),
        ];
    }
}
