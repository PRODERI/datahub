<div>
    <flux:heading size="xl">{{ __('Líneas de negocio') }}</flux:heading>
    <flux:text class="mt-1">{{ $company->nombre }}</flux:text>
    <flux:text class="mb-4 text-subtle">{{ __('Las categorías de negocio a las que pertenecen tus Productos — no siempre coinciden con la fuente por la que llegó el lead.') }}</flux:text>

    <x-catalog-tabs :company="$company" />

    {{ $this->table }}

    <x-filament-actions::modals />
</div>
