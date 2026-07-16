<div>
    <flux:button size="sm" variant="ghost" icon="arrow-left" :href="route('companies.catalogs.forms', $company)" wire:navigate class="mb-4">
        {{ __('Volver a Formularios') }}
    </flux:button>

    <flux:heading size="xl">{{ __('API keys') }}</flux:heading>
    <flux:text class="mb-6 mt-1">{{ $company->nombre }} — {{ $form->nombre }}</flux:text>

    <flux:callout icon="link" class="mb-6" variant="secondary">
        <flux:callout.heading>{{ __('URL de destino para el webhook de este formulario') }}</flux:callout.heading>
        <flux:callout.text>
            {{ __('Configura en tu formulario externo (ej. webhook de salida de Gravity Forms en WordPress) una petición') }}
            <strong>POST</strong> {{ __('a esta URL, con el header') }}
            <code>Authorization: Bearer &lt;tu api key&gt;</code>.
            {{ __('La misma URL sirve para todos los formularios — lo que cambia es la key.') }}
        </flux:callout.text>
        <flux:input readonly copyable :value="$this->webhookUrl()" class="mt-2 font-mono" />
    </flux:callout>

    @if ($generatedPlainKey)
        <flux:callout icon="key" class="mb-6" variant="success">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <flux:callout.heading>{{ __('Copia tu nueva API key ahora') }}</flux:callout.heading>
                    <flux:callout.text>
                        {{ __('Esta es la única vez que se muestra la clave de') }} <strong>{{ $generatedKeyName }}</strong>.
                        {{ __('Guárdala en un gestor de contraseñas antes de cerrar esta página.') }}
                    </flux:callout.text>
                </div>

                <flux:button size="sm" variant="ghost" wire:click="dismissGeneratedKey">
                    {{ __('Ocultar') }}
                </flux:button>
            </div>

            <flux:input readonly copyable :value="$generatedPlainKey" class="mt-3 font-mono" />
        </flux:callout>
    @endif

    <flux:text class="mb-3 text-sm">
        {{ __('Por seguridad, las claves existentes no se pueden volver a consultar. Si perdiste una, usa “Regenerar” para reemplazarla.') }}
    </flux:text>

    {{ $this->table }}

    <x-filament-actions::modals />
</div>
