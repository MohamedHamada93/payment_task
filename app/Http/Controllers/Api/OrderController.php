<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Orders\DeleteOrderRequest;
use App\Http\Requests\Orders\IndexOrderRequest;
use App\Http\Requests\Orders\ShowOrderRequest;
use App\Http\Requests\Orders\StoreOrderRequest;
use App\Http\Requests\Orders\UpdateOrderRequest;
use App\Http\Resources\OrderCollection;
use App\Http\Resources\OrderResource;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService,
    ) {}

    public function index(IndexOrderRequest $request): OrderCollection
    {
        /** @var User $user */
        $user = $request->user();

        return new OrderCollection(
            $this->orderService->getOrders($user, $request->validated()),
        );
    }

    public function store(StoreOrderRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $order = $this->orderService->createOrder($user, $request->validated());

        return (new OrderResource($order))
            ->response()
            ->setStatusCode(201);
    }

    public function show(ShowOrderRequest $request, int $order): OrderResource
    {
        /** @var User $user */
        $user = $request->user();

        return new OrderResource(
            $this->orderService->getOrder($user, $order),
        );
    }

    public function update(UpdateOrderRequest $request, int $order): OrderResource
    {
        /** @var User $user */
        $user = $request->user();

        return new OrderResource(
            $this->orderService->updateOrder($user, $order, $request->safe()->except('order')),
        );
    }

    public function destroy(DeleteOrderRequest $request, int $order): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $this->orderService->deleteOrder($user, $order);

        return response()->json([
            'message' => 'Order deleted successfully.',
        ]);
    }
}
