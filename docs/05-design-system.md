# Sistema de diseño — Tokens de color y tipografía

Especificación para implementar el sistema visual acordado. No es código
terminado — define qué construir, el código exacto queda a criterio de
Claude Code.

## 1. Migración: color en `lead_sources`

`profile_statuses` ya tiene columna `color` (hex). `lead_sources` no la
tiene, y la necesita para el "punto de origen" en los badges (ver sección
4). Agregar:

- `lead_sources.color` — `string(7)`, default `#8B8578`.

Actualizar `$fillable` de `App\Models\LeadSource` para incluir `color`.

## 2. Seeders — actualizar colores default

**`ProfileStatusSeeder`** — reemplazar los hex actuales por estos (mismos
3 estados, mismo `is_default`/`orden`, solo cambia `color`):
- No Afiliado → `#8B8578`
- Afiliado → `#1B3A5C`
- Asociado → `#1E7A5F`

**`LeadSourceSeeder`** — agregar `color` a cada fuente:
- Webinar → `#C08A2E`
- Curso → `#6C63A6`
- Membresía → `#1E7A5F`
- Afiliados → `#B24A3D`
- Manual → `#8B8578`

Estos son defaults editables desde el panel de catálogos (Fase 2, sección
4) — un admin puede cambiarlos por empresa sin tocar código.

## 3. `tailwind.config.js`

Agregar a `theme.extend`:

```
colors:
  primary   → #1B3A5C   (nav, enlaces, botones secundarios, texto sobre acento)
  accent    → #C08A2E   (único uso saturado: CTA principal — no decorar con esto en otros lados)
  canvas    → #F7F5F1   (fondo de página)
  ink       → #1C1B19   (texto primario)
  subtle    → #726F65   (texto secundario, labels de columnas)
  hairline  → #E4E0D8   (bordes, dividers)

fontFamily:
  display → "Space Grotesk"     (títulos de sección, nav, nombre de empresa)
  sans    → "Instrument Sans"   (reemplaza el default de Tailwind — cuerpo, tablas, formularios)
  mono    → "IBM Plex Mono"     (documentos, fechas, montos, IDs — cualquier dato tabular/preciso)
```

**Importante:** los colores de `profile_statuses` y `lead_sources` NO van
en Tailwind — son hex dinámicos que vienen de la base de datos por
empresa (configurable, sección 2). Se aplican con `style="..."` inline
usando el valor de `$status->color` / `$leadSource->color`, nunca como
clase Tailwind fija. No los seed en el config.

## 4. Carga de tipografías

Opción rápida (usar para avanzar ahora): `<link>` a Google Fonts en
`resources/views/layouts/app.blade.php`, las 3 familias con los pesos que
se usan (Space Grotesk 500/600, Instrument Sans 400/500/600, IBM Plex Mono
400/500).

Opción mejor (para después, no bloquea nada ahora): self-host con
`@fontsource-variable/space-grotesk`, `@fontsource-variable/instrument-sans`,
`@fontsource/ibm-plex-mono` vía npm + import en `resources/css/app.css`,
evita depender de Google Fonts en runtime.

## 5. Registro de color en Filament (standalone, sin Panel)

Sin Panel Builder, el registro va directo en `AppServiceProvider::boot()`
(no en un Panel provider):

```
FilamentColor::register([
    'primary' => Color::hex('#1B3A5C'),
    'accent'  => Color::hex('#C08A2E'),
]);
```

`Color::hex()` genera automáticamente la escala de tonos completa (50-950)
que Filament necesita internamente para sus propios componentes (botones,
focus rings, etc. de `Form`/`Table`/`Actions`). Verifica el nombre exacto
del helper contra la versión de Filament instalada — puede diferir entre
versiones menores.

Esto styling los componentes de Filament (botones de Action, inputs
enfocados, etc.). No afecta los badges de estado/origen — esos son
markup propio, no componentes de Filament (ver sección 6).

## 6. Componente de badge — perfil de estado + origen

Este es el elemento de firma visual del producto (ver mockup acordado):
un badge de estado con un punto de color indicando el origen del lead.
Recomendación: un Blade component reutilizable en vez de repetir el markup
en `ProfileIndex`, `ProfileShow`, y donde más se necesite.

`resources/views/components/status-badge.blade.php` — recibe un
`ProfileStatus $status` y opcionalmente un `LeadSource $origin` (nullable
— un perfil creado manualmente puede no tener fuente). Renderiza:
- Pill con `background` = tinte claro del `$status->color` (no el hex
  saturado directo — usar una versión aclarada, ej. mezclando con blanco
  al 85-90%, para que el texto adentro sea legible)
- Texto del pill en una versión oscurecida del mismo `$status->color`
  (mismo principio: no usar el hex saturado como color de texto sobre su
  propio tinte claro, se ve mal — oscurecerlo)
- Punto pequeño (7px) con el `$origin->color` sin modificar, con
  `title="{{ $origin->nombre }}"` para tooltip nativo del navegador
- Si `$origin` es null, omitir el punto (no mostrar un punto gris
  genérico — simplemente no hay punto)

Uso: `<x-status-badge :status="$profile->status" :origin="$profile->formSubmissions->last()?->form?->leadSource" />`

## 7. Dónde aplica esto en el plan de Fase 2

- `ProfileIndex` (tabla de perfiles) — usa `<x-status-badge>` en la
  columna de estado, encabezados de tabla en mayúsculas pequeñas con
  `tracking-wide` y `text-subtle`, números de documento/fechas en
  `font-mono text-subtle`
- `ProfileShow` — mismo badge en el header de la vista de detalle;
  `ProfileStatusHistoryTable` también usa `<x-status-badge>` por cada fila
  de historial (sin el punto de origen ahí, no aplica)
- Sidebar/nav del shell (sección 1 de `docs/04-frontend-plan.md`) — usa
  `bg-primary` de fondo, texto blanco/`primary` claro para items inactivos
- Botón "+ Nuevo perfil" y cualquier CTA principal de cada pantalla — usa
  `bg-accent`, con texto en una variante oscura del mismo dorado (no texto
  blanco ni negro plano sobre el acento)
