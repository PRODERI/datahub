<?php

namespace App\Jobs;

use App\Enums\ImportStatus;
use App\Enums\ProfileMatchStatus;
use App\Enums\TriggerType;
use App\Models\DocumentType;
use App\Models\Profile;
use App\Models\ProfileImport;
use App\Models\ProfileStatus;
use App\Services\ProfileMatchingService;
use App\Services\ProfileStatusService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use SplFileObject;
use Throwable;

class ProcessProfileImportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public ProfileImport $import,
    ) {}

    public function handle(ProfileMatchingService $profileMatchingService, ProfileStatusService $profileStatusService): void
    {
        $this->import->update(['status' => ImportStatus::Processing, 'started_at' => now()]);

        $absolutePath = Storage::disk('local')->path($this->import->file_path);

        if (! is_readable($absolutePath)) {
            $this->import->update([
                'status' => ImportStatus::Failed,
                'row_errors' => [['fila' => 0, 'mensaje' => 'No se pudo leer el archivo subido.']],
                'finished_at' => now(),
            ]);

            return;
        }

        $statusesByName = ProfileStatus::forCompany($this->import->company_id)
            ->get(['id', 'nombre', 'orden'])
            ->keyBy(fn ($status) => mb_strtolower(trim($status->nombre)));

        $file = new SplFileObject($absolutePath);
        $file->setFlags(SplFileObject::READ_CSV | SplFileObject::SKIP_EMPTY | SplFileObject::READ_AHEAD | SplFileObject::DROP_NEW_LINE);

        $header = null;
        $rowNumber = 1;
        $counts = ['total' => 0, 'created' => 0, 'matched' => 0, 'conflict' => 0, 'error' => 0];
        $rowErrors = [];

        foreach ($file as $row) {
            if (! is_array($row) || $row === [null]) {
                continue;
            }

            if ($header === null) {
                $header = array_map(fn ($h) => mb_strtolower(trim((string) $h)), $row);

                continue;
            }

            $rowNumber++;
            $counts['total']++;

            try {
                $data = array_combine($header, array_pad(array_slice($row, 0, count($header)), count($header), null));

                $this->importRow($data, $statusesByName, $profileMatchingService, $profileStatusService, $counts, $rowNumber, $rowErrors);
            } catch (Throwable $e) {
                $counts['error']++;
                $rowErrors[] = ['fila' => $rowNumber, 'mensaje' => 'Error inesperado: '.$e->getMessage()];
            }
        }

        $this->import->update([
            'status' => ImportStatus::Completed,
            'total_rows' => $counts['total'],
            'created_count' => $counts['created'],
            'matched_count' => $counts['matched'],
            'conflict_count' => $counts['conflict'],
            'error_count' => $counts['error'],
            'row_errors' => $rowErrors,
            'finished_at' => now(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  Collection<string, ProfileStatus>  $statusesByName
     * @param  array<string, int>  $counts  (pasado por referencia)
     * @param  array<int, array<string, mixed>>  $rowErrors  (pasado por referencia)
     */
    protected function importRow(
        array $data,
        Collection $statusesByName,
        ProfileMatchingService $profileMatchingService,
        ProfileStatusService $profileStatusService,
        array &$counts,
        int $rowNumber,
        array &$rowErrors,
    ): void {
        $nombreCompleto = trim((string) ($data['nombre_completo'] ?? ''));
        $numeroDocumento = trim((string) ($data['numero_documento'] ?? ''));
        $email = trim((string) ($data['email'] ?? ''));

        if (blank($nombreCompleto)) {
            $counts['error']++;
            $rowErrors[] = ['fila' => $rowNumber, 'mensaje' => 'Falta nombre_completo.'];

            return;
        }

        if (blank($numeroDocumento) && blank($email)) {
            $counts['error']++;
            $rowErrors[] = ['fila' => $rowNumber, 'mensaje' => 'Debe traer numero_documento o email.'];

            return;
        }

        $documentTypeId = DocumentType::resolveId(blank($data['tipo_documento'] ?? null) ? 'CC' : trim($data['tipo_documento']));

        $estado = trim((string) ($data['estado'] ?? ''));
        $targetStatus = filled($estado) ? $statusesByName->get(mb_strtolower($estado)) : null;

        if (filled($estado) && ! $targetStatus) {
            $rowErrors[] = ['fila' => $rowNumber, 'mensaje' => "El estado \"{$estado}\" no existe en esta empresa — se usó el estado por defecto."];
        }

        $result = $profileMatchingService->createOrMatch([
            'company_id' => $this->import->company_id,
            'document_type_id' => filled($numeroDocumento) ? $documentTypeId : null,
            'numero_documento' => filled($numeroDocumento) ? $numeroDocumento : null,
            'email' => filled($email) ? $email : null,
            'telefono' => $data['telefono'] ?? null,
            'nombres' => $nombreCompleto,
            'ciudad' => $data['ciudad'] ?? null,
            'pais' => $data['pais'] ?? null,
            'profile_status_id' => $targetStatus?->id,
        ], source: 'import');

        match ($result->status) {
            ProfileMatchStatus::Created => $counts['created']++,
            ProfileMatchStatus::Matched => $counts['matched']++,
            ProfileMatchStatus::Conflict => $counts['conflict']++,
        };

        if ($result->status === ProfileMatchStatus::Matched && $targetStatus) {
            $this->promoteStatusIfHigher($result->profile, $targetStatus, $profileStatusService, $rowNumber);
        }
    }

    /**
     * El `estado` del CSV ya se aplicó en la creación si el perfil es
     * nuevo (createOrMatch() lo ignora si hizo match). Para un perfil que
     * ya existía, solo se sube de nivel — nunca se baja a alguien que ya
     * estaba más adelante (mismo criterio que el estado inicial de
     * formularios en LeadIngestionController::promoteStatusIfConfigured()).
     * Se compara por el campo `orden` de profile_statuses.
     */
    protected function promoteStatusIfHigher(
        Profile $profile,
        ProfileStatus $targetStatus,
        ProfileStatusService $profileStatusService,
        int $rowNumber,
    ): void {
        $profile->loadMissing('status');

        if ($profile->status && $profile->status->orden >= $targetStatus->orden) {
            return;
        }

        $profileStatusService->change(
            profile: $profile,
            toStatusId: $targetStatus->id,
            trigger: TriggerType::Sistema,
            sourceReference: $this->import->id,
            note: "Estado actualizado por importación CSV (fila {$rowNumber}).",
        );
    }
}
