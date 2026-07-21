<?php

use App\Http\Controllers\Api\LeadIngestionController;
use App\Http\Controllers\Api\PurchaseWebhookController;
use Illuminate\Support\Facades\Route;

Route::middleware(['throttle:api-client', 'auth.api_client'])
    ->post('/v1/leads', [LeadIngestionController::class, 'store']);

// Sin 'auth.api_client': este endpoint no usa Bearer token, se autentica
// verificando la firma HMAC propia de la empresa (ver
// Company::verifyPurchasesWebhookSignature() y docs/06-purchases-webhook-
// contract.md).
Route::middleware(['throttle:purchases-webhook', 'auth.purchases_webhook'])
    ->post('/v1/companies/{company_id}/purchases/webhook', [PurchaseWebhookController::class, 'handle']);
