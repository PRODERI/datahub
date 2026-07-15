# Arquitectura — Sistema de Unificación de Leads

## Contexto del problema

El área comercial maneja webinars, cursos, membresías y afiliados. Cada uno
tiene su propio formulario de registro, lo que genera perfiles de cliente
duplicados y sin visibilidad centralizada. Objetivo: un perfil único por
persona (por empresa), que registre de dónde vino, qué ha comprado, y su
estado comercial actual — todo configurable desde el panel, sin hardcodear
catálogos en código.

## Decisiones y su razonamiento

### 1. Perfiles independientes por empresa (no compartidos)

La empresa maneja 2 compañías. Si la misma persona es lead en ambas, se
decidió **no** unificarla en un perfil compartido — cada empresa tiene su
propio silo de datos, perfiles totalmente independientes. Simplifica el
modelo: no hace falta una entidad "persona global" con memberships por
empresa, `profiles.company_id` alcanza como scope.

### 2. Deduplicación: documento → email como respaldo

Al recibir un registro (de formulario o manual), se busca un perfil
existente en este orden:
1. Por `company_id + document_type_id + numero_documento`
2. Si no hay match y viene email, por `company_id + email`
3. **Caso conflicto**: si el documento coincide con un perfil A pero el
   email coincide con un perfil B *distinto* → no se resuelve
   automáticamente. Se crea un registro en `profile_merge_candidates` con
   estado `pending` para que un comercial decida manualmente (fusionar o
   descartar). Auto-resolver esto mal contaminaría la data que la app
   existe para limpiar.

El teléfono se normaliza y se guarda, pero **nunca** se usa como criterio
de dedup (es el dato menos confiable de los tres).

Toda esta lógica vive en `App\Services\ProfileMatchingService` — es el
único punto de entrada para crear o encontrar un perfil, sin importar si el
trigger es la API externa, un webhook, o creación manual desde el panel.

### 3. Cambio a "Asociado": webhook + manual

El estado "Asociado" (paga membresía) se puede disparar de 2 formas, ambas
válidas simultáneamente:
- Webhook de la pasarela de pago (automático)
- Manualmente por un comercial (para pagos que no pasan por la pasarela)

Toda la lógica de cambio de estado vive en `App\Services\ProfileStatusService`
— nunca se actualiza `profiles.profile_status_id` directo, siempre se pasa
por este Service, que además escribe en `profile_status_history` para
auditoría (quién, cuándo, desde qué estado, disparado por qué).

Los productos pueden configurar un disparador automático:
`products.triggers_status_id` → si se registra la compra de ese producto
(`profile_products`), se llama `ProfileStatusService::change()` con
`trigger_type = sistema`. Esto es exactamente lo que hace posible que "todo
sea configurable": agregar un producto nuevo que dispare un cambio de
estado no requiere tocar código, solo configurar el campo desde el panel.

### 4. `lead_sources` vs `business_lines`: catálogos separados

`lead_sources` = por dónde entró el dato (qué formulario lo capturó):
Webinar, Curso, Membresía, Afiliados, Manual.

`business_lines` = qué le vende la empresa (catálogo comercial de
productos): puede no coincidir con el origen. Confirmado con el usuario:
**sí hay cruce** — alguien entra por un webinar gratuito y termina
comprando una membresía. Por eso se mantienen como catálogos separados en
vez de fusionarlos en uno solo.

### 5. Visibilidad: todos ven todos los perfiles de la empresa

Decisión confirmada: sin restricción por perfil asignado. Simplifica el
modelo de permisos a solo 2 roles por empresa (`admin` / `comercial`) vía
la tabla pivot `company_user`, sin necesitar una tabla de asignaciones.
`admin` adicionalmente puede gestionar catálogos y eliminar perfiles;
`comercial` puede ver/crear/editar/comentar perfiles pero no gestionar
catálogos ni eliminar.

### 6. Seguridad de la API externa: un `api_key` por formulario

No un key por empresa — un key por **formulario**. Si se filtra o el
formulario se da de baja, el radio de impacto de revocarlo es mínimo (no
afecta a los demás formularios de la empresa). El key en texto plano se
genera una vez (`ApiClient::generateKey()`), se muestra al usuario, y
**nunca se persiste** — solo su hash SHA-256 (`api_key_hash`).

### 7. Frontend: Livewire + Filament standalone (sin Panel Builder)

Decisión explícita del usuario: no usar el Panel Builder de Filament (no
Resources, no Tenancy automática, no RelationManagers). Se usan los
componentes standalone (`Form`, `Table`, `Actions`, `Notifications`) dentro
de componentes Livewire propios. Esto significa:
- El scoping por empresa es manual: `{company}` va en la ruta, se resuelve
  por route model binding, y se autoriza con `CompanyPolicy::access` (vía
  el middleware `company.access`) + `$this->authorize(...)` en el `mount()`
  de cada componente (defensa en profundidad).
- No hay RelationManagers — la vista 360° de un perfil (pestañas de
  comentarios, historial de estados, compras, submissions) se arma como
  componentes Livewire hijos, cada uno con su propia `table()` scoped por
  `profile_id`.
- La creación manual de un perfil llama a `ProfileMatchingService` desde el
  método `create()`/`submit()` del propio componente Livewire — no hay un
  `CreateRecord::handleRecordCreation()` de Resource que lo haga por ti.

## Modelo de datos (16 tablas)

```
companies
document_types            (catálogo global, no por empresa)
company_user               (pivot: user ↔ company, con 'role')
profile_statuses           (catálogo por empresa)
lead_sources                (catálogo por empresa)
business_lines              (catálogo por empresa)
forms                       (agrupados por lead_source)
api_clients                 (un api_key por form_id)
products                    (bajo business_line, con triggers_status_id opcional)
profiles                    (entidad central, scoped por company_id)
profile_status_history      (auditoría de cambios de estado)
form_submissions            (evidencia de registro en un form, con raw_payload JSON)
profile_products             (compras/adquisiciones)
profile_comments             (notas de comerciales)
profile_merge_candidates     (cola de conflictos de dedup)
payment_webhook_logs         (idempotencia y auditoría de webhooks de pago)
```

Diagrama ER completo (Mermaid) generado durante la sesión de arquitectura —
pídele al usuario el archivo `erd-crm-leads.mermaid` si lo necesitas de
referencia visual; el detalle de columnas/índices/FKs está directamente en
cada archivo de `database/migrations/`, que es la fuente de verdad.

## Capas de la aplicación

```
Controllers (API)  → Form Requests → Services → Models
Livewire (interno) → mismo flujo, sin Form Request (validación vía Form de Filament)
                   → mismos Services (ProfileMatchingService, ProfileStatusService)
```

Los Services son la única fuente de verdad de la lógica de negocio. Tanto
la API externa como el panel interno llaman a los mismos dos Services — no
dupliques esta lógica en el controller de la API ni en los componentes
Livewire.
