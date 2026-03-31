<?php

namespace App\Http\Resources;

use App\Enums\PaymentStatus;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $status = $this->status instanceof PaymentStatus
            ? $this->status->value
            : $this->status;

        return [
            'id' => $this->id,
            'payment_reference' => $this->payment_reference,
            'order_id' => $this->order_id,
            'gateway' => $this->gateway,
            'status' => $status,
            'amount' => $this->amount,
            'transaction_id' => $this->transaction_id,
            'failure_reason' => $this->failure_reason,
            'processed_at' => $this->formatDateTime($this->processed_at),
            'created_at' => $this->formatDateTime($this->created_at),
            'order' => $this->whenLoaded('order', fn () => [
                'id' => $this->order?->id,
                'status' => $this->order?->status?->value ?? $this->order?->status,
                'total_amount' => $this->order?->total_amount,
            ]),
        ];
    }

    private function formatDateTime(?CarbonInterface $value): ?string
    {
        return $value?->format('j/n/Y g:i a');
    }
}
