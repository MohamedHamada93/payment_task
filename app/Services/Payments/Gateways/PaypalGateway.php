<?php

namespace App\Services\Payments\Gateways;

use App\Contracts\Payments\PaymentGatewayInterface;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\PaymentGatewayConfig;
use Illuminate\Support\Str;

class PaypalGateway implements PaymentGatewayInterface
{
    public function process(Order $order, PaymentGatewayConfig $gatewayConfig): array
    {
        $config = $gatewayConfig->config ?? [];
        $shouldFail = (bool) ($config['simulate_failure'] ?? false);

        return [
            'status' => $shouldFail ? PaymentStatus::Failed : PaymentStatus::Successful,
            'transaction_id' => $shouldFail ? null : 'PP-'.Str::upper(Str::random(12)),
            'failure_reason' => $shouldFail ? 'PayPal could not authorize the payment.' : null,
            'processed_at' => now(),
        ];
    }
}
