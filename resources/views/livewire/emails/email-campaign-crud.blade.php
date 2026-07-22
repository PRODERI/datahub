<div>
    <flux:heading size="xl">{{ __('Campañas de email') }}</flux:heading>
    <flux:text class="mt-1">{{ $company->nombre }}</flux:text>
    <flux:text class="mb-4 text-subtle">{{ __('Programa envíos automáticos (diario, semanal o mensual) de una plantilla a los perfiles de un estado específico, o dispáralos manualmente con "Enviar ahora".') }}</flux:text>

    <x-email-tabs :company="$company" />

    {{ $this->table }}

    <x-filament-actions::modals />
</div>
