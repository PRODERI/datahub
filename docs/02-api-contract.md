# Contrato de la API externa

Esta API es para sistemas externos (formularios en WordPress, la pasarela
de pago) — **no** es la que usa el panel interno (ese es Livewire directo a
Eloquent, sin API REST intermedia). Implementar exactamente como está
especificado aquí.

## Autenticación (endpoint de ingesta)

Un `api_key` por formulario, no por empresa (ver razonamiento en
`01-architecture.md`, punto 6).

```
Authorization: Bearer {api_key}
```

El middleware de autenticación:
1. Extrae el bearer token
2. Llama `ApiClient::findByPlainKey($token)` (hashea con SHA-256 y busca por
   `api_key_hash`, filtrando `is_active = true`)
3. Si no hay match → `401`
4. Si hay match → resuelve `company_id` y `form_id` **desde el `ApiClient`
   encontrado**, nunca desde el body del request (no confiar en nada que
   venga en el payload para identificar empresa/formulario)
5. Actualiza `last_used_at`

## `POST /api/v1/leads`

**Headers:**
```
Authorization: Bearer {api_key}
Content-Type: application/json
```

**Body:**
```json
{
  "submitted_at": "2026-07-10T14:32:00-05:00",
  "procedencia": "Webinar Fraude Julio 2026",
  "profile": {
    "document_type": "CC",
    "numero_documento": "1082345678",
    "email": "cliente@email.com",
    "telefono": "+57 300 1234567",
    "nombre_completo": "Juan Pérez",
    "ciudad": "Barranquilla",
    "pais": "Colombia"
  },
  "custom_fields": {
    "empresa": "ACME S.A.S",
    "cargo": "Gerente"
  }
}
```

Nota: **no** se envía `form_id` ni `company_id` en el body — se resuelven
del `api_key`. Menos superficie de ataque.

> **Actualizado 2026-07-15** — reconciliado contra los campos reales que
> mandan los formularios de WordPress (confirmado con el usuario):
> - `profile.nombres`/`profile.apellidos` (separados) → **reemplazados**
>   por un solo `profile.nombre_completo`. Los formularios reales no
>   separan nombre/apellido, y partirlo heurísticamente en el backend
>   ensucia justo el dato que esta app existe para limpiar. Se guarda
>   completo en `profiles.nombres`; `profiles.apellidos` queda `null` para
>   estos leads.
> - `profile.document_type`: los formularios reales casi nunca lo mandan
>   (solo piden "Numero de identificación" suelto). Si no viene, el
>   backend **asume `CC`** — si se dejara `null`, el matching por
>   documento de `ProfileMatchingService` nunca se activaría (requiere
>   `document_type_id` + `numero_documento` juntos) y el dedup dependería
>   100% del email.
> - `procedencia` (nuevo campo top-level, opcional): campo oculto de los
>   formularios que identifica la campaña/webinar/curso específico cuando
>   varias páginas comparten el mismo `form_id`/`api_key` (ej: "Webinar
>   Fraude Julio 2026"). Se guarda en `form_submissions.procedencia` (columna
>   propia, no solo dentro de `raw_payload`) porque es el dato central para
>   que marketing haga seguimiento de en qué formularios se ha registrado
>   cada perfil y cuándo.

**Validación (`StoreLeadRequest`):**
- Al menos uno de `profile.numero_documento` o `profile.email` es
  obligatorio → si ambos vienen vacíos, `422`
- `profile.email`: formato válido si viene
- `profile.document_type`: si viene, debe existir en `document_types.codigo`
  (usar `DocumentType::resolveId()` para traducir a id; si el código no
  existe, `422`); si no viene, se asume `CC`
- `submitted_at`: opcional, si no viene usar `now()`
- `custom_fields`: cualquier estructura, no se valida field por field — se
  guarda completo en `form_submissions.raw_payload` junto con `profile`

**Flujo del controller (`LeadIngestionController`):**
1. Middleware ya resolvió `$apiClient` (con `company_id`, `form_id`)
2. Resolver `document_type_id` desde `profile.document_type` (o `'CC'` si
   no vino)
