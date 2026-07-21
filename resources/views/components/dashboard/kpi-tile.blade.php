@props(['label', 'value'])

<div class="rounded-xl border border-hairline bg-white p-6">
    <p class="text-xs font-medium uppercase tracking-wide text-subtle">{{ $label }}</p>
    <p class="mt-2 font-mono text-3xl text-ink">{{ $value }}</p>
</div>
