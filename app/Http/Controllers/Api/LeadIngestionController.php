<?php

namespace App\Http\Controllers\Api;

use App\Enums\ProfileMatchStatus;
use App\Enums\TriggerType;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLeadRequest;
use App\Models\ApiClient;
use App\Models\Company;
use App\Models\DocumentType;
use App\Models\Form;
use App\Models\FormSubmission;
use App\Models\Profile;
use App\Notifications\MergeCandidatePending;
use App\Notifications\NewLeadRegistered;
use App\Services\ProfileMatchingService;
use App\Services\ProfileMatchResult;
use App\Services\ProfileStatusService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Notification;

class LeadIngestionController extends Controller
{
    public function __construct(
        protected ProfileMatchingService $profileMatchingService,
        protected ProfileStatusService $profileStatusService,
    ) {}

    public function store(StoreLeadRequest $request): JsonResponse
    {
        /** @var ApiClient $apiClient */
        $apiClient = $request->attributes->get('api_client');

        $validated = $request->validated();
        $profileData = $validated['profile'];

        // La mayoría de nuestros formularios no piden tipo de documento —
        // solo un número suelto. Sin document_type, el matching por
        // documento de ProfileMatchingService nunca se activa (requiere
        // document_type_id + numero_documento juntos), así que asumimos CC
        // (el más común) para que el dedup por documento sí funcione.
        $documentTypeId = DocumentType::resolveId($profileData['document_type'] ?? 'CC');

        $result = $this->profileMatchingService->createOrMatch([
            'company_id' => $apiClient->company_id,
            'document_type_id' => $documentTypeId,
            'numero_documento' => $profileData['numero_documento'] ?? null,
            'email' => $profileData['email'] ?? null,
            'telefono' => $profileData['telefono'] ?? null,
            'nombres' => $profileData['nombre_completo'] ?? null,
            'ciudad' => $profileData['ciudad'] ?? null,
            'pais' => $profileData['pais'] ?? null,
            // Configurado por un admin en Catálogos → Formularios (nunca
            // decidido por el payload externo) — solo aplica si el
            // resultado es un perfil nuevo, createOrMatch() lo ignora si
            // hace match con uno existente.
            'profile_status_id' => $apiClient->form?->default_profile_status_id,
        ], source: 'form');

        $formSubmission = FormSubmission::create([
            'profile_id' => $result->profile->id,
            'form_id' => $apiClient->form_id,
            'procedencia' => $validated['procedencia'] ?? null,
            'submitted_at' => $validated['submitted_at'] ?? now(),
            'raw_payload' => $request->all(),
        ]);

        $this->promoteStatusIfConfigured($apiClient->form, $result);

        $this->dispatchNotifications($apiClient->company, $result);

        $statusCode = match ($result->status) {
            ProfileMatchStatus::Created => 201,
            ProfileMatchStatus::Matched => 200,
            ProfileMatchStatus::Conflict => 201,
        };

        $response = [
            'status' => $result->status->value,
            'profile_id' => $result->profile->id,
            'form_submission_id' => $formSubmission->id,
        ];

        if ($result->status === ProfileMatchStatus::Conflict) {
            $response['merge_candidate_id'] = $result->mergeCandidate->id;
        }

        return response()->json($response, $statusCode);
    }

    /**
     * El estado inicial configurado en el formulario (Catálogos →
     * Formularios) ya se aplicó en la creación si el perfil es nuevo. Para
     * un perfil que ya existía (match), solo se sube de nivel — nunca se
     * baja a alguien que ya estaba más adelante (ej. ya "Asociado" no
     * vuelve a "Afiliado" por reenviar el mismo formulario). Se compara por
     * el campo `orden` de profile_statuses, el mismo que define el orden
     * en Catálogos → Estados de perfil.
     */
    protected function promoteStatusIfConfigured(?Form $form, ProfileMatchResult $result): void
    {
        if ($result->status === ProfileMatchStatus::Conflict) {
            return;
        }

        $targetStatusId = $form?->default_profile_status_id;

        if (blank($targetStatusId)) {
            return;
        }

        /** @var Profile $profile */
        $profile = $result->profile;
        $profile->loadMissing('status');

        $targetStatus = $form->defaultProfileStatus;

        if (! $targetStatus || $profile->status?->orden >= $targetStatus->orden) {
            return;
        }

        $this->profileStatusService->change(
            profile: $profile,
            toStatusId: $targetStatus->id,
            trigger: TriggerType::Sistema,
            sourceReference: $form->id,
            note: 'Estado inicial configurado en el formulario "'.$form->nombre.'".',
        );
    }

    /**
     * Un lead nuevo notifica solo si la empresa lo tiene habilitado
     * (notify_new_leads) — es informativo, y le llega a los comerciales
     * (son quienes trabajan el lead). Un conflicto de dedup siempre
     * notifica a los admins sin importar ese flag, porque requiere que
     * alguien con permiso de resolver conflictos lo revise manualmente.
     */
    protected function dispatchNotifications(Company $company, ProfileMatchResult $result): void
    {
        if ($result->status === ProfileMatchStatus::Created && $company->notify_new_leads) {
            Notification::send($company->comerciales(), new NewLeadRegistered($result->profile));
        }

        if ($result->status === ProfileMatchStatus::Conflict) {
            Notification::send($company->admins(), new MergeCandidatePending($result->mergeCandidate));
        }
    }
}
