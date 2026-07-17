# Plan — Módulos de Front y Gestión (Fase 2)

> **Estado: completo y probado.** Igual que `docs/03-roadmap.md`, este
> documento queda como referencia histórica — no como pendientes. Un
> matiz respecto a lo que dice más abajo: **el canal Slack de
> notificaciones se descartó** (ver nota en la sección de "Decisiones
> cerradas" de abajo, actualizada). Todo lo demás se construyó tal como se
> especificó aquí.

Este documento asume que ya está completo lo de `docs/03-roadmap.md`
secciones 0-2 (wiring, API de ingesta, webhook de pagos). Si alguna de esas
no está terminada, complétala antes de seguir aquí — los módulos de este
documento dependen de que la ingesta ya esté funcionando end-to-end.

**Decisiones cerradas en esta sesión (no las vuelvas a discutir):**
- Fusión de perfiles en conflicto: se mueven los datos del perfil
  descartado al que se conserva, con bitácora de reversión. Soft-delete del
  descartado. Ya implementado en `ProfileMergeService` (ver sección 0).
- Exportación a Excel/CSV para marketing: se construyó después, como CSV
  nativo (no Excel real) — ver `docs/03-roadmap.md` sección 4.1.
- Notificaciones (nuevo lead + conflicto pendiente): sí entran en este
  bloque, **solo mail** — Slack se decidió descartar (la columna
  `companies.slack_webhook_url` llegó a agregarse en una migración y se
  eliminó explícitamente después). Si se retoma Slack en el futuro, es
  trabajo nuevo, no una reapertura de esta sección.

## 0. Piezas de backend a construir (especificación, no código)

Estas 3 piezas las necesita el resto del plan (el botón "Fusionar" y las
notificaciones dependen de ellas). Constrúyelas primero, siguiendo esta
especificación — el código exacto queda a tu criterio, esto son los
requisitos que debe cumplir.

### Migración: columnas nuevas

Una migración que agregue:
- `profile_merge_candidates.moved_records` — `json`, nullable. Bitácora de
  qué filas se reasignaron al fusionar (por tabla, lista de IDs). Ej:
  `{"form_submissions": [45,46], "profile_comments": [12], "profile_products": [], "profile_status_history": [8]}`
- `companies.notify_new_leads` — `boolean`, default `true`.
- `companies.slack_webhook_url` — `string`, nullable.

Actualiza `$fillable`/`$casts` en `App\Models\Company` (cast `boolean` para
`notify_new_leads`) y `App\Models\ProfileMergeCandidate` (cast `array` para
`moved_records`).

### `App\Services\ProfileMergeService`

Mismo patrón que `ProfileMatchingService`/`ProfileStatusService` (único
punto de entrada, transacción, nunca borra en duro).

- `merge(ProfileMergeCandidate $candidate, int $keepProfileId, User $user): ProfileMergeCandidate`
  — Valida que `$keepProfileId` sea `profile_id_a` o `profile_id_b` del
  candidato (si no, excepción). Determina cuál es el perfil descartado.
  Dentro de una transacción: reasigna (`UPDATE ... SET profile_id = ...`)
  todas las filas de `form_submissions`, `profile_comments`,
  `profile_products`, y `profile_status_history` que pertenecían al perfil
  descartado, hacia el perfil que se conserva. Guarda los IDs movidos de
  cada tabla en `moved_records`. Hace soft-delete del perfil descartado
  (`Profile` ya usa `SoftDeletes`). Actualiza el candidato:
  `status = Merged`, `resolved_by_user_id`, `kept_profile_id`,
  `resolved_at`, `moved_records`.
- `reject(ProfileMergeCandidate $candidate, User $user): ProfileMergeCandidate`
  — No mueve nada. Solo actualiza `status = Rejected`,
  `resolved_by_user_id`, `resolved_at`.

### Notificaciones

Dos clases en `App\Notifications`, ambas `ShouldQueue`:

- **`NewLeadRegistered`** — constructor recibe `Profile $profile`. Canal
  `mail` siempre. Canal `slack` solo cuando el notifiable es un
  `AnonymousNotifiable` (para la ruta on-demand con el webhook de la
  empresa — ver despacho en sección 5). Contenido del mail: nombre
  completo, email, teléfono del perfil, link a `profiles.show`. Contenido
  de Slack: una línea corta con nombre + empresa. Requiere
  `composer require laravel/slack-notification-channel` para el canal
  Slack (`Illuminate\Notifications\Slack\SlackMessage`).
- **`MergeCandidatePending`** — constructor recibe
  `ProfileMergeCandidate $candidate`. Misma lógica de canales. Contenido
  del mail: qué campo generó la coincidencia (`matched_by`), datos de
  ambos perfiles en conflicto, link a `merge-candidates.index`. Contenido
  de Slack: una línea corta con el nombre de la empresa y el tipo de
  coincidencia.

## 1. Autenticación y shell base

No estaba resuelto antes — es la primera pieza que falta y todo lo demás
depende de ella.

- [ ] Instalar auth: `composer require laravel/breeze --dev` →
      `php artisan breeze:install livewire` (usa el stack Livewire de
      Breeze, coherente con el resto del proyecto — no uses el stack Blade
      ni React/Vue)
- [ ] `resources/views/layouts/app.blade.php` — layout base con:
  - Nav lateral o superior con: Perfiles, Conflictos, Catálogos (solo
    visible si `auth()->user()->roleInCompany($company) === CompanyUserRole::Admin`)
  - **Selector de empresa**: componente Livewire simple
    (`CompanySwitcher`) que lista `auth()->user()->companies` y al elegir
    una redirige a `route('profiles.index', $company)`. No hay Tenancy
    automática de Filament — este selector es el reemplazo manual.
- [ ] `routes/web.php`: grupo base
  ```php
  Route::middleware(['auth', 'company.access'])
      ->prefix('companies/{company}')
      ->name('companies.')
      ->group(function () {
          // rutas de las secciones 2-4 de este documento van aquí
      });
  ```

## 2. Módulo Perfiles

Usa el skill `.claude/skills/filament-standalone-components/SKILL.md` como
referencia de patrón para cada componente.

- [ ] `App\Livewire\ProfileIndex` — tabla con columnas nombre completo,
      documento, email, estado (badge con color), origen (`lead_source` del
      último `form_submission`), fecha. Filtros: estado, lead_source,
      business_line (vía `whereHas('products.businessLine')` en la
      relación de compras), rango de fecha. Búsqueda con
      `Profile::search()` (ya existe el scope). Ruta:
      `companies.profiles.index`.
- [ ] `App\Livewire\ProfileCreate` — Form con los campos de `profiles`
      (documento+tipo, email, teléfono, nombres, apellidos, ciudad, país).
      Al enviar, llama `ProfileMatchingService::createOrMatch(..., source: 'manual')`
      — **nunca** `Profile::create()` directo (ver
      `.claude/rules/laravel-domain-invariants.md`). Si el resultado es
      `Matched` o `Conflict`, mostrar notificación explicando que ya existía
      en vez de simular que se creó uno nuevo. Ruta: `companies.profiles.create`.
- [ ] `App\Livewire\ProfileShow` — vista de detalle con tabs manuales
      (Alpine `x-data`, no hay RelationManagers). Cada tab es un
      sub-componente Livewire separado, todos scoped por `profile_id`:
  - [ ] `ProfileCommentsTable` — listar + acción "agregar comentario"
        (`Textarea`, crea `ProfileComment` con `user_id = auth()->id()`)
  - [ ] `ProfileStatusHistoryTable` — solo lectura, ordenado por fecha
        desc, badge de color por estado (`to_status.color`)
  - [ ] `ProfileProductsTable` — listar + acción "registrar compra"
        (`Select` de producto + fecha + monto). **Importante**: después de
        crear el `ProfileProduct`, si `product.triggers_status_id` no es
        null, llamar
        `ProfileStatusService::change(trigger: TriggerType::Manual, user: auth()->user())`
        encadenado — mismo patrón que ya usa el webhook de pagos.
  - [ ] `FormSubmissionsTable` — solo lectura, de qué formularios viene
        este perfil y cuándo (`submitted_at` desc)
  - Ruta: `companies.profiles.show`.

## 3. Módulo Merge Candidates

- [ ] `App\Livewire\MergeCandidateIndex` — tabla de candidatos con
      `status = pending` (`ProfileMergeCandidate::pending()`, scope ya
      existe). Columnas: perfil A (nombre+documento+email), perfil B
      (ídem), `matched_by`, fecha de detección.
- [ ] Dos acciones por fila:
  - **"Fusionar"**: modal con `Radio`/`Select` para elegir cuál perfil
    conservar (A o B) — mostrar los datos de ambos lado a lado para que el
    comercial decida con contexto. Al confirmar, llama
    `ProfileMergeService::merge($candidate, $keepProfileId, auth()->user())`.
    Mostrar notificación de éxito con el resumen de qué se movió
    (`$candidate->moved_records`).
  - **"Descartar"**: confirmación simple ("¿son personas distintas?"), llama
    `ProfileMergeService::reject($candidate, auth()->user())`.
- [ ] Ruta: `companies.merge-candidates.index`. Protegida por
      `ProfileMergeCandidatePolicy` (ya existe, cualquier miembro de la
      empresa puede resolver — no solo admin).

## 4. Módulo Catálogos (solo admin)

Cuatro CRUDs con la misma forma — considera un solo componente Livewire
reutilizable parametrizado por modelo/campos, o cuatro componentes
delgados si prefieres explicitud sobre abstracción (ambos son válidos
aquí, es una llamada de estilo, no de arquitectura).

- [ ] `LeadSourceCrud`, `BusinessLineCrud`, `ProfileStatusCrud`,
      `ProductCrud` — tabla + acción crear/editar con `Form` de Filament,
      acción "desactivar" (`is_active = false`) en vez de eliminar por
      defecto. Si intentan eliminar un registro con datos relacionados, las
      migraciones ya tienen `restrictOnDelete()` — captura la excepción de
      FK y muéstrala como error de validación legible, no como 500.
- [ ] `ProductCrud` específicamente necesita el campo `triggers_status_id`
      (Select de `profile_statuses` de la empresa, nullable) — es el punto
      donde un admin configura "si compran este producto, cambia el
      estado a X" sin tocar código.
- [ ] Protegidos por `CatalogPolicy` (ya existe: lectura para cualquier
      miembro, escritura solo `admin`).
- [ ] Rutas: `companies.catalogs.{lead-sources|business-lines|products|statuses}`.

## 5. Notificaciones — puntos de despacho

Las clases ya existen (sección 0). Falta conectar el despacho en 2 puntos:

- [ ] **En `LeadIngestionController`** (o donde `ProfileMatchingService`
      devuelva el resultado), después de crear el `FormSubmission`:
  ```php
  if ($result->status === ProfileMatchStatus::Created && $company->notify_new_leads) {
      Notification::send($company->users()->wherePivot('role', 'admin')->get(), new NewLeadRegistered($result->profile));
      if ($company->slack_webhook_url) {
          Notification::route('slack', $company->slack_webhook_url)->notify(new NewLeadRegistered($result->profile));
      }
  }

  if ($result->status === ProfileMatchStatus::Conflict) {
      // Conflicto: notificar SIEMPRE, sin importar notify_new_leads —
      // esto requiere acción humana, no es informativo como un lead nuevo.
      Notification::send($company->users()->wherePivot('role', 'admin')->get(), new MergeCandidatePending($result->mergeCandidate));
      if ($company->slack_webhook_url) {
          Notification::route('slack', $company->slack_webhook_url)->notify(new MergeCandidatePending($result->mergeCandidate));
      }
  }
  ```
- [ ] La creación manual desde `ProfileCreate` (Livewire) **no** dispara
      `NewLeadRegistered` — el comercial que lo creó ya lo sabe. Sí debería
      disparar `MergeCandidatePending` si cae en conflicto, por la misma
      razón que arriba (requiere acción de alguien, posiblemente no de
      quien lo creó).
- [ ] Ambas notificaciones implementan `ShouldQueue` — confirma que hay un
      queue worker corriendo (`php artisan queue:work`) o que
      `QUEUE_CONNECTION` no sea `sync` en producción, si no las
      notificaciones se envían de forma síncrona y pueden lentificar el
      request de ingesta.
- [ ] Configuración por empresa: agrega un campo simple en algún lugar del
      panel (puede ser parte de un futuro "Ajustes de empresa", o por ahora
      un campo editable directo en la tabla `companies` vía tinker/seeder)
      para `notify_new_leads` y `slack_webhook_url`. No es prioritario
      construir una pantalla dedicada para esto en esta fase — un
      `php artisan tinker` puntual para configurarlo por empresa es
      suficiente por ahora.

## 6. Testing

- [ ] `ProfileMergeService`: test de merge mueve correctamente los 4 tipos
      de registro, guarda `moved_records` con los IDs correctos, hace
      soft-delete del descartado, no borra nada del que se conserva
- [ ] `ProfileMergeService`: test de reject dejar ambos perfiles intactos
      y el candidato en `status = rejected`
- [ ] Notificaciones: `Notification::fake()` + assert de que se envía
      `NewLeadRegistered` solo si `notify_new_leads = true`, y que
      `MergeCandidatePending` se envía siempre en conflicto
      independientemente de ese flag
- [ ] Cada componente Livewire: caso autenticado/no autenticado,
      autorizado/no autorizado (usuario de otra empresa no puede ver/editar),
      y el caso feliz de la acción principal del componente

## 7. Explícitamente fuera de este bloque

- Exportación a Excel/CSV para marketing
- Pantalla dedicada de "Ajustes de empresa" (por ahora, config vía tinker)
- Cualquier cosa de la sección 7 de `docs/03-roadmap.md` que no se haya
  cerrado en esta sesión (revisa esa sección — puede que ya no aplique si
  ya se resolvió en el código)
