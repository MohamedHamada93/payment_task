<?php

namespace App\Http\Resources;

use App\Enums\OrderStatus;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $status = $this->status instanceof OrderStatus
            ? $this->status->value
            : $this->status;

        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'status' => $status,
            'total_amount' => $this->total_amount,
            'items' => OrderItemResource::collection($this->whenLoaded('items')),
            'payments_count' => $this->whenCounted('payments'),
            'created_at' => $this->formatCreatedAt($this->created_at),
        ];
    }

    private function formatCreatedAt(?CarbonInterface $value): ?string
    {
        return $value?->format('j/n/Y g:i a');
    }
}
