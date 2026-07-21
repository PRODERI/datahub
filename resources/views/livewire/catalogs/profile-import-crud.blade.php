<div>
    <flux:heading size="xl">{{ __('Importar') }}</flux:heading>
    <flux:text class="mt-1">{{ $company->nombre }}</flux:text>
    <flux:text class="mb-4 text-subtle">{{ __('Trae de una vez contactos que ya tenías en Excel/CSV — se procesan en segundo plano y quedan deduplicados igual que cualquier otro perfil.') }}</flux:text>

    <x-catalog-tabs :company="$company" />

    <flux:callout icon="arrow-down-tray" class="mb-6" variant="secondary">
        <flux:callout.heading>{{ __('¿Primera vez importando?') }}</flux:callout.heading>
        <flux:callout.text>
            {{ __('Descarga la plantilla, complétala con tus contactos y súbela con el botón "Subir CSV" de abajo. Columnas: nombre_completo, tipo_documento, numero_documento, email, telefono, ciudad, pais, estado.') }}
        </flux:callout.text>
        <flux:button size="sm" variant="ghost" icon="arrow-down-tray" href="/plantillas/perfiles-import.csv" class="mt-2" download="perfiles-import.csv">
            {{ __('Descargar plantilla CSV') }}
        </flux:button>
    </flux:callout>

    {{ $this->table }}

    <x-filament-actions::modals />
</div>
