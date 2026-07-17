<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePurchaseWebhookRequest;
use App\Jobs\ProcessPurchaseWebhookJob;
use App\Models\Company;
use App\Models\PaymentWebhookLog;
use Illuminate\Http\JsonResponse;

class PurchaseWebhookController extends Controller
{
    public function handle(StorePurchaseWebhookRequest $request, string $company_id): JsonResponse
    {
        /** @var Company $company */
        $company = $request->attributes->get('purchase_webhook_company');

        $validated = $request->validated();

        // Idempotencia por event_id: si ya llegó antes, responde 200 de una
        // vez sin volver a encolar el procesamiento (docs/06 sección 6).
        $log = PaymentWebhookLog::firstOrCreate(
            ['idempotency_key' => $validated['event_id']],
            [
                'company_id' => $company->id,
                'provider' => 'internal',
                'event_type' => 'compra_aprobada',
                'payload' => $validated,
            ],
        );

        if ($log->wasRecentlyCreated) {
            ProcessPurchaseWebhookJob::dispatch($log);
        }

        return response()->json(['status' => 'received'], 200);
    }
}
