<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /**
     * Cabeceras de defensa en profundidad para todas las respuestas
     * (panel y API): mitigan clickjacking, MIME-sniffing y filtración de
     * URL vía Referer. No incluye Content-Security-Policy todavía —
     * requiere probarse con calma contra Livewire/Alpine/Flux antes de
     * activarse, para no romper scripts inline que usan.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        if ($request->secure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }
}
