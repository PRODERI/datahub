@props(['company'])

{{--
    Navegación entre las 4 pantallas de Catálogos — sin esto, cada una es
    una ruta separada sin forma de saltar de una a otra (ej: llegar a
    "Productos" desde "Fuentes de leads").
--}}
<div class="mb-6 flex gap-2">
    <flux:button size="sm" :variant="request()->routeIs('companies.catalogs.lead-sources') ? 'primary' : 'ghost'" :href="route('companies.catalogs.lead-sources', $company)" wire:navigate>
        {{ __('Fuentes de leads') }}
    </flux:button>
    <flux:button size="sm" :variant="request()->routeIs('companies.catalogs.business-lines') ? 'primary' : 'ghost'" :href="route('companies.catalogs.business-lines', $company)" wire:navigate>
        {{ __('Líneas de negocio') }}
    </flux:button>
    <flux:button size="sm" :variant="request()->routeIs('companies.catalogs.products') ? 'primary' : 'ghost'" :href="route('companies.catalogs.products', $company)" wire:navigate>
        {{ __('Productos') }}
    </flux:button>
    <flux:button size="sm" :variant="request()->routeIs('companies.catalogs.profile-statuses') ? 'primary' : 'ghost'" :href="route('companies.catalogs.profile-statuses', $company)" wire:navigate>
        {{ __('Estados de perfil') }}
    </flux:button>
    <flux:button size="sm" :variant="request()->routeIs('companies.catalogs.forms') ? 'primary' : 'ghost'" :href="route('companies.catalogs.forms', $company)" wire:navigate>
        {{ __('Formularios') }}
    </flux:button>
    <flux:button size="sm" :variant="request()->routeIs('companies.catalogs.imports') ? 'primary' : 'ghost'" :href="route('companies.catalogs.imports', $company)" wire:navigate>
        {{ __('Importar') }}
    </flux:button>
</div>
