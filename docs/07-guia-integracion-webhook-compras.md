# Guía de integración — Webhook de compras hacia DataHub

> Para el equipo que construye/mantiene la plataforma interna de pagos.
> Este documento explica, paso a paso, qué debe enviar su plataforma a
> DataHub cada vez que se aprueba una compra, y cómo firmar y verificar
> cada envío. No necesitan acceso al código de DataHub para integrarse —
> todo lo que necesitan está aquí.

## 1. Qué es esto y cuándo se usa

DataHub es el sistema donde la empresa centraliza los perfiles de clientes
y su historial de compras. Cada vez que un pago queda **aprobado** en su
plataforma, deben avisarle a DataHub enviando un evento a esta API. DataHub
usa ese evento para:

- Encontrar (o crear) el perfil del cliente.
- Registrar la compra en su historial.
- Si el producto lo tiene configurado, cambiar automáticamente el estado
  del cliente (por ejemplo, de "No afiliado" a "Asociado").

**Importante:** solo se debe notificar cuando el pago queda **aprobado**.
No envíen eventos de pagos pendientes, rechazados o en proceso — DataHub
no hace nada con esos y solo generarían ruido.

## 2. Resumen rápido

| | |
|---|---|
| **Método** | `POST` |
| **URL** | `https://{dominio-de-datahub}/api/v1/companies/{company_id}/purchases/webhook` |
| **Content-Type** | `application/json` |
| **Autenticación** | Firma HMAC-SHA256 en el header `X-Signature` (sección 4) |
| **Respuesta esperada** | `200` con `{"status": "received"}` |
| **Reintentos** | Seguros de repetir — el evento es idempotente por `event_id` (sección 7) |
| **Límite de peticiones** | 60 por minuto por empresa (configurable, sección 8) |

`{company_id}` y el secreto de firma se los entrega el equipo de DataHub
una sola vez, al activar la integración (ver sección 4.1). Ninguno de los
dos cambia salvo que ustedes mismos regeneren el secreto desde el panel.

## 3. Estructura del JSON

### 3.1 Todos los campos

| Campo | Tipo | Obligatorio | Descripción |
|---|---|---|---|
| `event_id` | string | **Sí** | Identificador único de este evento en su plataforma (ej. el ID de la transacción). Habilita reintentos seguros — ver sección 7. |
| `cliente` | objeto | **Sí** | Datos de la persona que compró. Ver 3.2. |
| `cliente.tipo_documento` | string | No | Código del tipo de documento (`CC`, `CE`, `PA`, etc). Si no lo envían, DataHub asume `CC`. |
| `cliente.numero_documento` | string | Ver 3.2 | Número de documento del cliente. |
| `cliente.email` | string | Ver 3.2 | Email del cliente. Debe ser un email con formato válido. |
| `producto` | objeto | **Sí** | Qué se compró. Ver 3.3. |
| `producto.codigo` | string | **Sí** | El SKU/código del producto. Debe coincidir **exactamente** con el código configurado en el catálogo de Productos de DataHub. |
| `producto.nombre` | string | **Sí** | Nombre visible del producto. |
| `producto.linea_negocio` | string | **Sí** | Nombre de la línea de negocio a la que pertenece (ej. `"Membresías"`, `"Cursos"`). |
| `monto` | number | **Sí** | Valor de la compra. Numérico, sin símbolos ni separadores de miles. |
| `moneda` | string | No | Default `"COP"` si no se envía. |
| `fecha_compra` | string (ISO 8601) | No | Fecha/hora en que se aprobó el pago. Si no se envía, DataHub usa el momento en que recibe el webhook. |
| `referencia_pago` | string | No | Su referencia interna de la transacción. Se guarda solo como dato de auditoría, DataHub no la usa para nada más. |

### 3.2 Regla del objeto `cliente`

Deben enviar **al menos uno** de `numero_documento` o `email` (los dos
vacíos = la petición se rechaza con `422`). Si pueden enviar ambos, mejor
— así DataHub encuentra con más precisión el perfil correcto y evita
duplicados.

