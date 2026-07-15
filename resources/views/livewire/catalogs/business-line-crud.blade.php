<div>
    <flux:heading size="xl">{{ __('Líneas de negocio') }}</flux:heading>
    <flux:text class="mb-6 mt-1">{{ $company->nombre }}</flux:text>

    {{ $this->table }}

    <x-filament-actions::modals />
</div>
