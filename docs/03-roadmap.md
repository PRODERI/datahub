# Roadmap — qué falta construir

> **Estado: todo lo listado aquí está completo y probado** (verificado en
> una auditoría de código completa, no solo revisando checkboxes). Este
> documento queda como referencia histórica del orden en que se construyó
> y del razonamiento detrás de cada pieza — no como lista de pendientes.
> Si aparece trabajo nuevo, créalo en un documento aparte en vez de reabrir
> este.

Orden sugerido (cada paso depende del anterior). Marca cada uno al
completarlo. No saltes al frontend interno antes de cerrar la API externa —
es la pieza que valida que `ProfileMatchingService` funciona de punta a
punta con datos reales entrando.

## 0. Wiring pendiente — COMPLETO (ya no aplica, queda de referencia histórica)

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

## 1. API externa — ingesta de leads — COMPLETO

- [x] `App\Http\Middleware\AuthenticateApiClient` — extrae bearer token,
      llama `ApiClient::findByPlainKey()`, actualiza `last_used_at`,
      inyecta el `ApiClient` resuelto en el request
- [x] `App\Http\Requests\StoreLeadRequest` — reglas descritas en
      `02-api-contract.md`
- [x] `App\Http\Controllers\Api\LeadIngestionController@store`
- [x] `routes/api.php`: `POST /v1/leads` con `throttle:api-client` +
      `auth.api_client`, rate limit custom por `api_client_id`
      (`RateLimiter::for('api-client', ...)` en `AppServiceProvider`)
- [x] Tests: `tests/Feature/Api/LeadIngestionTest.php` (401 sin key/key
      inválida, 422 sin documento ni email, 201 created, 200 matched, 201
      conflict + `ProfileMergeCandidate`) y
      `tests/Feature/Api/LeadNotificationsTest.php`

## 2. Webhook de compras — COMPLETO

> Reemplaza la versión anterior de esta sección (asumía conexión directa a
> ePayco). Implementado según `06-purchases-webhook-contract.md`: firma HMAC
> propia por empresa, no la del proveedor de pagos.

- [x] `App\Http\Controllers\Api\PurchaseWebhookController@handle`
- [x] Verificación de firma HMAC-SHA256 propia por empresa
      (`Company::verifyPurchasesWebhookSignature()`, secreto cifrado en
      `companies.purchases_webhook_secret`, generado desde Configuración)
- [x] `App\Jobs\ProcessPurchaseWebhookJob` — flujo completo de
      `06-purchases-webhook-contract.md` sección 7: busca/crea perfil vía
      `ProfileMatchingService`, busca/crea producto y línea de negocio,
      hereda `default_triggers_status_id` de la línea de negocio, notifica
      a admins (`ProductWithoutTrigger`) si el producto queda sin
      disparador configurado
- [x] `routes/api.php`: `POST /api/v1/companies/{company_id}/purchases/webhook`
- [x] Test (`tests/Feature/Api/PurchaseWebhookTest.php`): firma inválida →
      401; empresa sin secreto → 401; validación → 422; idempotencia por
      `event_id`; perfil no encontrado → se crea uno nuevo; producto/línea
      de negocio nuevos → creación automática y notificación cuando no hay
      estado configurado; `triggers_status_id` → verifica
      `ProfileStatusService::change()` con `trigger_type = webhook`

## 3. Rutas y scoping del panel interno — COMPLETO

- [x] `routes/web.php`, grupo con middleware `['auth', 'company.access']` y
      `{company}` en cada ruta
- [x] Cada componente Livewire recibe `Company $company` en su `mount()` vía
      route model binding, y llama `$this->authorize(...)` antes de
      cualquier query

## 4. Componentes Livewire — perfiles — COMPLETO

- [x] `ProfileIndex` (`app/Livewire/Profiles/ProfileIndex.php`) — listado
      con filtros por estado/lead_source/business_line/rango de fecha,
      búsqueda (`Profile::search()`), acción "Exportar" (respeta filtros
      activos, ver sección de export más abajo), acción "Eliminar"
      (soft-delete, solo admin vía `CompanyPermission::DeleteProfiles`)
- [x] Creación manual: acción "Crear perfil" dentro de `ProfileIndex` (no
      una ruta/componente separado) — llama
      `ProfileMatchingService::createOrMatch(..., source: 'manual')`,
      notifica si el resultado es `matched`/`conflict` en vez de simular
      que se creó uno nuevo
