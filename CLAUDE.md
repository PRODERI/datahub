# CLAUDE.md — Sistema de Unificación de Leads (CRM interno)

Este documento es el punto de entrada para Claude Code. Léelo completo antes
de tocar código. Los detalles largos (arquitectura, contrato de API,
roadmap) están en `docs/` — este archivo es el resumen operativo.

## 1. Qué es esto

App interna en Laravel para el área comercial. Hoy reciben leads de
webinars, cursos, membresías y afiliados por formularios sueltos, con datos
duplicados y sin trazabilidad. Esta app centraliza todo eso: recibe
inscripciones por API, deduplica contra un perfil único por persona (por
empresa), permite que los comerciales agreguen perfiles manuales, gestiona
el estado del cliente (No Afiliado / Afiliado / Asociado) de forma manual o
automática, y registra qué productos ha comprado cada perfil y cuándo.

Multi-empresa desde el día uno (arranca con 2 empresas). El frontend interno
es Livewire + **componentes standalone de Filament** (Form, Table, Actions,
Notifications) — **NO el Panel Builder de Filament** (no Resources, no
Tenancy automática, no RelationManagers). Esa decisión ya está tomada y no
se debe revertir sin confirmar con el usuario.

## 2. Decisiones de arquitectura ya cerradas (no las vuelvas a discutir)

| Decisión | Resultado |
|---|---|
| Perfiles multi-empresa | Independientes por empresa (misma persona = perfiles distintos si aplica a 2 empresas) |
| Deduplicación | Documento de identidad → email como respaldo. Conflicto (doc y email apuntan a perfiles distintos) → `profile_merge_candidates`, nunca auto-resolver |
| Cambio a "Asociado" | Webhook de pasarela de pago **y** manual por comercial — ambos caminos válidos |
| `lead_sources` vs `business_lines` | Catálogos separados a propósito (el origen del lead no siempre coincide con lo que compra) |
| Visibilidad de perfiles | Todos los comerciales ven todos los perfiles de su empresa, sin restricción por asignación |
| Todo configurable | Catálogos (`lead_sources`, `business_lines`, `products`, `profile_statuses`) son tablas editables desde el panel, nunca hardcodeados |
| Frontend interno | Livewire + Filament standalone components (Form/Table/Actions), sin Panel Builder |
| API externa | Un `api_key` por formulario (no por empresa), hasheado con SHA-256, nunca en claro en BD |

Detalle completo, ERD y razonamiento de cada una: `docs/01-architecture.md`.

## 3. Stack y convenciones

- Laravel 11+, MySQL, Livewire 3, Filament v3 (paquetes standalone)
- **Arquitectura**: Controllers delgados (<300 líneas) → Form Requests para
  validación → Services para lógica de negocio → Models solo con relaciones
  y scopes. Nunca lógica de negocio en el controller ni en el modelo.
- **Nunca actualizar `profiles.profile_status_id` directo** — siempre vía
  `ProfileStatusService::change()`, o se pierde el historial de auditoría.
- **Nunca crear un `Profile` con `Model::create()` directo** — siempre vía
  `ProfileMatchingService::createOrMatch()`, o se reintroduce el problema de
  duplicados que esta app existe para resolver.
- Migraciones reversibles, índices en FKs y columnas de búsqueda frecuente,
  tipos específicos (nunca `string` para todo).
- Enums de PHP 8.1+ (`App\Enums`) en vez de strings sueltos para valores
  cerrados (`trigger_type`, `source`, `status` de merge candidates, etc.).
- Mensajes de validación y comentarios de código en español.
- Tests: casos autenticado/no autenticado, autorizado/no autorizado, por
  cada endpoint nuevo.

## 4. Qué ya está construido — NO recrear estos archivos

Todo vive ya en el repo (o debe copiarse tal cual desde el paquete que te
entregó el usuario). Antes de generar cualquier archivo, revisa si ya
existe en esta lista:

- `database/migrations/` — 16 migraciones completas (companies → profiles →
  historial → catálogos → merge candidates → webhook logs). Orden de
  dependencias ya resuelto en los timestamps.
- `database/seeders/` — `DatabaseSeeder` + 6 seeders (empresas, usuarios
  admin de prueba, tipos de documento, estados, lead sources, business
  lines). Usan `updateOrCreate`, son idempotentes.
- `app/Enums/` — `TriggerType`, `ProfileProductSource`, `MergeCandidateStatus`,
  `MatchedBy`, `CompanyUserRole`, `ProfileMatchStatus`.
