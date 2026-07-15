@props(['status', 'origin' => null])

{{--
    Elemento de firma visual del producto (docs/05-design-system.md, sección 6):
    pill de estado + punto de origen. Los colores vienen de la BD por empresa
    (profile_statuses.color / lead_sources.color), así que se aplican inline
    con color-mix() en vez de clases Tailwind fijas — no se pueden generar
    utilidades Tailwind para un hex que solo se conoce en runtime.
--}}
<span
    {{ $attributes->class(['inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium']) }}
    style="background-color: color-mix(in srgb, {{ $status->color }} 12%, white); color: color-mix(in srgb, {{ $status->color }} 65%, black);"
>
    @if ($origin)
        <span
            class="inline-block size-[7px] shrink-0 rounded-full"
            style="background-color: {{ $origin->color }};"
            title="{{ $origin->nombre }}"
        ></span>
    @endif

    {{ $status->nombre }}
</span>
