<div>
    <flux:heading size="xl">{{ __('Perfiles') }}</flux:heading>
    <flux:text class="mt-1">{{ $company->nombre }}</flux:text>
    <flux:text class="mb-6 text-subtle">{{ __('Todos los contactos y clientes de tu empresa — ya sea que llegaron por un formulario, se crearon manualmente, o se importaron desde un CSV.') }}</flux:text>

    {{ $this->table }}

    <x-filament-actions::modals />
</div>
