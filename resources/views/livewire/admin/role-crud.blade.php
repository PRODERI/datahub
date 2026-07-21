<div>
    <flux:heading size="xl">{{ __('Roles') }}</flux:heading>
    <flux:text class="mt-1">{{ $company->nombre }}</flux:text>
    <flux:text class="mb-6 text-subtle">{{ __('Los roles base (admin, comercial) y los personalizados de tu empresa, con los permisos que tiene cada uno — crea roles nuevos según lo que necesites.') }}</flux:text>

    {{ $this->table }}

    <x-filament-actions::modals />
</div>
