<?php

namespace App\Jobs;

use App\Enums\ExportStatus;
use App\Models\Profile;
use App\Models\ProfileExport;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ProcessProfileExportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public ProfileExport $export,
    ) {}

    public function handle(): void
    {
        $this->export->update(['status' => ExportStatus::Processing, 'started_at' => now()]);

        try {
            $path = "exports/{$this->export->id}.csv";

            Storage::disk('local')->makeDirectory('exports');
            $handle = fopen(Storage::disk('local')->path($path), 'w');

            if ($handle === false) {
                throw new \RuntimeException("No se pudo abrir el archivo de exportación en {$path}.");
            }

            // BOM UTF-8: sin esto Excel abre el CSV asumiendo Windows-1252
            // y corrompe cada tilde/ñ (é → Ã©, í → Ã­, etc.).
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Nombre completo', 'Tipo de documento', 'Número de documento', 'Email', 'Teléfono',
                'Ciudad', 'País', 'Estado', 'Origen', 'Línea de negocio', 'Último producto',
                'Fecha última compra', 'Fecha de creación',
            ]);

            $total = 0;

            $this->buildQuery()
                ->with([
                    'documentType',
                    'status',
                    'latestFormSubmission.form.leadSource',
                    'latestProfileProduct.product.businessLine',
                ])
                ->lazy(500)
                ->each(function (Profile $profile) use ($handle, &$total): void {
                    $ultimoProducto = $profile->latestProfileProduct;

                    fputcsv($handle, [
                        $profile->nombre_completo,
                        $profile->documentType?->nombre,
                        $profile->numero_documento,
                        $profile->email,
                        $profile->telefono,
                        $profile->ciudad,
                        $profile->pais,
                        $profile->status?->nombre,
                        $profile->latestFormSubmission?->form?->leadSource?->nombre,
                        $ultimoProducto?->product?->businessLine?->nombre,
                        $ultimoProducto?->product?->nombre,
                        $ultimoProducto?->fecha_adquisicion?->toDateString(),
                        $profile->created_at?->toDateString(),
                    ]);

                    $total++;
                });

            fclose($handle);

            $this->export->update([
                'status' => ExportStatus::Completed,
                'total_rows' => $total,
                'file_path' => $path,
                'finished_at' => now(),
            ]);
        } catch (Throwable $e) {
            $this->export->update([
                'status' => ExportStatus::Failed,
                'error' => $e->getMessage(),
                'finished_at' => now(),
            ]);
        }
    }

    /**
     * Reconstruye exactamente la misma query que ProfileIndex::table() con
     * los filtros/búsqueda que el usuario tenía activos al pedir el export
     * (snapshot guardado en $this->export->filters). Misma forma exacta de
     * tableFilters que usa Filament: SelectFilter guarda bajo ['value'], un
     * Filter::make(...)->schema([...]) guarda bajo la clave del campo del
     * schema.
     *
     * @return Builder<Profile>
     */
    protected function buildQuery(): Builder
    {
        $filters = $this->export->filters ?? [];
        $tableFilters = $filters['filters'] ?? [];

        return Profile::query()
            ->forCompany($this->export->company_id)
            ->search($filters['search'] ?? null)
            ->when(
                $tableFilters['profile_status_id']['value'] ?? null,
                fn ($q, $id) => $q->where('profile_status_id', $id)
            )
            ->withLeadSource($tableFilters['lead_source_id']['lead_source_id'] ?? null)
            ->withBusinessLine($tableFilters['business_line_id']['business_line_id'] ?? null)
            ->createdBetween(
                $tableFilters['fecha']['desde'] ?? null,
                $tableFilters['fecha']['hasta'] ?? null,
            );
    }
}
