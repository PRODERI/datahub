<div>
    <flux:heading size="xl">{{ __('Formularios') }}</flux:heading>
    <flux:text class="mt-1">{{ $company->nombre }}</flux:text>
    <flux:text class="mb-4 text-subtle">{{ __('Registra tus formularios externos (WordPress u otros) y genera la API key que usan para enviarte leads.') }}</flux:text>

    <x-catalog-tabs :company="$company" />

    {{ $this->table }}

    <x-filament-actions::modals />
</div>
