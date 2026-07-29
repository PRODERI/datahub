<?php

namespace App\Livewire;

use App\Models\Company;
use App\Models\Profile;
use App\Services\DashboardStats;
use App\Services\DashboardStatsService;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Dashboard')]
class Dashboard extends Component
{
    public ?Company $company = null;

    public int $anio;

    public function mount(): void
    {
        $this->company = auth()->user()->currentCompany();

        if ($this->company) {
            $this->authorize('access', $this->company);
        }

        $this->anio = (int) now()->year;
    }

    #[Computed]
    public function stats(): ?DashboardStats
    {
        if (! $this->company) {
            return null;
        }

        return app(DashboardStatsService::class)->forCompany($this->company->id, "{$this->anio}-01-01", "{$this->anio}-12-31");
    }

    /**
     * Años disponibles para el selector: desde el año del perfil más
     * antiguo de la empresa hasta el actual (mínimo el año actual, para que
     * el selector nunca quede vacío en una empresa sin perfiles todavía).
     *
     * @return array<int, int>
     */
    #[Computed]
    public function aniosDisponibles(): array
    {
        $actual = (int) now()->year;

        if (! $this->company) {
            return [$actual];
        }

        $masAntiguo = Profile::query()
            ->forCompany($this->company->id)
            ->min('created_at');

        $desde = $masAntiguo ? (int) Carbon::parse($masAntiguo)->year : $actual;

        return range($actual, $desde);
    }

    public function render(): View
    {
        return view('livewire.dashboard');
    }
}
