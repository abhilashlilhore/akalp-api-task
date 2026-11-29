<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Webhook\PaymentWebhookRequest;
use App\Services\PaymentWebhookService;
use Illuminate\Http\JsonResponse;

class PaymentWebhookController extends Controller
{
    public function __construct(private PaymentWebhookService $webhookService) {}

    public function handle(PaymentWebhookRequest $request): JsonResponse
    {
        $signature = $request->header('X-Signature', '');

        if (!$this->webhookService->verifySignature($request->getContent(), $signature)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid webhook signature.',
            ], 401);
        }

        $processed = $this->webhookService->handlePayment($request->validated());

        return response()->json([
            'success' => true,
            'message' => $processed ? 'Order marked as paid.' : 'Webhook already processed (idempotent).',
        ]);
    }
}
