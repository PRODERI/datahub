<?php

namespace App\Http\Middleware;

use App\Models\Company;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureBelongsToCompany
{
    /**
     * Se registra como alias 'company.access' en bootstrap/app.php y se usa
     * en rutas con {company} en la URL: Route::middleware(['auth',
     * 'company.access']). Es la primera línea de defensa a nivel de ruta;
     * los componentes Livewire igual deben llamar $this->authorize(...)
     * en su mount() por defensa en profundidad.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $company = $request->route('company');

        if (! $company instanceof Company) {
            abort(404);
        }

        if (! $request->user() || $request->user()->cannot('access', $company)) {
            abort(403, 'No tienes acceso a esta empresa.');
        }

        // Recordar la última empresa visitada para que el nav lateral (fuera
        // de las rutas /companies/{company}/...) sepa a qué empresa apuntar.
        session(['current_company_id' => $company->id]);

        return $next($request);
    }
}
