<div>
    <flux:heading size="xl">{{ __('Productos') }}</flux:heading>
    <flux:text class="mt-1">{{ $company->nombre }}</flux:text>
    <flux:text class="mb-4 text-subtle">{{ __('Lo que tus clientes compran. Puedes configurar que comprar un producto cambie automáticamente el estado del perfil (ej. a "Asociado").') }}</flux:text>

    <x-catalog-tabs :company="$company" />

    {{ $this->table }}

    <x-filament-actions::modals />
</div>
