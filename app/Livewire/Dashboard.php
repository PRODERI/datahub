<?php

namespace App\Livewire;

use App\Models\Company;
use App\Services\DashboardStats;
use App\Services\DashboardStatsService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Dashboard')]
class Dashboard extends Component
{
    public ?Company $company = null;

    public string $desde;

    public string $hasta;

    public function mount(): void
    {
        $this->company = auth()->user()->currentCompany();

        if ($this->company) {
            $this->authorize('access', $this->company);
        }

        $this->hasta = now()->toDateString();
        $this->desde = now()->subDays(29)->toDateString();
    }

    #[Computed]
    public function stats(): ?DashboardStats
    {
        if (! $this->company) {
            return null;
        }

        [$desde, $hasta] = $this->normalizedRange();

        return app(DashboardStatsService::class)->forCompany($this->company->id, $desde, $hasta);
    }

    /**
     * Si el usuario invierte el rango en los inputs (desde > hasta), se
     * intercambian en vez de mandarle al Service un rango inválido.
     *
     * @return array{0: string, 1: string}
     */
    protected function normalizedRange(): array
    {
        return $this->desde <= $this->hasta
            ? [$this->desde, $this->hasta]
            : [$this->hasta, $this->desde];
    }

    public function render(): View
    {
        return view('livewire.dashboard');
    }
}
