# Contrato del webhook de compras (plataforma interna de pagos)

> Reemplaza por completo el contrato anterior pensado para conectarse
> directo a ePayco (sección "POST /api/v1/payments/webhook/{provider}" de
> `docs/02-api-contract.md`, ahora obsoleta). Este documento es el que se
> comparte con el equipo que construye la plataforma propia que gestiona
> los pagos — define exactamente qué debe enviar y cómo.

## 1. Quién llama a quién

La empresa tiene su propia plataforma de pagos (ya integrada con ePayco de
su lado). Esta API **no** habla con ePayco directamente — recibe un aviso
de esa plataforma interna cada vez que un pago queda **aprobado**. Pagos
pendientes o rechazados no deben enviarse (evita ruido en este sistema).

## 2. Endpoint

```
POST /api/v1/companies/{company_id}/purchases/webhook
Content-Type: application/json
X-Signature: sha256=<hash>
```

`{company_id}` es el identificador de la empresa en este sistema (se les
entrega junto con el secreto). No es información sensible por sí sola — la
autenticidad la garantiza la firma, no la URL.

## 3. Autenticación — firma HMAC

1. La empresa genera un **secreto** desde el panel (Configuración →
   "Generar secreto de webhook de compras"). Se muestra una sola vez —
   guárdalo de tu lado, nosotros solo guardamos su hash.
2. Por cada request, calculas:
   ```
   firma = HMAC_SHA256(cuerpo_crudo_del_request, secreto)
   ```
   y la mandas en el header `X-Signature: sha256=<firma en hexadecimal>`.
3. El cuerpo debe firmarse **tal cual se envía** (bytes exactos del JSON),
   no un objeto reconstruido — si el hash no coincide byte a byte, la
   firma no valida.
4. Si la firma no es válida o el secreto no está configurado para esa
   empresa → `401`.

## 4. Cuerpo del request

```json
{
  "event_id": "string, requerido — identificador único de este evento",
  "cliente": {
    "tipo_documento": "string, opcional (ej. \"CC\", \"CE\") — se asume \"CC\" si no viene",
    "numero_documento": "string, opcional",
    "email": "string, opcional"
  },
  "producto": {
    "codigo": "string, requerido — debe ser idéntico al SKU configurado en nuestro catálogo de Productos",
    "nombre": "string, requerido — nombre visible del producto",
    "linea_negocio": "string, requerido — nombre de la línea de negocio (ej. \"Membresías\")"
  },
  "monto": "number, requerido",
  "moneda": "string, opcional — default \"COP\" si no viene",
  "fecha_compra": "string ISO 8601, opcional — default el momento en que llega el webhook",
  "referencia_pago": "string, opcional — su propia referencia interna, se guarda solo como dato de auditoría"
}
```

**Reglas de `cliente`:** al menos uno de `numero_documento` o `email` es
obligatorio (los dos vacíos → `422`). Con ambos presentes se enlaza mejor
con el perfil correcto — es lo recomendado.

**Ejemplo completo:**

```json
{
  "event_id": "evt_8f3a2b1c",
  "cliente": {
    "tipo_documento": "CC",
    "numero_documento": "1082345678",
    "email": "cliente@email.com"
  },
  "producto": {
    "codigo": "MEMB-ANUAL-2026",
    "nombre": "Membresía Anual 2026",
    "linea_negocio": "Membresías"
  },
  "monto": 150000,
  "moneda": "COP",
  "fecha_compra": "2026-07-16T22:00:00-05:00",
  "referencia_pago": "pay_abc123"
}
```

## 5. Respuestas

| Código | Cuándo |
|---|---|
| `200` | Recibido correctamente (aunque el procesamiento interno sea asíncrono) |
| `401` | Firma inválida o empresa sin secreto configurado |
| `422` | Falta `event_id`, `producto.codigo`, `producto.nombre`, `producto.linea_negocio`, `monto`, o falta documento y email a la vez |

La respuesta `200` no garantiza que el perfil/producto ya se haya
procesado — solo que el evento fue aceptado y quedó encolado (ver sección
7). No hace falta que la plataforma emisora espere ni reintente por eso.

## 6. Idempotencia

Si el mismo `event_id` llega dos veces, la segunda vez responde `200`
inmediatamente sin volver a procesar nada. Reintentos por timeout de tu
lado son seguros de repetir.

## 7. Qué pasa internamente al recibir un evento válido

1. Se guarda el evento (bitácora auditable, `payment_webhook_logs`).
2. Se busca el perfil por documento y/o email (mismo mecanismo de
   deduplicación que usa toda la app — si hay conflicto entre los dos, no
   se decide solo, queda pendiente para revisión manual).
3. Se busca el producto por `codigo` (= `sku` en nuestro catálogo) dentro
   de esa empresa.
   - Si no existe, se crea automáticamente: se busca o crea la línea de
     negocio por `linea_negocio`, y el producto queda activo con ese
     nombre y código.
   - Si esa línea de negocio tiene configurado un "estado que dispara"
     (Catálogos → Líneas de negocio), el producto nuevo lo hereda
     automáticamente. Si no lo tiene, el producto queda sin disparador y
     se le avisa por correo a los admins de la empresa para que lo
     revisen — pasa una sola vez, en la creación, no en cada compra.
4. Se registra la compra en el historial del perfil.
5. Si el producto (nuevo o ya existente) tiene un estado configurado para
   disparar, el perfil cambia de estado automáticamente (ej. pasa a
   "Asociado"), con su registro en el historial de auditoría del perfil.

## 8. Límite de peticiones

`60 req/min` por empresa por defecto. Como es una integración propia (no
formularios de terceros), no debería ser un límite real en la práctica —
si su plataforma necesita más, se ajusta configurando la empresa.

## 9. Qué se eliminó del contrato anterior

El contrato viejo asumía conexión directa a ePayco: firma propia de
ePayco (`p_cust_id_cliente`/`p_key`), campos `x_*`, y un solo proveedor
fijo. Todo eso se eliminó — ya no aplica. Si en el futuro se conecta un
proveedor de pagos distinto directamente (sin pasar por la plataforma
interna), es un contrato nuevo, no una variación de este.
