---
name: laravel-tailwind-blade-ui
description: Diseñar e implementar interfaces Laravel Blade profesionales con Tailwind CSS, componentes reutilizables, UX/UI accesible, responsive y animaciones con tailwind-animations. Usar al crear o mejorar vistas Blade, layouts, dashboards, formularios, navegación, modales, estados de carga, sistemas de diseño, iconos Reicon o microinteracciones en aplicaciones Laravel.
---

# Laravel Blade, Tailwind y UI/UX Senior

Crear interfaces sobrias, claras y mantenibles. Priorizar jerarquía visual, accesibilidad, rendimiento y consistencia sobre adornos.

## Flujo de trabajo

1. Inspeccionar el stack existente: versión de Tailwind, `resources/css`, Vite, componentes Blade y convenciones visuales. No introducir una segunda librería de componentes ni cambiar tokens existentes sin necesidad.
2. Identificar el flujo del usuario, su acción primaria, estados vacíos/carga/error/éxito y la variante móvil antes de escribir markup.
3. Componer la pantalla con layout, secciones y componentes Blade pequeños. Extraer componentes cuando el patrón se repita o tenga variantes significativas; no abstraer un fragmento de un solo uso.
4. Implementar el estado base responsive y accesible. Añadir movimiento sólo si comunica causalidad, jerarquía o feedback.
5. Verificar foco de teclado, contraste, semántica, desbordamientos, `@error`, estados deshabilitados y `prefers-reduced-motion`.

## Arquitectura Blade

Usar layouts y componentes con atributos fusionables. Mantener la lógica de presentación mínima; preparar datos en controlador, ViewModel o componente de clase cuando haya cálculos o consultas.

```blade
{{-- resources/views/components/ui/button.blade.php --}}
@props(['variant' => 'primary', 'size' => 'md', 'type' => 'button'])

@php
    $variants = [
        'primary' => 'bg-indigo-600 text-white shadow-sm hover:bg-indigo-500 focus-visible:outline-indigo-600',
        'secondary' => 'bg-white text-slate-900 ring-1 ring-slate-300 hover:bg-slate-50 focus-visible:outline-slate-500',
        'danger' => 'bg-rose-600 text-white hover:bg-rose-500 focus-visible:outline-rose-600',
    ];
    $sizes = ['sm' => 'min-h-9 px-3 text-sm', 'md' => 'min-h-11 px-4 text-sm', 'lg' => 'min-h-12 px-5 text-base'];
@endphp

<button type="{{ $type }}" {{ $attributes->class([
    'inline-flex items-center justify-center gap-2 rounded-lg font-semibold transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 disabled:pointer-events-none disabled:opacity-50',
    $variants[$variant] ?? $variants['primary'],
    $sizes[$size] ?? $sizes['md'],
]) }}>
    {{ $slot }}
</button>
```

- Preferir `<x-layouts.app>`, `<x-ui.button>` y slots nombrados frente a copiar bloques extensos.
- Usar `@class`, `@style` y `@checked` para estados; evitar concatenar clases con PHP disperso.
- Escapar toda salida con `{{ }}`. No renderizar SVG o HTML recibido de usuarios mediante `{!! !!}`.
- Nombrar componentes por intención (`alert`, `empty-state`, `page-header`) y no por una pantalla concreta.

## Sistema visual y composición

- Establecer una escala coherente: contenedores `max-w-*`, espacios en múltiplos de 4, tipografía con jerarquía clara y superficies con borde/sombra sutil, no ambas de forma excesiva.
- Diseñar primero para pantallas pequeñas; añadir `sm:`, `md:` y `lg:` donde cambie realmente la composición. Evitar depender de `hover` para funciones esenciales.
- Dar a cada pantalla un título visible, una acción primaria y agrupaciones semánticas mediante `header`, `nav`, `main`, `section`, `form`, `fieldset` y `footer`.
- Mantener objetivos táctiles de al menos 44 px y usar etiquetas visibles para campos. No usar sólo placeholder como etiqueta.
- Representar siempre estados: `skeleton` o indicador de carga, empty state accionable, errores próximos al control y confirmación tras guardar.
- Usar color como refuerzo, nunca como única señal. Garantizar foco visible y contraste suficiente.

