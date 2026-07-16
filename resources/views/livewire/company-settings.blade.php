<div>
    <flux:heading size="xl">{{ __('Configuración') }}</flux:heading>
    <flux:text class="mb-6 mt-1">{{ $company->nombre }}</flux:text>

    <div class="max-w-xl rounded-xl border border-hairline bg-white p-6">
        <form wire:submit="save" class="space-y-6">
            {{ $this->form }}

            <flux:button type="submit" variant="primary">
                {{ __('Guardar') }}
            </flux:button>
        </form>
    </div>
</div>
