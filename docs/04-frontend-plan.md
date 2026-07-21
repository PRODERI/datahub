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

## 0. Piezas de backend a construir (especificación, no código) — COMPLETO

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
- ~~`companies.slack_webhook_url` — `string`, nullable.~~ Esta columna se
  llegó a agregar y luego se eliminó a propósito — Slack quedó descartado
  (ver nota al inicio del documento). No la vuelvas a agregar sin que el
  usuario lo pida explícitamente.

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

Dos clases en `App\Notifications`, ambas `ShouldQueue`. **Solo canal
`mail`** — el canal Slack descrito originalmente aquí se descartó (ver nota
al inicio del documento), no se implementó.

- **`NewLeadRegistered`** — constructor recibe `Profile $profile`. Contenido
  del mail: nombre completo, email, teléfono del perfil, link a
  `profiles.show`.
- **`MergeCandidatePending`** — constructor recibe
  `ProfileMergeCandidate $candidate`. Contenido del mail: qué campo generó
  la coincidencia (`matched_by`), datos de ambos perfiles en conflicto,
  link a `merge-candidates.index`.

También se construyeron (no estaban en la spec original de esta sección,
pero siguen el mismo patrón): **`ProductWithoutTrigger`** (avisa a admins
cuando el webhook de compras crea un producto sin `triggers_status_id`
configurado) y **`UserCredentialsAssigned`** (credenciales al crear un
usuario nuevo).

## 1. Autenticación y shell base — COMPLETO

> Se implementó distinto a lo planteado: en vez de Breeze se usó **Laravel
> Fortify + Livewire** (`app/Providers/FortifyServiceProvider.php`), con
> soporte adicional de 2FA y passkeys que no estaba en el plan original.
> Funcionalmente cumple lo mismo (login, registro, reset de password) y
> más.

- [x] Auth vía Fortify (`app/Actions/Fortify/`, vistas en
      `resources/views/livewire/auth/`)
- [x] `resources/views/layouts/app.blade.php` + `layouts/app/sidebar.blade.php`
      — nav lateral con Perfiles/Conflictos/Exportaciones para todos,
      Catálogos/Configuración/Usuarios/Roles solo si admin
  - [x] **Selector de empresa**: `App\Livewire\CompanySwitcher`
- [x] `routes/web.php`: grupo `['auth', 'company.access']` con
      `{company}` — todas las rutas de las secciones 2-4 viven ahí

## 2. Módulo Perfiles — COMPLETO

- [x] `App\Livewire\Profiles\ProfileIndex` — tabla con nombre, documento,
      email, estado (badge con color y punto de origen), fecha. Filtros:
      estado, lead_source, business_line, rango de fecha. Búsqueda con
      `Profile::search()`. Ruta: `companies.profiles.index`.
- [x] Creación manual: quedó como una `Action` dentro del toolbar de
      `ProfileIndex` (no una ruta/componente `ProfileCreate` separado —
      desviación deliberada de forma, mismo comportamiento) — llama
      `ProfileMatchingService::createOrMatch(..., source: 'manual')`,
      notifica si el resultado es `Matched`/`Conflict`.
- [x] `App\Livewire\Profiles\ProfileShow` — vista de detalle con tabs
      manuales, cada uno un sub-componente Livewire scoped por
      `profile_id`:
  - [x] `ProfileCommentsTable`
  - [x] `ProfileStatusHistoryTable`
  - [x] `ProfileProductsTable` (encadena `ProfileStatusService::change()`
        si el producto tiene `triggers_status_id`)
  - [x] `FormSubmissionsTable`
  - Ruta: `companies.profiles.show`.
- [x] Además, no estaba en este plan original: **exportación de perfiles a
      CSV** (`ProfileExportCrud`, botón "Exportar" en `ProfileIndex`) y
      **acción "Eliminar perfil"** (soft-delete, solo admin) — ver
      `docs/03-roadmap.md` secciones 4 y 4.1.

## 3. Módulo Merge Candidates — COMPLETO

- [x] `App\Livewire\MergeCandidates\MergeCandidateIndex` — tabla de
      `status = pending`, columnas de ambos perfiles + `matched_by` +
      fecha.
