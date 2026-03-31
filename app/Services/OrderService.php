<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function getOrders(User $user, array $filters = []): LengthAwarePaginator
    {
        return $user->orders()
            ->withCount('payments')
            ->when(
                isset($filters['status']) && $filters['status'] !== null,
                fn (Builder $query) => $query->where('status', $filters['status']),
            )
            ->latest()
            ->paginate(15);
    }

    public function createOrder(User $user, array $data): Order
    {
        return DB::transaction(function () use ($user, $data): Order {
            $items = $this->prepareItems($data['items']);

            $order = $user->orders()->create([
                'status' => $data['status'] ?? OrderStatus::Pending,
                'total_amount' => $this->calculateTotalAmount($items),
            ]);

            $order->items()->createMany($items);

            return $order->load('items')->loadCount('payments');
        });
    }

    public function getOrder(User $user, int $orderId): Order
    {
        return $this->resolveUserOrder($user, $orderId)
            ->load('items')
            ->loadCount('payments');
    }

    public function updateOrder(User $user, int $orderId, array $data): Order
    {
        return DB::transaction(function () use ($user, $orderId, $data): Order {
            $order = $this->resolveUserOrder($user, $orderId);

            if (array_key_exists('status', $data)) {
                $order->status = $data['status'];
            }

            if (array_key_exists('items', $data)) {
                $items = $this->prepareItems($data['items']);

                $order->items()->delete();
                $order->items()->createMany($items);
                $order->total_amount = $this->calculateTotalAmount($items);
            }

            $order->save();

            return $order->load('items')->loadCount('payments');
        });
    }

    public function deleteOrder(User $user, int $orderId): void
    {
        $order = $this->resolveUserOrder($user, $orderId);

        if ($order->payments()->exists()) {
            throw ValidationException::withMessages([
                'order' => ['Orders with associated payments cannot be deleted.'],
            ]);
        }

        $order->delete();
    }

    private function resolveUserOrder(User $user, int $orderId): Order
    {
        return $user->orders()
            ->whereKey($orderId)
            ->firstOrFail();
    }

    private function prepareItems(array $items): array
    {
        return collect($items)
            ->map(function (array $item): array {
                $quantity = (int) $item['quantity'];
                $unitPrice = (float) $item['unit_price'];
                $lineTotal = $quantity * $unitPrice;

                return [
                    'product_name' => $item['product_name'],
                    'quantity' => $quantity,
                    'unit_price' => number_format($unitPrice, 2, '.', ''),
                    'line_total' => number_format($lineTotal, 2, '.', ''),
                ];
            })
            ->all();
    }

    private function calculateTotalAmount(array $items): string
    {
        $total = collect($items)->sum(
            fn (array $item): float => (float) $item['line_total'],
        );

        return number_format($total, 2, '.', '');
    }
}
