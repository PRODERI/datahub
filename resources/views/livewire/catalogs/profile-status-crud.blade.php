<div>
    <flux:heading size="xl">{{ __('Estados de perfil') }}</flux:heading>
    <flux:text class="mt-1">{{ $company->nombre }}</flux:text>
    <flux:text class="mb-4 text-subtle">{{ __('Las etapas por las que pasa un perfil (ej. No Afiliado → Afiliado → Asociado) — defínelas, ordénalas y asígnales un color.') }}</flux:text>

    <x-catalog-tabs :company="$company" />

    {{ $this->table }}

    <x-filament-actions::modals />
</div>
