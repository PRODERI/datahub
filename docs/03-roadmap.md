# Roadmap — qué falta construir

Orden sugerido (cada paso depende del anterior). Marca cada uno al
completarlo. No saltes al frontend interno antes de cerrar la API externa —
es la pieza que valida que `ProfileMatchingService` funciona de punta a
punta con datos reales entrando.

## 0. Wiring pendiente (5 minutos, hazlo primero)

**`bootstrap/app.php`**, dentro de `->withMiddleware(function (Middleware $middleware) {...})`:
```php
$middleware->alias([
    'company.access' => \App\Http\Middleware\EnsureBelongsToCompany::class,
]);
```

**`app/Providers/AppServiceProvider.php`**, dentro de `boot()`:
```php
use Illuminate\Support\Facades\Gate;
use App\Models\{Profile, Company, ProfileMergeCandidate, LeadSource, BusinessLine, Product, ProfileStatus, Form, ApiClient};
use App\Policies\{ProfilePolicy, CompanyPolicy, ProfileMergeCandidatePolicy, CatalogPolicy};

Gate::policy(Profile::class, ProfilePolicy::class);
Gate::policy(Company::class, CompanyPolicy::class);
Gate::policy(ProfileMergeCandidate::class, ProfileMergeCandidatePolicy::class);

foreach ([LeadSource::class, BusinessLine::class, Product::class, ProfileStatus::class, Form::class, ApiClient::class] as $catalogModel) {
    Gate::policy($catalogModel, CatalogPolicy::class);
}
```

Después de esto: `php artisan migrate && php artisan db:seed` si aún no
corriste las migraciones.

## 1. API externa — ingesta de leads

- [ ] `App\Http\Middleware\AuthenticateApiClient` — extrae bearer token,
      llama `ApiClient::findByPlainKey()`, actualiza `last_used_at`,
      inyecta el `ApiClient` resuelto en el request (ej:
      `$request->attributes->set('api_client', $apiClient)`)
- [ ] `App\Http\Requests\StoreLeadRequest` — reglas descritas en
      `02-api-contract.md`
- [ ] `App\Http\Controllers\Api\LeadIngestionController@store` — orquesta:
      resolver `document_type_id`, llamar `ProfileMatchingService`, crear
      `FormSubmission`, responder según contrato
- [ ] `routes/api.php`: `Route::middleware(['throttle:api-client',
      'auth.api_client'])->post('/v1/leads', [LeadIngestionController::class, 'store'])`
      (define el `throttle` custom por `api_client_id` en vez del default
      por IP — revisar `RateLimiter::for()` en el service provider)
- [ ] Test: request sin key → 401; key inválida → 401; sin documento ni
      email → 422; perfil nuevo → 201 status=created; perfil existente →
      200 status=matched; conflicto de dedup → 201 status=conflict +
      verificar que se creó el `ProfileMergeCandidate`

## 2. Webhook de pagos

- [ ] `App\Http\Controllers\Api\PaymentWebhookController@handle`
- [ ] Verificación de firma del proveedor (confirmar proveedor(es) con el
      usuario antes de implementar — Wompi/PayU/ePayco firman distinto)
- [ ] `App\Jobs\ProcessPaymentWebhookJob` — flujo completo descrito en
      `02-api-contract.md`
- [ ] `routes/api.php`: `POST /api/v1/payments/webhook/{provider}`
- [ ] Test: idempotencia (mismo `idempotency_key` 2 veces → solo procesa
      una vez), perfil no encontrado → log de error sin crash, producto con
      `triggers_status_id` → verificar que `ProfileStatusService::change()`
      se llamó con `trigger_type = webhook`

## 3. Rutas y scoping del panel interno

- [ ] `routes/web.php`, grupo con middleware `['auth', 'company.access']` y
      `{company}` en cada ruta (ver ejemplos de URLs en el histórico de la
      sesión de arquitectura — básicamente `/companies/{company}/profiles`,
      `/companies/{company}/profiles/{profile}`, etc.)
- [ ] Cada componente Livewire recibe `Company $company` en su `mount()` vía
      route model binding, y llama `$this->authorize(...)` con la Policy
      correspondiente antes de cualquier query

## 4. Componentes Livewire — perfiles

- [ ] `ProfileIndex` (listado con `Table` de Filament: columnas nombre,
      documento, email, status con badge de color, lead_source, fecha;
      filtros por status/lead_source/business_line/rango de fecha; búsqueda
      con `Profile::search()`)
- [ ] `ProfileCreate` (o modal/acción dentro de `ProfileIndex`) — usa
      `Form` de Filament, al hacer submit llama
      `ProfileMatchingService::createOrMatch(..., source: 'manual')`, si
      vuelve `status = matched` o `conflict` avisar al usuario en vez de
      pretender que se creó uno nuevo
- [ ] `ProfileShow` — vista 360°, con tabs manuales (no RelationManagers) a:
  - [ ] `ProfileCommentsTable` (listar + `Action` para crear)
  - [ ] `ProfileStatusHistoryTable` (solo lectura, con badge de color por
        estado) + `Action` "Cambiar estado" que llama
        `ProfileStatusService::change(trigger: TriggerType::Manual, user: auth()->user())`
  - [ ] `ProfileProductsTable` (listar + `Action` para registrar compra
        manual; si el producto tiene `triggers_status_id`, encadenar el
        cambio de estado igual que el webhook pero con `trigger_type = manual`)
  - [ ] `FormSubmissionsTable` (solo lectura — de qué formularios viene este
        perfil y cuándo)

## 5. Merge candidates

- [ ] `MergeCandidateIndex` — lista `pending`, con `Action`s "Fusionar" /
      "Descartar" que llaman a un `ProfileMergeService` nuevo (aún no
      construido — decidir junto con el usuario qué significa exactamente
      "fusionar": ¿mover form_submissions/comentarios/products del perfil
      descartado al que se conserva, y luego soft-delete del descartado?
      Confirmar antes de implementar, no asumir)

## 6. CRUDs de catálogos (solo admin)

- [ ] `LeadSourceCrud`, `BusinessLineCrud`, `ProductCrud`,
      `ProfileStatusCrud` — componentes Livewire simples con `Table` +
      `Action`s de crear/editar/desactivar (nunca hard-delete si tiene
      datos relacionados — las migraciones ya usan `restrictOnDelete()` en
      esos casos, así que un intento de hard-delete debe fallar limpio y
      mostrarse como error de validación, no como 500)
- [ ] Protegidos por `CatalogPolicy` (ya existe)

## 7. Pendiente de decisión con el usuario (no asumir)

- Layout/diseño visual del panel (no está definido — probablemente el
  usuario ya tiene un estilo propio a aplicar)
- Verificación de firma exacta del proveedor de pago (cuál proveedor(es)
  usan realmente)
- Semántica exacta de "fusionar" en `profile_merge_candidates`
- Si necesitan exportación a Excel/CSV para marketing (mencionado como
  objetivo del proyecto pero no se llegó a diseñar el endpoint/UI)
- Notificaciones (¿email/Slack cuando entra un lead nuevo o cuando hay un
  merge candidate pendiente?) — no se discutió en la sesión de arquitectura
