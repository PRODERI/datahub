<?php

use App\Models\ApiClient;
use App\Models\Company;
use App\Models\DocumentType;
use App\Models\Form;
use App\Models\FormSubmission;
use App\Models\LeadSource;
use App\Models\Profile;
use App\Models\ProfileMergeCandidate;
use App\Models\ProfileStatus;
use App\Models\ProfileStatusHistory;

function createLeadApiClient(): array
{
    $company = Company::create(['nombre' => 'ACME', 'slug' => 'acme']);

    ProfileStatus::create([
        'company_id' => $company->id,
        'nombre' => 'No Afiliado',
        'slug' => 'no-afiliado',
        'is_default' => true,
    ]);

    DocumentType::firstOrCreate(['codigo' => 'CC'], ['nombre' => 'Cédula de Ciudadanía']);

    $leadSource = LeadSource::create([
        'company_id' => $company->id,
        'nombre' => 'Webinar',
        'slug' => 'webinar',
    ]);

    $form = Form::create([
        'company_id' => $company->id,
        'lead_source_id' => $leadSource->id,
        'nombre' => 'Registro Webinar',
    ]);

    [$plainKey, $hash] = ApiClient::generateKey();

    $apiClient = ApiClient::create([
        'company_id' => $company->id,
        'form_id' => $form->id,
        'nombre' => 'Formulario Webinar',
        'api_key_hash' => $hash,
    ]);

    return [$apiClient, $plainKey];
}

test('rechaza la petición sin api key con 401', function () {
    $this->postJson('/api/v1/leads', [
        'profile' => ['email' => 'cliente@email.com'],
    ])->assertStatus(401);
});

test('rechaza la petición con una api key inválida con 401', function () {
    $this->postJson('/api/v1/leads', [
        'profile' => ['email' => 'cliente@email.com'],
    ], [
        'Authorization' => 'Bearer key-invalida',
    ])->assertStatus(401);
});

test('rechaza la petición de una empresa desactivada con 401', function () {
    $company = Company::create(['nombre' => 'ACME', 'slug' => 'acme', 'is_active' => false]);

    $leadSource = LeadSource::create(['company_id' => $company->id, 'nombre' => 'Webinar', 'slug' => 'webinar']);
    $form = Form::create(['company_id' => $company->id, 'lead_source_id' => $leadSource->id, 'nombre' => 'Registro']);

    [$plainKey, $hash] = ApiClient::generateKey();
    ApiClient::create([
        'company_id' => $company->id,
        'form_id' => $form->id,
        'nombre' => 'Formulario Webinar',
        'api_key_hash' => $hash,
    ]);

    $this->postJson('/api/v1/leads', [
        'profile' => ['email' => 'cliente@email.com'],
    ], ['Authorization' => "Bearer {$plainKey}"])->assertStatus(401);
});

test('rechaza sin numero_documento ni email con 422', function () {
    [, $plainKey] = createLeadApiClient();

    $this->postJson('/api/v1/leads', [
        'profile' => ['nombre_completo' => 'Juan Pérez'],
    ], [
        'Authorization' => "Bearer {$plainKey}",
    ])
        ->assertStatus(422)
        ->assertJsonPath('error.code', 'validation_error');
});

test('crea un perfil nuevo y responde 201 con status created', function () {
    [$apiClient, $plainKey] = createLeadApiClient();

    $response = $this->postJson('/api/v1/leads', [
        'procedencia' => 'Webinar Fraude Julio 2026',
        'profile' => [
            'document_type' => 'CC',
            'numero_documento' => '1082345678',
            'email' => 'cliente@email.com',
            'nombre_completo' => 'Juan Pérez',
        ],
        'custom_fields' => ['empresa' => 'ACME S.A.S'],
    ], [
        'Authorization' => "Bearer {$plainKey}",
    ]);

    $response->assertStatus(201)
        ->assertJsonPath('status', 'created')
        ->assertJsonStructure(['status', 'profile_id', 'form_submission_id']);

    expect(Profile::where('company_id', $apiClient->company_id)->count())->toBe(1);

    $profile = Profile::where('company_id', $apiClient->company_id)->firstOrFail();
    expect($profile->nombres)->toBe('Juan Pérez');
    expect($profile->apellidos)->toBeNull();

    $formSubmission = FormSubmission::where('profile_id', $profile->id)->firstOrFail();
    expect($formSubmission->procedencia)->toBe('Webinar Fraude Julio 2026');
});

test('un formulario con estado inicial configurado crea el perfil nuevo con ese estado', function () {
    [$apiClient, $plainKey] = createLeadApiClient();

    $afiliado = ProfileStatus::create([
        'company_id' => $apiClient->company_id,
        'nombre' => 'Afiliado',
        'slug' => 'afiliado',
    ]);

    $apiClient->form->update(['default_profile_status_id' => $afiliado->id]);

    $this->postJson('/api/v1/leads', [
        'profile' => [
            'numero_documento' => '900800700',
            'email' => 'afiliado@email.com',
            'nombre_completo' => 'Nuevo Afiliado',
        ],
    ], [
        'Authorization' => "Bearer {$plainKey}",
    ])->assertStatus(201);

    $profile = Profile::where('email', 'afiliado@email.com')->firstOrFail();
    expect($profile->profile_status_id)->toBe($afiliado->id);
});

test('un formulario sin estado inicial configurado cae al estado por defecto de la empresa', function () {
    [$apiClient, $plainKey] = createLeadApiClient();

    $defaultStatus = ProfileStatus::where('company_id', $apiClient->company_id)->where('is_default', true)->firstOrFail();

    $this->postJson('/api/v1/leads', [
        'profile' => [
            'numero_documento' => '111222333',
            'email' => 'normal@email.com',
            'nombre_completo' => 'Lead Normal',
        ],
    ], [
        'Authorization' => "Bearer {$plainKey}",
    ])->assertStatus(201);

    $profile = Profile::where('email', 'normal@email.com')->firstOrFail();
    expect($profile->profile_status_id)->toBe($defaultStatus->id);
});