## Formularios y feedback

Vincular cada error a su campo y preservar el valor con `old()`. Para mutaciones, deshabilitar el envío durante el proceso cuando el stack lo permita y mostrar resultado perceptible.

```blade
<div>
    <label for="email" class="mb-1.5 block text-sm font-medium text-slate-700">Correo electrónico</label>
    <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}"
        aria-describedby="email-error"
        @class([
            'block min-h-11 w-full rounded-lg border bg-white px-3 text-slate-900 shadow-sm outline-none transition focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100',
            'border-rose-500' => $errors->has('email'),
            'border-slate-300' => ! $errors->has('email'),
        ])>
    @error('email')
        <p id="email-error" class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>
    @enderror
</div>
```

## Iconos Reicon

Usar los iconos SVG de [Reicon](https://reicon.dev/) como parte del lenguaje visual: elegir un único estilo/peso por contexto, usar el mismo tamaño óptico y heredar `currentColor`. Reicon ofrece iconos SVG open source; comprobar la documentación y licencia vigente antes de instalar o actualizar una integración.

- Preferir un componente local, por ejemplo `<x-ui.icon name="search" class="size-5" />`, que centralice nombres, tamaños y atributos.
- Marcar iconos decorativos con `aria-hidden="true"`. En botones sin texto, añadir `aria-label` al botón; no confiar en el SVG para explicar la acción.
- No insertar markup SVG dinámico no confiable. Mantener los SVG auditados en `resources/svg` o usar una integración ya presente en el proyecto.
- No mezclar familias de iconos en la misma interfaz ni usar iconos ambiguos para acciones destructivas.

## Animaciones con tailwind-animations

Antes de usarlo, confirmar la versión de Tailwind. Para Tailwind v4, importar el paquete junto a Tailwind; para v3, registrar su plugin según la configuración existente.

```css
/* resources/css/app.css — Tailwind v4 */
@import 'tailwindcss';
@import 'tailwind-animations';
```

Aplicar animaciones breves y funcionales: entradas de 150–300 ms, feedback de controles y transiciones de paneles. Evitar animar grandes zonas, bucles decorativos o movimiento en listas densas. Respetar siempre la preferencia del usuario:

```blade
<section class="motion-reduce:animate-none animate-fade-in-up animate-duration-300">
    {{ $slot }}
</section>
```

- Usar `animate-fade-in`, `animate-fade-in-up` o `animate-slide-in-*` para revelar contenido; reservar `shake` para errores y no para atención permanente.
- Usar `timeline-view` y `animate-range-*` sólo para contenido secundario y comprobar el soporte del navegador; el contenido debe permanecer visible y útil sin la animación.
- Preferir el elemento nativo `<dialog>` cuando aplique. `animate-dialog` puede manejar entrada, salida y backdrop sin wrappers adicionales; asegurar foco, Escape y botón de cierre.
- Mantener las transiciones CSS para hover/focus sencillas (`transition-colors`, `transition-transform`) y no añadir JavaScript si CSS/HTML resuelven la interacción.

## Lista de entrega

- Confirmar que no hay scroll horizontal en móvil ni contenido crítico oculto por breakpoints.
- Recorrer el flujo sólo con teclado: orden de foco, foco visible, Escape en diálogos y controles activables con Enter/Espacio.
- Comprobar que iconos, errores, loading y acciones destructivas tienen texto o alternativa accesible.
- Revisar `motion-reduce`, duración y propósito de cada animación.
- Ejecutar la comprobación de frontend disponible (`npm run build`, `npm run lint` o pruebas del proyecto) después de cambios relevantes.
