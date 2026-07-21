<?php

namespace App\Services;

use App\Enums\MatchedBy;
use App\Enums\MergeCandidateStatus;
use App\Enums\ProfileMatchStatus;
use App\Models\Profile;
use App\Models\ProfileMergeCandidate;
use App\Models\ProfileStatus;
use Illuminate\Support\Facades\DB;

class ProfileMatchingService
{
    /**
     * Punto de entrada único para crear o encontrar un perfil — la API de
     * ingesta, el webhook de pagos (indirectamente, vía payment_reference)
     * y la creación manual desde Livewire deben pasar todos por aquí.
     * Nunca decide un duplicado por su cuenta: si el documento apunta a un
     * perfil y el email a otro distinto, deja un ProfileMergeCandidate
     * pendiente en vez de fusionar o descartar silenciosamente.
     *
     * $data espera (todas opcionales salvo company_id):
     *   company_id, document_type_id (ya resuelto, no el código),
     *   numero_documento, email, telefono, nombres, apellidos, ciudad, pais,
     *   created_by_user_id (solo si source = manual)
     *
     * @param  array<string, mixed>  $data
     */
    public function createOrMatch(array $data, string $source = 'form'): ProfileMatchResult
    {
        $data = $this->normalize($data);

        return DB::transaction(function () use ($data) {
            $byDocumento = $this->findByDocumento(
                $data['company_id'],
                $data['document_type_id'] ?? null,
                $data['numero_documento'] ?? null
            );
            $byEmail = $this->findByEmail($data['company_id'], $data['email'] ?? null);

            if ($byDocumento && $byEmail && $byDocumento->id !== $byEmail->id) {
                return $this->handleConflict($data['company_id'], $byDocumento, $byEmail);
            }

            $existing = $byDocumento ?? $byEmail;

            if ($existing) {
                $this->fillMissingAttributes($existing, $data);

                return new ProfileMatchResult($existing, ProfileMatchStatus::Matched);
            }

            $profile = Profile::create([
                'company_id' => $data['company_id'],
                'document_type_id' => $data['document_type_id'] ?? null,
                'numero_documento' => $data['numero_documento'] ?? null,
                'email' => $data['email'] ?? null,
                'telefono' => $data['telefono'] ?? null,
                'nombres' => $data['nombres'] ?? null,
                'apellidos' => $data['apellidos'] ?? null,
                'ciudad' => $data['ciudad'] ?? null,
                'pais' => $data['pais'] ?? null,
                // Un comercial creando manualmente puede saber que el perfil
                // ya es "Afiliado"/"Asociado" desde el inicio — si no manda
                // nada, cae al estado por defecto de la empresa como siempre.
                'profile_status_id' => $data['profile_status_id'] ?? $this->defaultStatusId($data['company_id']),
                'created_by_user_id' => $data['created_by_user_id'] ?? null,
            ]);

            return new ProfileMatchResult($profile, ProfileMatchStatus::Created);
        });
    }

    /**
     * Un perfil ya existente se puede editar (nombre, documento, email,
     * etc.) desde el panel. Si el nuevo documento o email coincidiría con
     * OTRO perfil distinto de la misma empresa, no se guarda ese cambio
     * silenciosamente — se deja un ProfileMergeCandidate pendiente, igual
     * que en la ingesta, y quien llama decide qué campos sí aplicar.
     */
    public function checkForConflictOnEdit(
        Profile $profile,
        ?string $documentTypeId,
        ?string $numeroDocumento,
        ?string $email,
    ): ?ProfileMergeCandidate {
        $numeroDocumento = filled($numeroDocumento) ? preg_replace('/\D/', '', $numeroDocumento) : null;
        $email = filled($email) ? strtolower(trim($email)) : null;

        $conflictingProfile = null;
        $matchedBy = null;

        if (filled($numeroDocumento) && filled($documentTypeId)) {
            $conflictingProfile = Profile::query()
                ->where('company_id', $profile->company_id)
                ->where('id', '!=', $profile->id)
                ->where('document_type_id', $documentTypeId)
                ->where('numero_documento', $numeroDocumento)
                ->first();

            if ($conflictingProfile) {
                $matchedBy = MatchedBy::Documento;
            }
        }

        if (! $conflictingProfile && filled($email)) {
            $conflictingProfile = Profile::query()
                ->where('company_id', $profile->company_id)
                ->where('id', '!=', $profile->id)
                ->where('email', $email)
                ->first();

            if ($conflictingProfile) {
                $matchedBy = MatchedBy::Email;
            }
        }

        if (! $conflictingProfile) {
            return null;
        }

        return ProfileMergeCandidate::firstOrCreate(
            [
                'company_id' => $profile->company_id,
                'profile_id_a' => $profile->id,
                'profile_id_b' => $conflictingProfile->id,
            ],
            [
                'matched_by' => $matchedBy,
                'status' => MergeCandidateStatus::Pending,
            ]
        );
    }

