<div>
    @if ($companies->isNotEmpty())
        <flux:dropdown position="bottom" align="start">
            <flux:button variant="ghost" size="sm" icon-trailing="chevron-down" class="w-full justify-start">
                {{ $current?->nombre ?? __('Elegir empresa') }}
            </flux:button>

            <flux:menu>
                @foreach ($companies as $company)
                    <flux:menu.item wire:click="switchTo('{{ $company->id }}')">
                        {{ $company->nombre }}
                    </flux:menu.item>
                @endforeach
            </flux:menu>
        </flux:dropdown>
    @endif
</div>
