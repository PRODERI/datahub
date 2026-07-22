<div>
    <flux:heading size="xl">{{ __('Plantillas de email') }}</flux:heading>
    <flux:text class="mt-1">{{ $company->nombre }}</flux:text>
    <flux:text class="mb-4 text-subtle">{{ __('Diseña el contenido de los correos que usarán tus campañas programadas — puedes reutilizar la misma plantilla en varias campañas.') }}</flux:text>

    <x-email-tabs :company="$company" />

    {{ $this->table }}

    <x-filament-actions::modals />
</div>
