<div>
    <flux:heading size="xl">{{ __('Empresas') }}</flux:heading>
    <flux:text class="mt-1">{{ __('Administración de plataforma') }}</flux:text>
    <flux:text class="mb-6 text-subtle">{{ __('Las empresas que usan este sistema. Como superadmin, aquí creas empresas nuevas o desactivas las que ya no operan.') }}</flux:text>

    {{ $this->table }}

    <x-filament-actions::modals />
</div>
