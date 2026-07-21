<div>
    <flux:heading size="xl">{{ __('Exportaciones') }}</flux:heading>
    <flux:text class="mt-1">{{ $company->nombre }}</flux:text>
    <flux:text class="mb-6 text-subtle">{{ __('Descarga el listado de Perfiles con los filtros que apliques — se genera en segundo plano, te avisamos cuando esté lista.') }}</flux:text>

    {{ $this->table }}

    <x-filament-actions::modals />
</div>