- `app/Models/` — los 16 modelos completos: `Company`, `User` (con
  `companies()`, `belongsToCompany()`, `roleInCompany()`), `CompanyUser`
  (pivot), `DocumentType` (con `resolveId()` cacheado), `ProfileStatus`,
  `LeadSource`, `BusinessLine`, `Form`, `ApiClient` (con `generateKey()` /
  `findByPlainKey()`), `Product`, `Profile` (entidad central, con scopes
  `forCompany`/`search`), `ProfileStatusHistory`, `FormSubmission`,
  `ProfileProduct` (pivot model), `ProfileComment`, `ProfileMergeCandidate`,
  `PaymentWebhookLog`.
- `app/Services/` — `ProfileMatchingService` (dedup completo, con manejo de
  conflicto), `ProfileStatusService` (cambio de estado auditado),
  `ProfileMatchResult` (DTO).
- `app/Policies/` — `ProfilePolicy`, `CompanyPolicy`, `CatalogPolicy`
  (genérica, cubre los 4+ catálogos), `ProfileMergeCandidatePolicy`.
- `app/Http/Middleware/EnsureBelongsToCompany.php`.

**Pendiente de registrar** (los archivos existen pero falta el wiring):
- `bootstrap/app.php`: alias `'company.access' => EnsureBelongsToCompany::class`
- `app/Providers/AppServiceProvider.php` → `boot()`: registrar las 4
  Policies con `Gate::policy(...)`, incluyendo el loop de `CatalogPolicy`
  sobre los modelos de catálogo.

Snippets exactos de ambos en `docs/03-roadmap.md`, sección "Wiring pendiente".

## 5. Qué falta construir

**Fase 1** (`docs/03-roadmap.md`): `StoreLeadRequest` + `LeadIngestionController`
(API externa), `PaymentWebhookController` + `ProcessPaymentWebhookJob`,
wiring. Si esto ya está hecho, no lo repitas.

**Fase 2** (`docs/04-frontend-plan.md`): autenticación + shell, módulo
Perfiles, módulo Merge Candidates (con `ProfileMergeService`,
especificado en la sección 0 — constrúyelo tú), módulo Catálogos,
notificaciones (`NewLeadRegistered` / `MergeCandidatePending`,
especificadas en la sección 0 — constrúyelas tú). Este es el documento
vigente una
vez cerrada la Fase 1. Ya trae resueltas 3 decisiones que antes estaban
pendientes (semántica de fusión de perfiles, alcance de notificaciones,
exportación a Excel diferida) — no las vuelvas a preguntar, ya están en
ese documento.

**Sistema de diseño** (`docs/05-design-system.md`): tokens de color y
tipografía acordados con el usuario (paleta índigo/oro, Space Grotesk +
Instrument Sans + IBM Plex Mono). Aplícalo mientras construyes la Fase 2
— no uses el Tailwind/Filament por defecto sin revisar este documento
primero, especialmente para `ProfileIndex`/`ProfileShow` (sección 6 y 7
del documento: el componente de badge con punto de origen es el elemento
de firma visual del producto).

## 6. Contrato de la API externa

Ya está completamente especificado (endpoints, JSON de request/response,
autenticación, rate limiting) en `docs/02-api-contract.md`. Impleméntalo
exactamente como está ahí — ya fue revisado y acordado con el usuario, no
lo rediseñes.

## 7. Setup inicial (correr en este orden)

```bash
# Si el proyecto Laravel aún no existe:
composer create-project laravel/laravel . "^11.0"

# Dependencias de frontend interno (Livewire + Filament standalone):
composer require livewire/livewire
composer require filament/forms filament/tables filament/actions filament/notifications

# Copiar dentro del proyecto los archivos ya entregados:
# database/migrations/*, database/seeders/*, app/Enums/*, app/Models/*,
# app/Services/*, app/Policies/*, app/Http/Middleware/*
# (reemplazan/mergean con lo que genera el scaffold de Laravel — ver notas
# en User.php sobre mergear en vez de sobreescribir si ya lo personalizaste)

# Wiring pendiente (sección 4 de este archivo / docs/03-roadmap.md)

php artisan migrate
php artisan db:seed

# Verificación rápida:
php artisan tinker
>>> \App\Models\Company::count()   // esperado: 2
>>> \App\Models\ProfileStatus::count()  // esperado: 6 (3 por empresa)
```

## 8. Preguntas que NO debes resolver solo

Si te encuentras con una decisión de negocio no cubierta en `docs/`
(ej: qué pasa si dos comerciales editan el mismo perfil al mismo tiempo, o
cómo se ve exactamente el layout del panel), **pregunta al usuario** en vez
de asumir — este proyecto ya tuvo una sesión larga de arquitectura
precisamente para evitar improvisar sobre la marcha.
