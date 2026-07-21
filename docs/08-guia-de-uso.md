# Guía de uso — Panel DataHub

> Manual para comerciales y admins que usan el panel día a día. No cubre
> instalación ni configuración de servidor (eso está en el
> [README](../README.md)); esto es "cómo se usa la aplicación ya
> instalada".

## Contenido

- [Ingreso y seguridad de la cuenta](#ingreso-y-seguridad-de-la-cuenta)
- [Navegación general](#navegación-general)
- [Dashboard](#dashboard)
- [Perfiles](#perfiles)
- [Conflictos de duplicados](#conflictos-de-duplicados)
- [Catálogos](#catálogos)
- [Exportaciones](#exportaciones)
- [Usuarios y roles](#usuarios-y-roles)
- [Configuración de la empresa](#configuración-de-la-empresa)
- [Preguntas frecuentes](#preguntas-frecuentes)

## Ingreso y seguridad de la cuenta

El acceso a DataHub es **solo por invitación** — no existe un registro
público. Un admin de tu empresa crea tu usuario desde el panel (ver
[Usuarios y roles](#usuarios-y-roles)) y te comparte tus credenciales
iniciales.

Desde **tu perfil → Seguridad** puedes:

- Cambiar tu contraseña.
- Activar **verificación en dos pasos (2FA)**: escaneas un código QR con
  una app de autenticación (Google Authenticator, Authy, etc.) y desde ahí
  te pedirá un código de 6 dígitos cada vez que inicies sesión.
- Registrar una **passkey** (huella, Face ID, llave de seguridad) para
  entrar sin escribir contraseña.

Se recomienda activar al menos una de las dos capas adicionales (2FA o
passkey) si tu cuenta tiene rol de admin en alguna empresa.

## Navegación general

Todo el panel está organizado **por empresa** — si tu usuario pertenece a
más de una empresa, DataHub recuerda la última que visitaste y la usa como
predeterminada la próxima vez que entres. Los datos de una empresa nunca
se mezclan con los de otra: cada perfil, catálogo y usuario pertenece
exclusivamente a una.

El menú lateral muestra únicamente las secciones para las que tu rol tiene
permiso — si no ves una opción (por ejemplo, "Roles" o "Configuración"),
es porque tu rol actual no la tiene habilitada, no un error.

## Dashboard

Vista rápida de la empresa activa, con filtro de rango de fechas
("Desde"/"Hasta") que afecta a todas las gráficas de la página:

- **Perfiles nuevos**, **Ingresos** y **Leads recibidos** — totales del
  rango seleccionado.
- **Perfiles por estado** — cuántos perfiles hay en cada estado
  configurado (No Afiliado / Afiliado / Asociado, o los que tu empresa
  haya definido).
- **Perfiles nuevos en el tiempo** y **Leads recibidos en el tiempo** —
  series diarias.
- **Ingresos por producto** (top 10) y **por línea de negocio**.
- **Leads por formulario** y **por fuente**.

## Perfiles

Es el listado central de personas registradas para tu empresa. Todos los
comerciales de la empresa ven todos los perfiles — no hay restricción por
"perfiles asignados a mí".

- **Buscar**: por nombre, documento, email o teléfono.
- **Crear perfil manual**: para cuando un comercial registra a alguien que
  no llegó por un formulario ni una compra (ej. contacto directo).
- **Ver detalle de un perfil**: historial de comentarios, historial de
  cambios de estado (con quién y cuándo lo cambió), formularios que ha
  diligenciado, y compras registradas.
- **Cambiar estado**: cualquier comercial puede mover un perfil entre los
  estados configurados (ej. de "No Afiliado" a "Afiliado"). Cada cambio
  queda en el historial de auditoría del perfil — no se puede editar ni
  borrar ese historial.
- **Comentarios**: para dejar contexto visible a otros comerciales sobre
  ese perfil (ej. "prometió pagar la próxima semana").
- **Eliminar un perfil**: acción restringida — solo quien tenga el permiso
  "Eliminar perfiles" puede hacerlo (ver [Usuarios y roles](#usuarios-y-roles)).

Los perfiles llegan a este listado por 3 caminos: un formulario externo
(WordPress u otro) vía la API de leads, un aviso de compra aprobada vía el
webhook de la plataforma de pagos, o creación manual desde el panel.

## Conflictos de duplicados

A veces un lead o una compra trae un documento de identidad y un email
que, al buscarlos por separado, apuntan a **dos perfiles distintos ya
existentes**. DataHub nunca decide solo cuál es el correcto — el caso
queda aquí, en esta pantalla, para que alguien lo revise a mano.

Cada conflicto muestra los dos perfiles candidatos lado a lado. Quien
tenga el permiso de resolver conflictos elige: fusionar ambos perfiles en
uno solo, o descartar el conflicto (dejar los dos perfiles separados
porque en realidad son personas distintas).

## Catálogos

Los catálogos son listas configurables — nada de esto está fijo en el
código, cualquier admin de empresa los edita desde aquí:

- **Fuentes de leads**: de dónde vino el contacto (ej. Instagram, Facebook
  Ads, referido). Es independiente de qué compró — un mismo lead puede
  venir de una fuente y terminar comprando un producto de otra línea de
  negocio.
- **Líneas de negocio**: agrupan productos (ej. "Membresías", "Cursos").
  Cada línea puede tener configurado un "estado que dispara" — si un
  producto nuevo de esa línea llega por el webhook de compras sin estar
  aún en el catálogo, hereda ese estado automáticamente al crearse.
- **Productos**: catálogo de lo que se vende, con su código/SKU (debe
  coincidir exactamente con el que envía la plataforma de pagos) y,
  opcionalmente, qué estado dispara en el perfil cuando se compra.
- **Estados de perfil**: los estados posibles de un cliente en tu empresa
  (por defecto: No Afiliado → Afiliado → Asociado). Se pueden agregar,
  reordenar o desactivar; el orden importa para la regla de "nunca bajar
  de estado" que usan los formularios (ver más abajo).
- **Formularios**: registra aquí cada formulario externo (de WordPress u
  otro sistema) que te envía leads. Los formularios en sí se diseñan en
  WordPress — en DataHub solo se registra el formulario como referencia y
  se genera su API key.
  - **API keys**: desde cada formulario puedes generar una API key —
    se muestra en texto plano **una sola vez**, cópiala de inmediato y
    pégala en la configuración del formulario en WordPress (o el sistema
    que corresponda). Si se pierde, hay que generar una nueva (invalida la
    anterior).
  - **Estado inicial**: opcionalmente, puedes configurar que los leads que
    lleguen de un formulario específico (ej. un formulario de
    "Afiliados") entren directamente con un estado más alto que el
    default de la empresa. Esto aplica tanto a perfiles nuevos como a
    perfiles que ya existían — pero **nunca baja** el estado de alguien
    que ya estaba más arriba (ej. si ya era "Asociado", un lead de
    "Afiliados" no lo regresa a "Afiliado").
- **Importar**: sube un CSV con perfiles que ya tenías en otro sistema
  (Excel, gestión manual, etc.). Descarga primero la plantilla desde esta
  misma pantalla para asegurarte de usar las columnas correctas. La
  importación corre en segundo plano — la tabla de esta pantalla se
  actualiza sola mientras se procesa, y al terminar muestra cuántos
  perfiles se crearon, cuántos coincidieron con uno ya existente, cuántos
  quedaron en conflicto, y el detalle de cualquier fila con error.

## Exportaciones

Genera un archivo Excel/CSV con los perfiles de tu empresa (con los
filtros que necesites) para reportes o análisis fuera del panel. Cada
exportación queda en un historial con su propio enlace de descarga —no es
necesario volver a generarla si ya existe una reciente.

## Usuarios y roles

Solo visible para quien tenga el permiso correspondiente.

- **Usuarios**: crear cuentas nuevas para tu empresa y asignarles un rol.
  Como no hay registro público, esta es la única forma de que alguien
  nuevo entre a DataHub.
- **Roles**: además de los dos roles base —
  - **admin**: todos los permisos.
  - **comercial**: acceso operativo básico (ver y trabajar perfiles,
    resolver conflictos) sin permisos administrativos.

  — un admin de empresa puede crear **roles personalizados**, combinando
  cualquiera de estos permisos:

  | Permiso | Qué habilita |
  |---|---|
  | Eliminar perfiles | Borrar un perfil (soft delete) |
  | Gestionar catálogos y productos | Crear/editar/eliminar en todos los catálogos (fuentes, líneas de negocio, productos, estados, formularios, importaciones) |
  | Gestionar usuarios de la empresa | Crear usuarios y asignarles rol |
  | Gestionar configuración de la empresa | Notificaciones y webhook de compras |
  | Gestionar roles y permisos | Crear/editar roles personalizados |
  | Fusionar o descartar conflictos de perfiles duplicados | Resolver la cola de Conflictos |

  Ver, comentar y cambiar el estado de un perfil está siempre disponible
  para cualquier miembro de la empresa — no depende de ningún permiso de
  esta tabla.

## Configuración de la empresa

Solo visible para admins.

- **Notificar leads nuevos**: si está activo, los comerciales reciben un
  correo cada vez que entra un lead nuevo por la API. Los conflictos de
  duplicados siempre se notifican a los admins, sin importar esta opción.
- **Webhook de compras**: aquí se genera el secreto que tu plataforma de
  pagos usa para firmar los avisos de compra aprobada (ver
  [docs/07-guia-integracion-webhook-compras.md](07-guia-integracion-webhook-compras.md)
  para entregárselo al equipo que la construye). El secreto se muestra
  **una sola vez** al generarlo — si se pierde, hay que regenerarlo (esto
  invalida el anterior, así que hay que avisarle a esa plataforma).
- **Límite de peticiones del webhook**: por defecto 60 por minuto; solo
  hace falta subirlo si la plataforma de pagos lo necesita.

## Preguntas frecuentes

**Cambié el estado de un perfil por error, ¿puedo deshacerlo?**
Sí — vuelve a cambiarlo al estado anterior desde el detalle del perfil.
Ambos cambios (el de error y la corrección) quedan registrados en el
historial, por transparencia — no se puede "borrar" un cambio de estado ya
hecho.

**Subí un CSV de importación y no veo que pase nada.**
La importación se procesa en segundo plano; la tabla de la pantalla
"Importar" se actualiza sola mientras está en curso. Si queda mucho tiempo
en "Pendiente" sin avanzar a "Procesando", avisa al equipo técnico — puede
ser que el worker de colas del servidor no esté corriendo.

**Un lead llegó duplicado en vez de coincidir con el perfil que ya
existía.**
Revisa que el documento y/o email que envió el formulario/plataforma de
pagos coincidan exactamente con los que ya tiene el perfil existente. Si
coinciden y aun así se creó un perfil nuevo, o si el caso quedó en
"Conflictos" en vez de coincidir directamente, es normal cuando el
documento y el email apuntan a personas distintas en el sistema — revísalo
ahí.

**No veo la opción "Roles" ni "Configuración" en el menú.**
Tu rol actual no tiene esos permisos habilitados — pídele a un admin de tu
empresa que te los asigne si los necesitas, o que agregue lo que haga
falta desde su propia sesión.
