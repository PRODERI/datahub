<div>
    <flux:heading size="xl">{{ __('Fuentes de leads') }}</flux:heading>
    <flux:text class="mt-1">{{ $company->nombre }}</flux:text>
    <flux:text class="mb-4 text-subtle">{{ __('De dónde llegan tus leads (webinar, curso, redes, etc.) — se usa para clasificar y filtrar tus Perfiles.') }}</flux:text>

    <x-catalog-tabs :company="$company" />

    {{ $this->table }}

    <x-filament-actions::modals />
</div>
