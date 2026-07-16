<?php

namespace App\Http\Middleware;

use App\Models\ApiClient;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateApiClient
{
    /**
     * Se registra como alias 'auth.api_client' en bootstrap/app.php y se usa
     * en las rutas de ingesta de leads. Resuelve company_id/form_id desde el
     * ApiClient encontrado — nunca desde el body del request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if (blank($token)) {
            return response()->json([
                'error' => [
                    'code' => 'unauthenticated',
                    'message' => 'Falta el token de autenticación.',
                ],
            ], 401);
        }

        $apiClient = ApiClient::findByPlainKey($token);

        // Empresa desactivada = igual de inválida que una key desactivada —
        // no se distingue el motivo en la respuesta (menos información para
        // quien esté probando keys al azar).
        if (! $apiClient || ! $apiClient->company->is_active) {
            return response()->json([
                'error' => [
                    'code' => 'unauthenticated',
                    'message' => 'La API key no es válida o está inactiva.',
                ],
            ], 401);
        }

        $apiClient->update(['last_used_at' => now()]);

        $request->attributes->set('api_client', $apiClient);

        return $next($request);
    }
}
