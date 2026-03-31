<?php

namespace App\Contracts\Payments;

use App\Models\Order;
use App\Models\PaymentGatewayConfig;

interface PaymentGatewayInterface
{
    public function process(Order $order, PaymentGatewayConfig $gatewayConfig): array;
}
