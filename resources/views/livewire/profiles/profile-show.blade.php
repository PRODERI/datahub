<div>
    <flux:button size="sm" variant="ghost" icon="arrow-left" :href="route('companies.profiles.index', $company)" wire:navigate class="mb-4">
        {{ __('Volver a Perfiles') }}
    </flux:button>

    <div class="flex items-center gap-3">
        <flux:heading size="xl">{{ $profile->nombre_completo ?: __('Perfil sin nombre') }}</flux:heading>
        <x-status-badge :status="$profile->status" :origin="$profile->formSubmissions()->latest()->with('form.leadSource')->first()?->form?->leadSource" />
    </div>
    <flux:text class="mb-6 mt-1 font-mono text-subtle">{{ $profile->email }} · {{ $profile->numero_documento }}</flux:text>

    <div class="mb-6 flex gap-2">
        <flux:button size="sm" :variant="$activeTab === 'comentarios' ? 'primary' : 'ghost'" wire:click="setActiveTab('comentarios')">
            {{ __('Comentarios') }}
        </flux:button>
        <flux:button size="sm" :variant="$activeTab === 'historial' ? 'primary' : 'ghost'" wire:click="setActiveTab('historial')">
            {{ __('Historial de estados') }}
        </flux:button>
        <flux:button size="sm" :variant="$activeTab === 'compras' ? 'primary' : 'ghost'" wire:click="setActiveTab('compras')">
            {{ __('Compras') }}
        </flux:button>
        <flux:button size="sm" :variant="$activeTab === 'submissions' ? 'primary' : 'ghost'" wire:click="setActiveTab('submissions')">
            {{ __('Formularios') }}
        </flux:button>
    </div>

    @if ($activeTab === 'comentarios')
        <livewire:profiles.profile-comments-table :profile="$profile" :key="'comments-'.$profile->id" />
    @elseif ($activeTab === 'historial')
        <livewire:profiles.profile-status-history-table :profile="$profile" :key="'history-'.$profile->id" />
    @elseif ($activeTab === 'compras')
        <livewire:profiles.profile-products-table :profile="$profile" :key="'products-'.$profile->id" />
    @elseif ($activeTab === 'submissions')
        <livewire:profiles.form-submissions-table :profile="$profile" :key="'submissions-'.$profile->id" />
    @endif
</div>