### 3.3 Sobre `producto.codigo` y `producto.linea_negocio`

- Si el `codigo` ya existe en el catálogo de Productos de esa empresa en
  DataHub, se usa ese producto tal cual está configurado ahí (el `nombre`
  y `linea_negocio` que envíen en ese caso no sobreescriben nada, son
  solo para cuando el producto es nuevo).
- Si el `codigo` **no existe todavía**, DataHub lo crea automáticamente
  usando el `nombre` y `linea_negocio` que enviaron. Por eso es importante
  mandar esos dos campos siempre, aunque el producto ya exista de antes.

### 3.4 Ejemplo completo de request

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

## 4. Autenticación — firma HMAC-SHA256

Este endpoint no usa API key ni token Bearer. La autenticidad de cada
petición se garantiza con una firma que ustedes calculan y DataHub
verifica.

### 4.1 El secreto

DataHub genera un secreto por empresa desde su panel (Configuración →
"Generar secreto de webhook de compras"). **Se muestra una sola vez** —
el equipo de DataHub debe entregárselos de forma segura (no por chat/email
sin cifrar) apenas lo genere. DataHub solo guarda el hash de ese secreto,
no el valor en texto plano — si se pierde, hay que regenerarlo (e
invalida el anterior).

### 4.2 Cómo calcular la firma

```
firma = HMAC_SHA256(cuerpo_crudo_del_request, secreto)
```

El resultado se envía en hexadecimal, en el header:

```
X-Signature: sha256=<firma_en_hexadecimal>
```

**El punto más importante de toda esta guía:** la firma se calcula sobre
los **bytes exactos** del cuerpo JSON tal como se van a enviar por la red
— no sobre un objeto que reconstruyan después, ni sobre una versión
"bonita"/reformateada del JSON. Si el JSON se serializa de nuevo (aunque
sea con los mismos datos) antes de firmar, el orden de las llaves o los
espacios pueden cambiar, el hash no va a coincidir, y DataHub responderá
`401` aunque los datos sean correctos. La forma segura es: primero
serializar el JSON a string, firmar ese string tal cual, y enviar ese
mismo string como cuerpo del request (sin volver a tocarlo).

### 4.3 Ejemplos de código

**PHP:**

```php
$body = json_encode($payload); // el mismo string que se va a enviar
$secreto = 'el-secreto-que-les-dieron';
$firma = hash_hmac('sha256', $body, $secreto);

$headers = [
    'Content-Type: application/json',
    'X-Signature: sha256=' . $firma,
];

// Enviar $body tal cual (no volver a codificar $payload de nuevo).
```

**Node.js:**

```js
const crypto = require('crypto');

const body = JSON.stringify(payload); // el mismo string que se va a enviar
const secreto = 'el-secreto-que-les-dieron';
const firma = crypto.createHmac('sha256', secreto).update(body).digest('hex');

const headers = {
  'Content-Type': 'application/json',
  'X-Signature': `sha256=${firma}`,
};

// Enviar `body` tal cual (no volver a serializar `payload` de nuevo).
```

**Python:**

```python
import hmac
import hashlib
import json

body = json.dumps(payload)  # el mismo string que se va a enviar
secreto = "el-secreto-que-les-dieron"
firma = hmac.new(secreto.encode(), body.encode(), hashlib.sha256).hexdigest()

headers = {
    "Content-Type": "application/json",
    "X-Signature": f"sha256={firma}",
}

# Enviar `body` tal cual (no volver a serializar `payload` de nuevo).
```

## 5. Respuestas del servidor

| Código | Cuándo ocurre | Qué hacer |
|---|---|---|
| `200` | El evento se recibió y quedó aceptado para procesar. | Nada — el evento fue aceptado. El procesamiento interno (buscar/crear perfil, registrar compra, cambiar estado) es asíncrono; un `200` no significa que ya se aplicó todo, solo que se recibió correctamente. |
| `401` | La firma no es válida, no llegó el header `X-Signature`, o la empresa no tiene un secreto configurado en DataHub. | Revisar que estén firmando el cuerpo exacto (sección 4.2) y que el secreto sea el vigente (no uno regenerado/viejo). |
| `422` | Falta algún campo obligatorio, o `cliente` no trae ni documento ni email. | Revisar el cuerpo del request contra la tabla de la sección 3.1. La respuesta incluye el detalle de qué campo falló. |

