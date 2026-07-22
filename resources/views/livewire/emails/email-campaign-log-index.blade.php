<div>
    <flux:heading size="xl">{{ __('Historial de envíos') }}</flux:heading>
    <flux:text class="mt-1">{{ $company->nombre }}</flux:text>
    <flux:text class="mb-4 text-subtle">{{ __('Cada disparo de una campaña (programado o manual) queda registrado aquí, con cuántos perfiles recibieron el correo y cuántos fallaron.') }}</flux:text>

    <x-email-tabs :company="$company" />

    {{ $this->table }}

    <x-filament-actions::modals />
</div>
