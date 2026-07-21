<div>
    <flux:heading size="xl">{{ __('Configuración') }}</flux:heading>
    <flux:text class="mt-1">{{ $company->nombre }}</flux:text>
    <flux:text class="mb-6 text-subtle">{{ __('Notificaciones por correo de tu empresa, y la credencial que usa tu plataforma de pagos para avisarte de compras confirmadas.') }}</flux:text>

    <div class="max-w-xl rounded-xl border border-hairline bg-white p-6">
        <form wire:submit="save" class="space-y-6">
            {{ $this->form }}

            <flux:button type="submit" variant="primary">
                {{ __('Guardar') }}
            </flux:button>
        </form>
    </div>

    <div class="mt-6 max-w-xl rounded-xl border border-hairline bg-white p-6">
        <flux:heading size="lg">{{ __('Webhook de compras') }}</flux:heading>
        <flux:text class="mb-4 mt-1">{{ __('Comparte esta URL con la plataforma de pagos de la empresa — no cambia al regenerar el secreto.') }}</flux:text>

        <flux:input readonly copyable :value="$this->purchasesWebhookUrl()" class="mb-6 font-mono" />

        <flux:text class="mb-4">{{ __('Secreto para firmar (HMAC-SHA256) los eventos que envía tu plataforma de pagos.') }}</flux:text>

        {{ $this->generatePurchasesWebhookSecretAction }}
    </div>

    <x-filament-actions::modals />
</div>
