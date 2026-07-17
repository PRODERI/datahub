<?php

namespace App\Services;

use App\Models\Form;
use App\Models\Profile;
use App\Models\ProfileStatus;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DashboardStatsService
{
    /**
     * Punto de entrada único: una llamada, un objeto con todo lo que
     * necesita la vista del dashboard. $desde/$hasta ya vienen resueltos
     * (formato Y-m-d) — quien llama decide el rango por defecto.
     */
    public function forCompany(string $companyId, string $desde, string $hasta): DashboardStats
    {
        $newProfilesSeries = $this->newProfilesTimeSeries($companyId, $desde, $hasta);
        $revenueByProduct = $this->revenueByProduct($companyId, $desde, $hasta);
        $leadsSeries = $this->leadsTimeSeries($companyId, $desde, $hasta);

        return new DashboardStats(
            profilesByStatus: $this->profilesByStatus($companyId, $desde, $hasta),
            newProfilesSeries: $newProfilesSeries,
            revenueByProduct: $revenueByProduct,
            revenueByBusinessLine: $this->revenueByBusinessLine($companyId, $desde, $hasta),
            leadsByForm: $this->leadsByForm($companyId, $desde, $hasta),
            leadsBySource: $this->leadsBySource($companyId, $desde, $hasta),
            leadsSeries: $leadsSeries,
            totalNewProfiles: array_sum($newProfilesSeries['values']),
            totalRevenue: array_sum(array_column($revenueByProduct, 'revenue')),
            totalLeads: array_sum($leadsSeries['values']),
        );
    }

    /**
     * Todas las ProfileStatus de la empresa (incluidas las que dieron 0 en
     * el rango, para que la dona/leyenda no "salte" estados al filtrar) con
     * el conteo de perfiles creados en el rango.
     *
     * @return array<int, array{label: string, value: int, color: string}>
     */
    protected function profilesByStatus(string $companyId, string $desde, string $hasta): array
    {
        return ProfileStatus::query()
            ->forCompany($companyId)
            ->ordered()
            ->withCount(['profiles' => fn ($q) => $q->createdBetween($desde, $hasta)])
            ->get()
            ->map(fn (ProfileStatus $status) => [
                'label' => $status->nombre,
                'value' => $status->profiles_count,
                'color' => $status->color,
            ])
            ->all();
    }

    /**
     * @return array{labels: array<int, string>, values: array<int, int>}
     */
    protected function newProfilesTimeSeries(string $companyId, string $desde, string $hasta): array
    {
        $counts = Profile::query()
            ->forCompany($companyId)
            ->createdBetween($desde, $hasta)
            ->selectRaw('DATE(created_at) as fecha, COUNT(*) as total')
            ->groupBy('fecha')
            ->pluck('total', 'fecha');

        return $this->fillDateRange($counts, $desde, $hasta);
    }

    /**
     * Top 10 productos por ingresos en el rango. Join directo sobre
     * profile_products/products en vez de una relación BelongsToMany
     * cargada en memoria — es una sola query agregada, sin N+1.
     *
     * @return array<int, array{id: string, label: string, revenue: float, count: int}>
     */
    protected function revenueByProduct(string $companyId, string $desde, string $hasta): array
    {
        return DB::table('profile_products')
            ->join('products', 'products.id', '=', 'profile_products.product_id')
            ->where('products.company_id', $companyId)
            ->whereBetween('profile_products.fecha_adquisicion', [$desde, $hasta])
            ->groupBy('products.id', 'products.nombre')
            ->selectRaw('products.id, products.nombre as label, SUM(profile_products.monto) as revenue, COUNT(*) as count')
            ->orderByDesc('revenue')
            ->limit(10)
            ->get()
            ->map(fn ($row) => [
                'id' => $row->id,
                'label' => $row->label,
                'revenue' => (float) $row->revenue,
                'count' => (int) $row->count,
            ])
            ->all();
    }

    /**
     * Mismo criterio que revenueByProduct pero agregado un nivel más
     * arriba (business_lines). Join adicional en vez de anidar dos
     * relaciones hasMany — más explícito y sin ambigüedad sobre el SQL
     * generado.
     *
     * @return array<int, array{id: string, label: string, revenue: float, count: int}>
     */
    protected function revenueByBusinessLine(string $companyId, string $desde, string $hasta): array
    {
        return DB::table('profile_products')
            ->join('products', 'products.id', '=', 'profile_products.product_id')
            ->join('business_lines', 'business_lines.id', '=', 'products.business_line_id')
            ->where('products.company_id', $companyId)
            ->whereBetween('profile_products.fecha_adquisicion', [$desde, $hasta])
            ->groupBy('business_lines.id', 'business_lines.nombre')
            ->selectRaw('business_lines.id, business_lines.nombre as label, SUM(profile_products.monto) as revenue, COUNT(*) as count')
            ->orderByDesc('revenue')
            ->get()
            ->map(fn ($row) => [
                'id' => $row->id,
                'label' => $row->label,
                'revenue' => (float) $row->revenue,
                'count' => (int) $row->count,
            ])
            ->all();
    }

    /**
     * @return array<int, array{label: string, value: int}>
     */
    protected function leadsByForm(string $companyId, string $desde, string $hasta): array
    {
        return Form::query()
            ->where('company_id', $companyId)
            ->withCount(['formSubmissions as total' => fn (Builder $q) => $q
                ->whereBetween('submitted_at', ["{$desde} 00:00:00", "{$hasta} 23:59:59"])])
            ->orderByDesc('total')
            ->get()
            ->map(fn (Form $form) => ['label' => $form->nombre, 'value' => (int) $form->getAttribute('total')])
            ->all();
    }

    /**
     * @return array<int, array{label: string, value: int, color: string}>
     */
    protected function leadsBySource(string $companyId, string $desde, string $hasta): array
    {
        return DB::table('form_submissions')
            ->join('forms', 'forms.id', '=', 'form_submissions.form_id')
            ->join('lead_sources', 'lead_sources.id', '=', 'forms.lead_source_id')
            ->where('forms.company_id', $companyId)
            ->whereBetween('form_submissions.submitted_at', ["{$desde} 00:00:00", "{$hasta} 23:59:59"])
            ->groupBy('lead_sources.id', 'lead_sources.nombre', 'lead_sources.color')
            ->selectRaw('lead_sources.id, lead_sources.nombre as label, lead_sources.color, COUNT(*) as value')
            ->orderByDesc('value')
            ->get()
            ->map(fn ($row) => ['label' => $row->label, 'value' => (int) $row->value, 'color' => $row->color])
            ->all();
    }

    /**
     * @return array{labels: array<int, string>, values: array<int, int>}
     */
    protected function leadsTimeSeries(string $companyId, string $desde, string $hasta): array
    {
        $counts = DB::table('form_submissions')
            ->join('forms', 'forms.id', '=', 'form_submissions.form_id')
            ->where('forms.company_id', $companyId)
            ->whereBetween('form_submissions.submitted_at', ["{$desde} 00:00:00", "{$hasta} 23:59:59"])
            ->selectRaw('DATE(form_submissions.submitted_at) as fecha, COUNT(*) as total')
            ->groupBy('fecha')
            ->pluck('total', 'fecha');

        return $this->fillDateRange($counts, $desde, $hasta);
    }

    /**
     * Convierte un mapa fecha => conteo (con huecos) en labels/values
     * completos para un line chart. Rangos >62 días se re-agrupan por
     * semana en PHP (DATE() de SQL es portable entre SQLite/MySQL, el
     * truncado a semana no lo es igual en ambos motores).
     *
     * @param  Collection<string, int>  $counts
     * @return array{labels: array<int, string>, values: array<int, int>}
     */
    protected function fillDateRange(Collection $counts, string $desde, string $hasta): array
    {
        $period = CarbonPeriod::create($desde, $hasta);
        $useWeekly = CarbonImmutable::parse($desde)->diffInDays(CarbonImmutable::parse($hasta)) > 62;

        if (! $useWeekly) {
            $labels = [];
            $values = [];

            foreach ($period as $date) {
                $labels[] = $date->format('d/m');
                $values[] = (int) ($counts[$date->format('Y-m-d')] ?? 0);
            }

            return ['labels' => $labels, 'values' => $values];
        }

        $weekly = [];

        foreach ($period as $date) {
            $weekKey = $date->startOfWeek()->format('Y-m-d');
            $weekly[$weekKey] = ($weekly[$weekKey] ?? 0) + (int) ($counts[$date->format('Y-m-d')] ?? 0);
        }

        return [
            'labels' => array_map(fn (string $k) => 'Sem. '.CarbonImmutable::parse($k)->format('d/m'), array_keys($weekly)),
            'values' => array_values($weekly),
        ];
    }
}
