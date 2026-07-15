<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessPaymentWebhookJob;
use App\Models\Company;
use App\Models\PaymentWebhookLog;
use App\Services\EpaycoSignatureVerifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentWebhookController extends Controller
{
    public function __construct(
        protected EpaycoSignatureVerifier $signatureVerifier,
    ) {}

    public function handle(Request $request, string $provider): JsonResponse
    {
        if ($provider !== 'epayco') {
            return response()->json([
                'error' => [
                    'code' => 'unsupported_provider',
                    'message' => "Proveedor no soportado: {$provider}.",
                ],
            ], 404);
        }

        $payload = $request->all();

        $company = Company::where('epayco_p_cust_id_cliente', $payload['x_cust_id_cliente'] ?? null)->first();

        if (! $company || ! $this->signatureVerifier->verify($company, $payload)) {
            return response()->json([
                'error' => [
                    'code' => 'invalid_signature',
                    'message' => 'Firma inválida.',
                ],
            ], 401);
        }

        $idempotencyKey = $payload['x_ref_payco'] ?? null;

        if (blank($idempotencyKey)) {
            return response()->json([
                'error' => [
                    'code' => 'validation_error',
                    'message' => 'Falta x_ref_payco.',
                ],
            ], 422);
        }

        $log = PaymentWebhookLog::firstOrCreate(
            ['idempotency_key' => $idempotencyKey],
            [
                'company_id' => $company->id,
                'provider' => 'epayco',
                'event_type' => $payload['x_transaction_state'] ?? null,
                'payload' => $payload,
            ],
        );

        if ($log->wasRecentlyCreated) {
            ProcessPaymentWebhookJob::dispatch($log);
        }

        return response()->json(['status' => 'received'], 200);
    }
}
