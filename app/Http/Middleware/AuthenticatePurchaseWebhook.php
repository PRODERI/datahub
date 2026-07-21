<?php

namespace App\Http\Middleware;

use App\Models\Company;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticatePurchaseWebhook
{
    /**
     * Se registra como alias 'auth.purchases_webhook' en bootstrap/app.php.
     * No usa Bearer/api_key: la autenticidad la garantiza la firma HMAC
     * propia de la empresa (docs/06-purchases-webhook-contract.md sección 3).
     * No distingue en la respuesta si la empresa no existe, está inactiva,
     * no tiene secreto configurado, o la firma no coincide — todo es 401.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $companyId = $request->route('company_id');
        $company = is_string($companyId) ? Company::find($companyId) : null;

        $signatureHeader = $request->header('X-Signature');

        if (! $company || ! $company->is_active || ! $company->verifyPurchasesWebhookSignature($request->getContent(), $signatureHeader)) {
            return response()->json([
                'error' => [
                    'code' => 'unauthenticated',
                    'message' => 'Firma inválida o empresa sin secreto configurado.',
                ],
            ], 401);
        }

        $request->attributes->set('purchase_webhook_company', $company);

        return $next($request);
    }
}