Ejemplo de respuesta exitosa:

```json
{
  "status": "received"
}
```

Ejemplo de respuesta con error de validación (`422`):

```json
{
  "error": {
    "code": "validation_error",
    "message": "El campo producto.codigo es obligatorio.",
    "details": {
      "producto.codigo": ["El campo producto.codigo es obligatorio."]
    }
  }
}
```

## 6. Idempotencia y reintentos

Cada evento se identifica por su `event_id`. Si el mismo `event_id` llega
más de una vez (por ejemplo, porque su plataforma reintentó tras un
timeout de red), DataHub responde `200` inmediatamente la segunda vez sin
volver a procesar nada. Esto significa que **reintentar es siempre seguro**
— no genera compras duplicadas ni cambios de estado duplicados. Usen esto
a su favor: si no obtienen `200` (timeout, error de red, `5xx`), pueden
reintentar el mismo evento con el mismo `event_id` sin preocuparse.

## 7. Límite de peticiones

Por defecto, `60 peticiones por minuto` por empresa. Al ser una
integración propia (no un formulario de terceros), este límite no debería
ser un problema en la práctica. Si su plataforma necesita enviar más
eventos por minuto, avisen al equipo de DataHub para que lo ajusten desde
el panel de esa empresa.

## 8. Checklist antes de salir a producción

1. Confirmar con el equipo de DataHub cuál es el `company_id` y el
   secreto vigente para su empresa.
2. Armar un request de prueba con un `event_id` claramente de prueba
   (ej. `test_001`) y un documento/email ficticio, para no crear un
   perfil real por accidente.
3. Verificar que el cuerpo que firman es exactamente el mismo string que
   envían (sección 4.2) — es el error más común al integrar este tipo de
   firma.
4. Enviar el request de prueba y confirmar que responde `200`.
5. Si responde `401`: revisar que el secreto usado sea el correcto y que
   no se esté re-serializando el JSON entre el momento de firmar y el de
   enviar.
6. Si responde `422`: revisar el mensaje de error, indica exactamente qué
   campo falta o está mal.
7. Una vez confirmado, repetir con un `event_id` distinto simulando una
   compra real completa, y validar en DataHub (panel → Perfiles) que el
   perfil y la compra quedaron registrados correctamente.

## 9. Preguntas frecuentes

**¿Qué pasa si el cliente ya existe en DataHub?**
Se busca por documento y/o email; si se encuentra, la compra se agrega a
su historial existente, no se crea un perfil nuevo.

**¿Qué pasa si el documento y el email en nuestro evento apuntan a dos
perfiles distintos en DataHub?**
DataHub no decide solo — la compra se registra sobre el perfil encontrado
por documento, y el caso queda marcado para que un comercial lo revise
manualmente. No es un error de su parte, no necesitan hacer nada distinto.

**¿Necesitamos enviar `producto.nombre` y `producto.linea_negocio` si el
producto ya existe en DataHub?**
Sí, siempre — es la única forma de que DataHub sepa cómo crear el
producto la primera vez que ve ese `codigo`. Una vez creado, esos dos
campos no vuelven a usarse para ese producto.

**¿Qué moneda debemos usar si nuestra plataforma solo maneja pesos
colombianos?**
Pueden omitir `moneda` — DataHub asume `"COP"` por defecto.

**¿Podemos enviar pagos pendientes o rechazados "por si acaso"?**
No, por favor no. Solo pagos aprobados — cualquier otro estado no se
procesa y solo generaría ruido en la bitácora de eventos.

## 10. Contacto

Ante cualquier duda durante la integración (credenciales, códigos de
producto, límites de rate, etc.), contactar al equipo de DataHub antes de
salir a producción con la integración.