    /**
     * Normaliza antes de comparar: documento solo dígitos, email
     * lowercase/trim, teléfono solo dígitos. El teléfono nunca se usa como
     * criterio de dedup, pero se normaliza igual para mantener consistencia
     * en cómo se guarda.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function normalize(array $data): array
    {
        if (! empty($data['numero_documento'])) {
            $data['numero_documento'] = preg_replace('/\D/', '', $data['numero_documento']);
        }

        if (! empty($data['email'])) {
            $data['email'] = strtolower(trim($data['email']));
        }

        if (! empty($data['telefono'])) {
            $data['telefono'] = preg_replace('/\D/', '', $data['telefono']);
        }

        // Normaliza a "Cada Palabra En Mayúscula" — algunas fuentes (CSV
        // importado, formularios externos, plataforma de pagos) mandan
        // todo en mayúsculas o minúsculas sin ningún criterio, y sin esto
        // quedan perfiles con casing inconsistente entre sí. Se aplica
        // aquí (punto único de entrada) para cubrir todos los caminos:
        // import, API de leads, webhook de compras y creación manual.
        foreach (['nombres', 'apellidos', 'ciudad', 'pais'] as $field) {
            if (! empty($data[$field])) {
                $data[$field] = mb_convert_case(trim((string) $data[$field]), MB_CASE_TITLE, 'UTF-8');
            }
        }

        return $data;
    }

    protected function findByDocumento(string $companyId, ?string $documentTypeId, ?string $numeroDocumento): ?Profile
    {
        if (blank($numeroDocumento) || blank($documentTypeId)) {
            return null;
        }

        return Profile::query()
            ->where('company_id', $companyId)
            ->where('document_type_id', $documentTypeId)
            ->where('numero_documento', $numeroDocumento)
            ->first();
    }

    protected function findByEmail(string $companyId, ?string $email): ?Profile
    {
        if (blank($email)) {
            return null;
        }

        return Profile::query()
            ->where('company_id', $companyId)
            ->where('email', $email)
            ->first();
    }

    protected function handleConflict(string $companyId, Profile $byDocumento, Profile $byEmail): ProfileMatchResult
    {
        $mergeCandidate = ProfileMergeCandidate::firstOrCreate(
            [
                'company_id' => $companyId,
                'profile_id_a' => $byDocumento->id,
                'profile_id_b' => $byEmail->id,
            ],
            [
                'matched_by' => MatchedBy::Documento,
                'status' => MergeCandidateStatus::Pending,
            ]
        );

        return new ProfileMatchResult(
            profile: $byDocumento,
            status: ProfileMatchStatus::Conflict,
            mergeCandidate: $mergeCandidate,
        );
    }

    /**
     * Enriquecimiento no destructivo: solo llena campos vacíos en el perfil
     * existente. Nunca sobreescribe un dato que ya tenía — así un formulario
     * con datos incompletos no corrompe una edición manual previa de un
     * comercial.
     *
     * @param  array<string, mixed>  $data
     */
    protected function fillMissingAttributes(Profile $profile, array $data): void
    {
        $fillable = ['email', 'telefono', 'nombres', 'apellidos', 'ciudad', 'pais', 'numero_documento', 'document_type_id'];
        $updates = [];

        foreach ($fillable as $field) {
            if (blank($profile->{$field}) && ! blank($data[$field] ?? null)) {
                $updates[$field] = $data[$field];
            }
        }

        if (! empty($updates)) {
            $profile->update($updates);
        }
    }

    protected function defaultStatusId(string $companyId): ?string
    {
        return ProfileStatus::where('company_id', $companyId)
            ->where('is_default', true)
            ->value('id');
    }
}
