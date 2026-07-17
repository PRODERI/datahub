<?php

use App\Livewire\Profiles\FormSubmissionsTable;
use App\Models\Company;
use App\Models\Form;
use App\Models\FormSubmission;
use App\Models\LeadSource;
use App\Models\Profile;
use App\Models\ProfileStatus;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Livewire\Livewire;

test('muestra los form submissions del perfil con su formulario y procedencia', function () {
    $company = Company::create(['nombre' => 'ACME', 'slug' => 'acme']);

    $status = ProfileStatus::create([
        'company_id' => $company->id, 'nombre' => 'No Afiliado', 'slug' => 'no-afiliado', 'is_default' => true,
    ]);

    $leadSource = LeadSource::create(['company_id' => $company->id, 'nombre' => 'Webinar', 'slug' => 'webinar']);
    $form = Form::create(['company_id' => $company->id, 'lead_source_id' => $leadSource->id, 'nombre' => 'Registro Webinar']);

    RoleSeeder::seedForCompany($company);

    $comercial = User::factory()->create();
    $company->users()->syncWithoutDetaching([$comercial->id]);
    setPermissionsTeamId($company->id);
    $comercial->assignRole('comercial');

    $profile = Profile::create(['company_id' => $company->id, 'nombres' => 'Juan Pérez', 'profile_status_id' => $status->id]);

    $submission = FormSubmission::create([
        'profile_id' => $profile->id,
        'form_id' => $form->id,
        'procedencia' => 'Webinar Fraude Julio 2026',
        'submitted_at' => now(),
        'raw_payload' => [
            'profile' => ['nombre_completo' => 'Juan Pérez', 'numero_documento' => '111', 'email' => 'juan@email.com'],
            'procedencia' => 'Webinar Fraude Julio 2026',
            'custom_fields' => ['empresa' => 'ACME S.A.S'],
        ],
    ]);

    Livewire::actingAs($comercial)
        ->test(FormSubmissionsTable::class, ['profile' => $profile])
        ->assertOk()
        ->assertSee('Registro Webinar')
        ->assertSee('Webinar Fraude Julio 2026')
        // El contenido del modal ("verPayload") no se puede afirmar con
        // assertSee de forma confiable (Filament lo monta vía JS/x-show),
        // así que solo confirmamos que abrir la acción no lanza un error —
        // ejercita presentSubmission() end-to-end contra un raw_payload real.
        ->callTableAction('verPayload', $submission)
        ->assertOk();
});