- [x] Acciones "Fusionar" (modal para elegir perfil a conservar, llama
      `ProfileMergeService::merge()`) y "Descartar" (llama
      `ProfileMergeService::reject()`).
- [x] Ruta: `companies.merge-candidates.index`, protegida por
      `ProfileMergeCandidatePolicy` (cualquier miembro de la empresa).

## 4. Módulo Catálogos (solo admin) — COMPLETO

Se optó por componentes delgados y explícitos (uno por catálogo) en vez de
uno genérico parametrizado.

- [x] `LeadSourceCrud`, `BusinessLineCrud`, `ProfileStatusCrud`,
      `ProductCrud`, y además `FormCrud`, `ApiClientCrud`,
      `ProfileImportCrud` (estos 3 no estaban en el plan original de esta
      sección, pero siguen el mismo patrón) — crear/editar/desactivar,
      error legible en vez de 500 al chocar con `restrictOnDelete()`.
- [x] `ProductCrud` tiene `triggers_status_id`. `BusinessLineCrud` además
      tiene `default_triggers_status_id` (heredado por productos nuevos
      creados automáticamente desde el webhook de compras — ver
      `docs/06-purchases-webhook-contract.md`).
- [x] Protegidos por `CatalogPolicy`.
- [x] Rutas: `companies.catalogs.{lead-sources|business-lines|products|profile-statuses|forms|imports}`,
      `companies.forms.api-clients`.

## 5. Notificaciones — puntos de despacho — COMPLETO (sin Slack)

- [x] **En `LeadIngestionController`**, después de crear el
      `FormSubmission`: `NewLeadRegistered` a `$company->comerciales()` si
      `Created` y `notify_new_leads`; `MergeCandidatePending` a
      `$company->admins()` siempre que `Conflict` (sin importar el flag).
      Nota: el destinatario terminó siendo `comerciales()` para lead nuevo
      y `admins()` para conflicto (no "admins" para ambos como sugería el
      snippet original) — son quienes trabajan el lead y quienes resuelven
      conflictos, respectivamente.
- [x] La creación manual desde `ProfileIndex` **no** dispara
      `NewLeadRegistered`, sí dispara `MergeCandidatePending` en conflicto.
- [x] Ambas notificaciones implementan `ShouldQueue`.
- [x] Configuración por empresa: `App\Livewire\CompanySettings`
      (`notify_new_leads`, más `purchases_webhook_rate_limit_per_minute` y
      la generación del secreto del webhook de compras) — sí se construyó
      una pantalla dedicada ("Configuración" en el nav), no quedó en
      tinker.

## 6. Testing — COMPLETO

- [x] `ProfileMergeService`: `tests/Feature/Services/ProfileMergeServiceTest.php`
- [x] Notificaciones: `tests/Feature/Api/LeadNotificationsTest.php`
- [x] Cada componente Livewire tiene su test (autenticado/no autenticado,
      autorizado/no autorizado, caso feliz) — incluye los 4 tabs de
      `ProfileShow` (`ProfileCommentsTableTest`,
      `ProfileStatusHistoryTableTest`, `ProfileProductsTableTest`,
      `FormSubmissionsTableTest`) y los componentes de shell/settings que
      quedaron sin cobertura en una primera pasada (`CompanySwitcherTest`,
      `LogoutActionTest`, `AppearanceTest`, `DeleteUserFormTest`,
      `RecoveryCodesTest`).

## 7. Lo que estaba "fuera de este bloque" — actualizado

Todo lo que este documento marcaba como explícitamente fuera de alcance ya
se resolvió en sesiones posteriores:

- ~~Exportación a Excel/CSV para marketing~~ → hecho, CSV nativo (ver
  `docs/03-roadmap.md` sección 4.1).
- ~~Pantalla dedicada de "Ajustes de empresa"~~ → hecho,
  `App\Livewire\CompanySettings`.
- Sección 7 de `docs/03-roadmap.md` → todas las decisiones que estaban
  pendientes ahí ya se resolvieron (ver esa sección, actualizada).

Si aparece un pendiente nuevo real, anótalo en un documento nuevo — no
reutilices esta sección como cajón de sastre.
