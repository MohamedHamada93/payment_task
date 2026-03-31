<?php

namespace App\Http\Resources;

use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'created_at' => $this->formatCreatedAt($this->created_at),
        ];
    }

    private function formatCreatedAt(?CarbonInterface $value): ?string
    {
        return $value?->format('j/n/Y g:i a');
    }
}
