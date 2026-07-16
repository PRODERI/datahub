<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureIsSuperAdmin
{
    /**
     * Se registra como alias 'superadmin' en bootstrap/app.php y protege
     * las rutas de administración de empresas (/admin/companies/...) — un
     * nivel de acceso distinto y por encima de admin/comercial, que son
     * roles dentro de una empresa específica.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user() || ! $request->user()->isSuperAdmin()) {
            abort(403, 'Esta sección es solo para administradores de la plataforma.');
        }

        return $next($request);
    }
}
