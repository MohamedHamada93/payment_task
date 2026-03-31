<?php

namespace App\Services\Payments;

use App\Contracts\Payments\PaymentGatewayInterface;
use App\Services\Payments\Gateways\CreditCardGateway;
use App\Services\Payments\Gateways\PaypalGateway;
use Illuminate\Validation\ValidationException;

class PaymentGatewayResolver
{
    public function resolve(string $gateway): PaymentGatewayInterface
    {
        return match ($gateway) {
            'credit_card' => app(CreditCardGateway::class),
            'paypal' => app(PaypalGateway::class),
            default => throw ValidationException::withMessages([
                'gateway' => ['The selected payment gateway is not supported.'],
            ]),
        };
    }
}
