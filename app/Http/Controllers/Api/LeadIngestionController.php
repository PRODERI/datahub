<?php

namespace App\Http\Controllers\Api;

use App\Enums\ProfileMatchStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLeadRequest;
use App\Models\ApiClient;
use App\Models\Company;
use App\Models\DocumentType;
use App\Models\FormSubmission;
use App\Notifications\MergeCandidatePending;
use App\Notifications\NewLeadRegistered;
use App\Services\ProfileMatchingService;
use App\Services\ProfileMatchResult;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Notification;

class LeadIngestionController extends Controller
{
    public function __construct(
        protected ProfileMatchingService $profileMatchingService,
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
        ], source: 'form');

        $formSubmission = FormSubmission::create([
            'profile_id' => $result->profile->id,
            'form_id' => $apiClient->form_id,
            'procedencia' => $validated['procedencia'] ?? null,
            'submitted_at' => $validated['submitted_at'] ?? now(),
            'raw_payload' => $request->all(),
        ]);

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
     * Un lead nuevo notifica solo si la empresa lo tiene habilitado
     * (notify_new_leads) — es informativo. Un conflicto de dedup siempre
     * notifica sin importar ese flag, porque requiere que alguien lo
     * resuelva manualmente.
     */
    protected function dispatchNotifications(Company $company, ProfileMatchResult $result): void
    {
        if ($result->status === ProfileMatchStatus::Created && $company->notify_new_leads) {
            Notification::send($company->admins(), new NewLeadRegistered($result->profile));

            if ($company->slack_webhook_url) {
                Notification::route('slack', $company->slack_webhook_url)
                    ->notify(new NewLeadRegistered($result->profile));
            }
        }

        if ($result->status === ProfileMatchStatus::Conflict) {
            Notification::send($company->admins(), new MergeCandidatePending($result->mergeCandidate));

            if ($company->slack_webhook_url) {
                Notification::route('slack', $company->slack_webhook_url)
                    ->notify(new MergeCandidatePending($result->mergeCandidate));
            }
        }
    }
}