3. Llamar `ProfileMatchingService::createOrMatch([...], source: 'form')`
4. Crear el `FormSubmission` (`profile_id`, `form_id`, `procedencia`,
   `submitted_at`, `raw_payload` = body completo del request)
5. Responder según el `ProfileMatchResult`

**Respuesta (200/201) — perfil nuevo o match limpio:**
```json
{
  "status": "created",
  "profile_id": "0197a1b2-3c4d-7e5f-8a9b-0c1d2e3f4a5b",
  "form_submission_id": "0197a1b2-4d5e-7f6a-9b0c-1d2e3f4a5b6c"
}
```
`status` es `"created"` o `"matched"` según `ProfileMatchResult->status`.
Nota: todos los IDs del sistema son UUID (string), no enteros — cambio
aplicado a toda la BD por decisión del usuario (ver sesión de julio 2026),
no es un rediseño puntual de este endpoint.

**Respuesta (201) — conflicto de dedup:**
```json
{
  "status": "conflict",
  "profile_id": "0197a1b2-3c4d-7e5f-8a9b-0c1d2e3f4a5b",
  "form_submission_id": "0197a1b2-4d5e-7f6a-9b0c-1d2e3f4a5b6c",
  "merge_candidate_id": "0197a1b2-5e6f-7a7b-8c9d-1e2f3a4b5c6d"
}
```
Importante: el conflicto **nunca** debe fallar la ingesta con un error —
siempre `201`, el registro se guarda igual, el conflicto se resuelve
después en el panel.

**Errores estándar:**
```json
{
  "error": {
    "code": "validation_error",
    "message": "El campo email no tiene un formato válido",
    "details": { "email": ["El campo email no es válido"] }
  }
}
```
Códigos: `401` (key inválida/inactiva), `422` (validación), `429` (rate
limit), `500` (log estructurado, **nunca** stack trace en la respuesta).

## Rate limiting

Throttle por `api_key` (no por IP — varios formularios pueden compartir
servidor de origen). Default `60 req/min`, configurable por `api_client`
(`rate_limit_per_minute`).

Reintentos del mismo formulario (timeout del lado del cliente) no son un
problema — no es destructivo, simplemente crea otro `form_submission` para
el mismo perfil (información válida: "volvió a registrarse").

## `POST /api/v1/payments/webhook/{provider}`

Separado del endpoint de ingesta — autenticación distinta (firma específica
del proveedor de pago, no `api_key`).

**Flujo:**
1. Verificar firma según el proveedor (Wompi/PayU/ePayco firman distinto —
   confirmar con el usuario cuál(es) usar antes de implementar la
   verificación específica)
2. Guardar primero en `payment_webhook_logs` con `idempotency_key` = event
   id del proveedor (evita reprocesar si el proveedor reintenta)
3. Si `idempotency_key` ya existe → responder `200` sin reprocesar
4. Encolar `ProcessPaymentWebhookJob` (procesamiento asíncrono — el
   proveedor solo necesita un `200 OK` rápido)
5. Responder `200` inmediatamente

**Dentro del Job:**
1. Buscar el perfil por `payment_reference`/documento/email según lo que
   mande el proveedor en el payload
2. Si no se encuentra perfil → marcar `payment_webhook_logs.error`, dejar
   `processed = false` para revisión manual (no fallar el job silenciosamente)
3. Si se encuentra → registrar la compra en `profile_products` (`source =
   webhook`) y, si el producto tiene `triggers_status_id`, llamar
   `ProfileStatusService::change()` con `trigger_type = webhook` y
   `source_reference = idempotency_key`
4. Marcar `payment_webhook_logs.processed = true`, vincular `profile_id`

## Nota de seguridad para quien administra los formularios

Si los formularios están en WordPress con JS en el navegador del
visitante, el `api_key` **nunca** debe estar en ese JS (se ve con
inspeccionar elemento). El submit debe ir primero al backend de WordPress
(PHP), y es ese backend el que llama a esta API server-to-server. Confirmar
esto con quien administra los formularios antes de ir a producción.
