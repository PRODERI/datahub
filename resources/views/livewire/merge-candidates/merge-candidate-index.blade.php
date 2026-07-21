<div>
    <flux:heading size="xl">{{ __('Perfiles duplicados') }}</flux:heading>
    <flux:text class="mt-1">{{ $company->nombre }}</flux:text>
    <flux:text class="mb-6 text-subtle">{{ __('Casos donde el documento y el email de un registro nuevo apuntan a dos perfiles distintos — decide aquí si son la misma persona (fusionar) o no (descartar).') }}</flux:text>

    {{ $this->table }}

    <x-filament-actions::modals />
</div>