test('un perfil existente sube de estado si el formulario configurado apunta a uno mas alto', function () {
    [$apiClient, $plainKey] = createLeadApiClient();

    $noAfiliado = ProfileStatus::where('company_id', $apiClient->company_id)->where('is_default', true)->firstOrFail();
    $afiliado = ProfileStatus::create([
        'company_id' => $apiClient->company_id,
        'nombre' => 'Afiliado',
        'slug' => 'afiliado',
        'orden' => 1,
    ]);

    $apiClient->form->update(['default_profile_status_id' => $afiliado->id]);

    $existente = Profile::create([
        'company_id' => $apiClient->company_id,
        'nombres' => 'Ya Existe',
        'email' => 'yaexiste@email.com',
        'profile_status_id' => $noAfiliado->id,
    ]);

    $this->postJson('/api/v1/leads', [
        'profile' => ['email' => 'yaexiste@email.com', 'nombre_completo' => 'Ya Existe'],
    ], [
        'Authorization' => "Bearer {$plainKey}",
    ])->assertStatus(200)->assertJsonPath('status', 'matched');

    expect($existente->fresh()->profile_status_id)->toBe($afiliado->id);
    expect(ProfileStatusHistory::where('profile_id', $existente->id)->count())->toBe(1);
});

test('un perfil existente no baja de estado aunque el formulario configurado apunte a uno mas bajo', function () {
    [$apiClient, $plainKey] = createLeadApiClient();

    $asociado = ProfileStatus::create([
        'company_id' => $apiClient->company_id,
        'nombre' => 'Asociado',
        'slug' => 'asociado',
        'orden' => 2,
    ]);
    $afiliado = ProfileStatus::create([
        'company_id' => $apiClient->company_id,
        'nombre' => 'Afiliado',
        'slug' => 'afiliado',
        'orden' => 1,
    ]);

    // El formulario de "Afiliados" apunta a un estado mas bajo que Asociado.
    $apiClient->form->update(['default_profile_status_id' => $afiliado->id]);

    $existente = Profile::create([
        'company_id' => $apiClient->company_id,
        'nombres' => 'Ya Asociado',
        'email' => 'yaasociado@email.com',
        'profile_status_id' => $asociado->id,
    ]);

    $this->postJson('/api/v1/leads', [
        'profile' => ['email' => 'yaasociado@email.com', 'nombre_completo' => 'Ya Asociado'],
    ], [
        'Authorization' => "Bearer {$plainKey}",
    ])->assertStatus(200);

    expect($existente->fresh()->profile_status_id)->toBe($asociado->id);
    expect(ProfileStatusHistory::where('profile_id', $existente->id)->count())->toBe(0);
});

test('asume CC cuando el formulario no manda document_type', function () {
    [, $plainKey] = createLeadApiClient();

    $this->postJson('/api/v1/leads', [
        'profile' => [
            'numero_documento' => '999888777',
            'nombre_completo' => 'Sin Tipo Documento',
        ],
    ], ['Authorization' => "Bearer {$plainKey}"])->assertStatus(201);

    $profile = Profile::where('numero_documento', '999888777')->firstOrFail();
    $cc = DocumentType::where('codigo', 'CC')->firstOrFail();

    expect($profile->document_type_id)->toBe($cc->id);
});

test('encuentra un perfil existente y responde 200 con status matched', function () {
    [$apiClient, $plainKey] = createLeadApiClient();

    $payload = [
        'profile' => [
            'document_type' => 'CC',
            'numero_documento' => '1082345678',
            'email' => 'cliente@email.com',
            'nombre_completo' => 'Juan Pérez',
        ],
    ];

    $this->postJson('/api/v1/leads', $payload, ['Authorization' => "Bearer {$plainKey}"])
        ->assertStatus(201);

    $response = $this->postJson('/api/v1/leads', $payload, ['Authorization' => "Bearer {$plainKey}"]);

    $response->assertStatus(200)->assertJsonPath('status', 'matched');

    expect(Profile::where('company_id', $apiClient->company_id)->count())->toBe(1);
});

test('detecta conflicto de dedup y responde 201 con status conflict', function () {
    [$apiClient, $plainKey] = createLeadApiClient();

    $this->postJson('/api/v1/leads', [
        'profile' => [
            'document_type' => 'CC',
            'numero_documento' => '1111111111',
            'email' => 'perfil-a@email.com',
        ],
    ], ['Authorization' => "Bearer {$plainKey}"])->assertStatus(201);

    $this->postJson('/api/v1/leads', [
        'profile' => [
            'email' => 'perfil-b@email.com',
            'numero_documento' => '2222222222',
            'document_type' => 'CC',
        ],
    ], ['Authorization' => "Bearer {$plainKey}"])->assertStatus(201);

    $response = $this->postJson('/api/v1/leads', [
        'profile' => [
            'document_type' => 'CC',
            'numero_documento' => '1111111111',
            'email' => 'perfil-b@email.com',
        ],
    ], ['Authorization' => "Bearer {$plainKey}"]);

    $response->assertStatus(201)
        ->assertJsonPath('status', 'conflict')
        ->assertJsonStructure(['status', 'profile_id', 'form_submission_id', 'merge_candidate_id']);

    expect(ProfileMergeCandidate::where('company_id', $apiClient->company_id)->count())->toBe(1);
});
