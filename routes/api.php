<?php

use App\Http\Controllers\Api\LeadIngestionController;
use App\Http\Controllers\Api\PaymentWebhookController;
use Illuminate\Support\Facades\Route;

Route::middleware(['throttle:api-client', 'auth.api_client'])
    ->post('/v1/leads', [LeadIngestionController::class, 'store']);

// Sin 'auth.api_client': este endpoint no usa Bearer token, se autentica
// verificando la firma propia del proveedor (ver EpaycoSignatureVerifier).
Route::post('/v1/payments/webhook/{provider}', [PaymentWebhookController::class, 'handle']);
