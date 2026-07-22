@props(['company'])

{{--
    Navegación entre las 3 pantallas de Emails — mismo patrón que
    catalog-tabs.blade.php.
--}}
<div class="mb-6 flex gap-2">
    <flux:button size="sm" :variant="request()->routeIs('companies.email.templates') ? 'primary' : 'ghost'" :href="route('companies.email.templates', $company)" wire:navigate>
        {{ __('Plantillas') }}
    </flux:button>
    <flux:button size="sm" :variant="request()->routeIs('companies.email.campaigns') ? 'primary' : 'ghost'" :href="route('companies.email.campaigns', $company)" wire:navigate>
        {{ __('Campañas') }}
    </flux:button>
    <flux:button size="sm" :variant="request()->routeIs('companies.email.logs') ? 'primary' : 'ghost'" :href="route('companies.email.logs', $company)" wire:navigate>
        {{ __('Historial') }}
    </flux:button>
</div>
