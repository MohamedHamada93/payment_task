<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Payments\IndexPaymentRequest;
use App\Http\Requests\Payments\OrderPaymentsRequest;
use App\Http\Requests\Payments\ProcessPaymentRequest;
use App\Http\Requests\Payments\ShowPaymentRequest;
use App\Http\Resources\PaymentCollection;
use App\Http\Resources\PaymentResource;
use App\Models\User;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;

class PaymentController extends Controller
{
    public function __construct(
        private readonly PaymentService $paymentService,
    ) {}

    public function index(IndexPaymentRequest $request): PaymentCollection
    {
        /** @var User $user */
        $user = $request->user();

        return new PaymentCollection(
            $this->paymentService->getPayments($user, $request->validated()),
        );
    }

    public function process(ProcessPaymentRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $payment = $this->paymentService->processPayment($user, $request->validated());

        return (new PaymentResource($payment))
            ->response()
            ->setStatusCode(201);
    }

    public function show(ShowPaymentRequest $request, int $payment): PaymentResource
    {
        /** @var User $user */
        $user = $request->user();

        return new PaymentResource(
            $this->paymentService->getPayment($user, $payment),
        );
    }

    public function orderPayments(OrderPaymentsRequest $request, int $order): PaymentCollection
    {
        /** @var User $user */
        $user = $request->user();

        return new PaymentCollection(
            $this->paymentService->getOrderPayments($user, $order),
        );
    }
}
