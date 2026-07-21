<div>
    <flux:heading size="xl">{{ __('Usuarios') }}</flux:heading>
    <flux:text class="mt-1">{{ $company->nombre }}</flux:text>
    <flux:text class="mb-6 text-subtle">{{ __('Quién tiene acceso a esta empresa y con qué rol — agrega comerciales nuevos o cambia el rol de alguien aquí.') }}</flux:text>

    {{ $this->table }}

    <x-filament-actions::modals />
</div>