- [x] `ProfileShow` (`app/Livewire/Profiles/ProfileShow.php`) — vista 360°
      con tabs manuales:
  - [x] `ProfileCommentsTable`
  - [x] `ProfileStatusHistoryTable` (badge por estado + acción "Cambiar
        estado" vía `ProfileStatusService::change(trigger: TriggerType::Manual, ...)`)
  - [x] `ProfileProductsTable` (registrar compra manual, encadena cambio de
        estado si el producto tiene `triggers_status_id`)
  - [x] `FormSubmissionsTable` (solo lectura, con modal de detalle del
        payload recibido)
- [x] Tests: `ProfileIndexTest`, `ProfileIndexExportTest`,
      `ProfileIndexDeleteTest`, `ProfileShowTest`, `ProfileCommentsTableTest`,
      `ProfileStatusHistoryTableTest`, `ProfileProductsTableTest`,
      `FormSubmissionsTableTest`

## 4.1. Exportación de perfiles a CSV — COMPLETO

No estaba en el roadmap original (ver sección 7, "pendiente de decisión") —
se diseñó y confirmó con el usuario en una sesión posterior.

- [x] `App\Models\ProfileExport` + `App\Enums\ExportStatus` (tabla de
      seguimiento, mismo patrón que `ProfileImport`)
- [x] `App\Jobs\ProcessProfileExportJob` — corre en background, respeta el
      snapshot de filtros/búsqueda que el usuario tenía activo en
      `ProfileIndex` al pedir el export, genera CSV nativo (`fputcsv`, sin
      librerías nuevas) con columnas enriquecidas (origen, línea de
      negocio, último producto, fecha de última compra)
- [x] `App\Http\Controllers\ProfileExportDownloadController` — descarga
      protegida, scoped por empresa
- [x] `App\Livewire\Profiles\ProfileExportCrud` — página "Exportaciones",
      abierta a cualquier miembro de la empresa (no solo admin)
- [x] Tests: `ProfileExportCrudTest`, `ProfileIndexExportTest`,
      `ProcessProfileExportJobTest`, `ProfileExportDownloadTest`

## 5. Merge candidates — COMPLETO

- [x] `MergeCandidateIndex` (`app/Livewire/MergeCandidates/MergeCandidateIndex.php`)
      — lista `pending`, acciones "Fusionar"/"Descartar"
- [x] `App\Services\ProfileMergeService` — semántica de "fusionar" ya
      confirmada e implementada: mueve `form_submissions`,
      `profile_comments`, `profile_products` y `profile_status_history` del
      perfil descartado al que se conserva (transacción), guarda
      `moved_records` (json) con los IDs movidos por tabla, soft-delete del
      descartado. `reject()` solo cambia el status, no mueve nada.
- [x] Tests: `ProfileMergeServiceTest`, `MergeCandidateIndexTest`

## 6. CRUDs de catálogos (solo admin) — COMPLETO

- [x] `LeadSourceCrud`, `BusinessLineCrud`, `ProductCrud`,
      `ProfileStatusCrud`, `FormCrud`, `ApiClientCrud`, `ProfileImportCrud`
      — los 7, con crear/editar/desactivar, error legible en vez de 500 al
      intentar eliminar un registro con datos relacionados
- [x] Protegidos por `CatalogPolicy`
- [x] Tests: uno por cada CRUD en `tests/Feature/Livewire/Catalogs/`

## 7. Decisiones que estaban pendientes — todas resueltas

- **Layout/diseño visual**: resuelto en `docs/05-design-system.md` y
  aplicado en el código (paleta índigo/oro, tipografías, badge con punto de
  origen) — verificado consistente en una auditoría posterior.
- **Verificación de firma del proveedor de pago**: resuelto de forma
  distinta a lo planteado — no se conecta directo a un proveedor (Wompi/
  PayU/ePayco). Ver `docs/06-purchases-webhook-contract.md`: firma HMAC
  propia por empresa, la plataforma de pagos interna de la empresa es quien
  llama a esta API.
- **Semántica de "fusionar"**: resuelta e implementada en `ProfileMergeService`
  (ver sección 5).
- **Exportación a Excel/CSV**: resuelta e implementada como CSV nativo (ver
  sección 4.1) — se optó por CSV en vez de Excel real para no meter la
  primera dependencia de tipo spreadsheet en el proyecto.
- **Notificaciones**: resueltas — mail sí (lead nuevo, conflicto pendiente,
  producto sin disparador, credenciales de usuario). **Slack se descartó
  explícitamente** (la columna `companies.slack_webhook_url` se llegó a
  agregar en una migración y luego se eliminó a propósito) — no hay canal
  Slack en ninguna notificación, y no se va a construir salvo que el
  usuario lo vuelva a pedir.
