<div>
    <flux:heading size="xl">{{ __('Empresas') }}</flux:heading>
    <flux:text class="mb-6 mt-1">{{ __('Administración de plataforma') }}</flux:text>

    {{ $this->table }}

    <x-filament-actions::modals />
</div>
