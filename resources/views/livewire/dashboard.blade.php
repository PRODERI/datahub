<div>
    @if (! $company)
        <div class="rounded-xl border border-hairline bg-white p-10 text-center">
            <flux:heading size="lg">{{ __('Sin empresa asignada') }}</flux:heading>
            <flux:text class="mt-2 text-subtle">
                {{ __('Tu usuario no pertenece a ninguna empresa todavía, así que no hay estadísticas que mostrar aquí.') }}
            </flux:text>
        </div>
    @else
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <flux:heading size="xl">{{ __('Dashboard') }}</flux:heading>
                <flux:text class="mt-1">{{ $company->nombre }}</flux:text>
                <flux:text class="mt-1 block text-subtle">{{ __('Un vistazo rápido a tu empresa: perfiles nuevos, ingresos y leads, con gráficas por estado, producto, línea de negocio y fuente.') }}</flux:text>
            </div>

            <div class="flex items-end gap-3">
                <flux:select wire:model.live="anio" label="{{ __('Año') }}">
                    @foreach ($this->aniosDisponibles as $opcionAnio)
                        <flux:select.option value="{{ $opcionAnio }}">{{ $opcionAnio }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>
        </div>

        <div class="mt-6 grid gap-4 sm:grid-cols-3">
            <x-dashboard.kpi-tile :label="__('Perfiles nuevos')" :value="$this->stats->totalNewProfiles" />
            <x-dashboard.kpi-tile :label="__('Ingresos')" :value="'$'.number_format($this->stats->totalRevenue, 2)" />
            <x-dashboard.kpi-tile :label="__('Leads recibidos')" :value="$this->stats->totalLeads" />
        </div>

        <div class="mt-6 grid gap-4 lg:grid-cols-2">
            <div class="rounded-xl border border-hairline bg-white p-6" wire:key="chart-profiles-status-{{ $company->id }}">
                <flux:heading size="lg" class="mb-4">{{ __('Perfiles por estado') }}</flux:heading>
                <x-chart
                    type="doughnut"
                    :labels="collect($this->stats->profilesByStatus)->pluck('label')"
                    :datasets="[[
                        'data' => collect($this->stats->profilesByStatus)->pluck('value'),
                        'backgroundColor' => collect($this->stats->profilesByStatus)->pluck('color'),
                    ]]"
                />
            </div>

            <div class="rounded-xl border border-hairline bg-white p-6" wire:key="chart-profiles-series-{{ $anio }}">
                <flux:heading size="lg" class="mb-4">{{ __('Perfiles nuevos en el tiempo') }}</flux:heading>
                <x-chart
                    type="line"
                    :labels="$this->stats->newProfilesSeries['labels']"
                    :datasets="[[
                        'label' => __('Perfiles nuevos'),
                        'data' => $this->stats->newProfilesSeries['values'],
                        'borderColor' => '#1B3A5C',
                        'backgroundColor' => '#1B3A5C',
                        'tension' => 0.3,
                    ]]"
                />
            </div>

            <div class="rounded-xl border border-hairline bg-white p-6" wire:key="chart-revenue-product-{{ $anio }}">
                <flux:heading size="lg" class="mb-4">{{ __('Ingresos por producto (top 10)') }}</flux:heading>
                <x-chart
                    type="bar"
                    :labels="collect($this->stats->revenueByProduct)->pluck('label')"
                    :datasets="[[
                        'label' => __('Ingresos'),
                        'data' => collect($this->stats->revenueByProduct)->pluck('revenue'),
                        'backgroundColor' => '#C08A2E',
                    ]]"
                />
            </div>

            <div class="rounded-xl border border-hairline bg-white p-6" wire:key="chart-revenue-business-line-{{ $anio }}">
                <flux:heading size="lg" class="mb-4">{{ __('Ingresos por línea de negocio') }}</flux:heading>
                <x-chart
                    type="bar"
                    :labels="collect($this->stats->revenueByBusinessLine)->pluck('label')"
                    :datasets="[[
                        'label' => __('Ingresos'),
                        'data' => collect($this->stats->revenueByBusinessLine)->pluck('revenue'),
                        'backgroundColor' => '#1B3A5C',
                    ]]"
                />
            </div>

            <div class="rounded-xl border border-hairline bg-white p-6" wire:key="chart-leads-form-{{ $anio }}">
                <flux:heading size="lg" class="mb-4">{{ __('Leads por formulario') }}</flux:heading>
                <x-chart
                    type="bar"
                    :labels="collect($this->stats->leadsByForm)->pluck('label')"
                    :datasets="[[
                        'label' => __('Leads'),
                        'data' => collect($this->stats->leadsByForm)->pluck('value'),
                        'backgroundColor' => '#8B8578',
                    ]]"
                />
            </div>

            <div class="rounded-xl border border-hairline bg-white p-6" wire:key="chart-leads-source-{{ $anio }}">
                <flux:heading size="lg" class="mb-4">{{ __('Leads por fuente') }}</flux:heading>
                <x-chart
                    type="doughnut"
                    :labels="collect($this->stats->leadsBySource)->pluck('label')"
                    :datasets="[[
                        'data' => collect($this->stats->leadsBySource)->pluck('value'),
                        'backgroundColor' => collect($this->stats->leadsBySource)->pluck('color'),
                    ]]"
                />
            </div>

            <div class="rounded-xl border border-hairline bg-white p-6 lg:col-span-2" wire:key="chart-leads-series-{{ $anio }}">
                <flux:heading size="lg" class="mb-4">{{ __('Leads recibidos en el tiempo') }}</flux:heading>
                <x-chart
                    type="line"
                    :labels="$this->stats->leadsSeries['labels']"
                    :datasets="[[
                        'label' => __('Leads'),
                        'data' => $this->stats->leadsSeries['values'],
                        'borderColor' => '#C08A2E',
                        'backgroundColor' => '#C08A2E',
                        'tension' => 0.3,
                    ]]"
                />
            </div>
        </div>
    @endif
</div>
