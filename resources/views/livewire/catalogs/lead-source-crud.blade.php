<div>
    <flux:heading size="xl">{{ __('Fuentes de leads') }}</flux:heading>
    <flux:text class="mb-6 mt-1">{{ $company->nombre }}</flux:text>

    <x-catalog-tabs :company="$company" />

    {{ $this->table }}

    <x-filament-actions::modals />
</div>
