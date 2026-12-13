<?php

namespace App\Http\Controllers;

use App\Models\OnlinePayment;
use App\Models\PaymentGateway;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentWebhookController extends Controller
{
    public function bkash(Request $request): JsonResponse
    {
        return $this->storeStub('bkash', $request);
    }

    public function nagad(Request $request): JsonResponse
    {
        return $this->storeStub('nagad', $request);
    }

    private function storeStub(string $driver, Request $request): JsonResponse
    {
        $gateway = PaymentGateway::query()->where('driver', $driver)->where('is_active', true)->first();
        $amount = (float) ($request->input('amount') ?? $request->input('Amount') ?? 0);
        if ($amount <= 0) {
            return response()->json(['ok' => false, 'message' => 'amount required'], 422);
        }
        $payment = OnlinePayment::query()->create([
            'payment_gateway_id' => $gateway?->id,
            'amount' => $amount,
            'trx_id' => $request->input('trx_id') ?? $request->input('trxID'),
            'payer_phone' => $request->input('phone') ?? $request->input('customer_msisdn'),
            'status' => 'needs_review',
            'payload' => $request->all(),
        ]);

        return response()->json(['ok' => true, 'id' => $payment->id]);
    }
}