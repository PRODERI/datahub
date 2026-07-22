<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-white dark:bg-zinc-800">
        <flux:sidebar sticky collapsible="mobile" class="border-e border-white/10 bg-brand-primary text-white">
            <flux:sidebar.header>
                <x-app-logo :sidebar="true" href="{{ route('dashboard') }}" wire:navigate />
                <flux:sidebar.collapse class="lg:hidden" />
            </flux:sidebar.header>

            <flux:sidebar.nav>
                <flux:sidebar.group :heading="__('Platform')" class="grid">
                    <flux:sidebar.item icon="home" :href="route('dashboard')" :current="request()->routeIs('dashboard')" wire:navigate>
                        {{ __('Dashboard') }}
                    </flux:sidebar.item>
                </flux:sidebar.group>

                @auth
                    @php($currentCompany = auth()->user()->currentCompany())

                    @if ($currentCompany)
                        <flux:sidebar.group :heading="__('CRM')" class="grid">
                            {{-- <livewire:company-switcher /> --}}

                            <flux:sidebar.item icon="users" :href="route('companies.profiles.index', $currentCompany)" :current="request()->routeIs('companies.profiles.*')" wire:navigate>
                                {{ __('Perfiles') }}
                            </flux:sidebar.item>

                            <flux:sidebar.item icon="exclamation-triangle" :href="route('companies.merge-candidates.index', $currentCompany)" :current="request()->routeIs('companies.merge-candidates.*')" wire:navigate>
                                {{ __('Conflictos') }}
                            </flux:sidebar.item>

                            <flux:sidebar.item icon="arrow-down-tray" :href="route('companies.profile-exports.index', $currentCompany)" :current="request()->routeIs('companies.profile-exports.*')" wire:navigate>
                                {{ __('Exportaciones') }}
                            </flux:sidebar.item>
                        </flux:sidebar.group>
                    @endif
                @endauth
            </flux:sidebar.nav>

            <flux:spacer />

            @auth
                @php($canManageCatalogs = $currentCompany && auth()->user()->hasPermissionInCompany($currentCompany, \App\Enums\CompanyPermission::ManageCatalogs))
                @php($canManageSettings = $currentCompany && auth()->user()->hasPermissionInCompany($currentCompany, \App\Enums\CompanyPermission::ManageSettings))
                @php($canManageUsers = $currentCompany && auth()->user()->hasPermissionInCompany($currentCompany, \App\Enums\CompanyPermission::ManageUsers))
                @php($canManageRoles = $currentCompany && auth()->user()->hasPermissionInCompany($currentCompany, \App\Enums\CompanyPermission::ManageRoles))
                @php($canManageEmailCampaigns = $currentCompany && auth()->user()->hasPermissionInCompany($currentCompany, \App\Enums\CompanyPermission::ManageEmailCampaigns))

                @if ($canManageCatalogs || $canManageSettings || $canManageUsers || $canManageRoles || $canManageEmailCampaigns || auth()->user()->isSuperAdmin())
                    <flux:sidebar.nav>
                        <flux:sidebar.group :heading="__('Administración')" class="grid">
                            @if ($canManageCatalogs)
                                <flux:sidebar.item icon="cog-6-tooth" :href="route('companies.catalogs.lead-sources', $currentCompany)" :current="request()->routeIs('companies.catalogs.*')" wire:navigate>
                                    {{ __('Configuración') }}
                                </flux:sidebar.item>
                            @endif

                            @if ($canManageEmailCampaigns)
                                <flux:sidebar.item icon="envelope" :href="route('companies.email.templates', $currentCompany)" :current="request()->routeIs('companies.email.*')" wire:navigate>
                                    {{ __('Emails') }}
                                </flux:sidebar.item>
                            @endif

                            @if ($canManageSettings)
                                <flux:sidebar.item icon="rectangle-stack" :href="route('companies.settings', $currentCompany)" :current="request()->routeIs('companies.settings')" wire:navigate>
                                    {{ __('Notificaciones') }}
                                </flux:sidebar.item>
                            @endif

                            @if ($canManageUsers)
                                <flux:sidebar.item icon="user-group" :href="route('companies.users.index', $currentCompany)" :current="request()->routeIs('companies.users.*')" wire:navigate>
                                    {{ __('Usuarios') }}
                                </flux:sidebar.item>
                            @endif

                            @if ($canManageRoles)
                                <flux:sidebar.item icon="shield-check" :href="route('companies.roles.index', $currentCompany)" :current="request()->routeIs('companies.roles.*')" wire:navigate>
                                    {{ __('Roles') }}
                                </flux:sidebar.item>
                            @endif

                            @if (auth()->user()->isSuperAdmin())
                                <flux:sidebar.item icon="building-office-2" :href="route('admin.companies.index')" :current="request()->routeIs('admin.companies.*')" wire:navigate>
                                    {{ __('Empresas') }}
                                </flux:sidebar.item>
                            @endif
                        </flux:sidebar.group>
                    </flux:sidebar.nav>
                @endif
            @endauth

            <x-desktop-user-menu class="hidden lg:block" :name="auth()->user()->name" />
        </flux:sidebar>

        <!-- Mobile User Menu -->
        <flux:header class="lg:hidden">
            <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />

            <flux:spacer />

            <flux:dropdown position="top" align="end">
                <flux:profile
                    :initials="auth()->user()->initials()"
                    icon-trailing="chevron-down"
                />

                <flux:menu>
                    <flux:menu.radio.group>
                        <div class="p-0 text-sm font-normal">
                            <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                                <flux:avatar
                                    :name="auth()->user()->name"
                                    :initials="auth()->user()->initials()"
                                />

                                <div class="grid flex-1 text-start text-sm leading-tight">
                                    <flux:heading class="truncate">{{ auth()->user()->name }}</flux:heading>
                                    <flux:text class="truncate">{{ auth()->user()->email }}</flux:text>
                                </div>
                            </div>
                        </div>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <flux:menu.radio.group>
                        <flux:menu.item :href="route('profile.edit')" icon="cog" wire:navigate>
                            {{ __('Mi cuenta') }}
                        </flux:menu.item>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf
                        <flux:menu.item
                            as="button"
                            type="submit"
                            icon="arrow-right-start-on-rectangle"
                            class="w-full cursor-pointer"
                            data-test="logout-button"
                        >
                            {{ __('Log out') }}
                        </flux:menu.item>
                    </form>
                </flux:menu>
            </flux:dropdown>
        </flux:header>

        {{ $slot }}

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        {{-- Sin esto, Notification::make()->send() de Filament (usado en
             toda la app: perfiles, catálogos, configuración, etc.) se
             despacha pero nunca se renderiza — el componente vive una sola
             vez aquí, no por pantalla. Registrado como Livewire::component
             ('notifications', ...) en NotificationsServiceProvider. --}}
        @livewire('notifications')

        @fluxScripts
        @filamentScripts
    </body>
</html>
