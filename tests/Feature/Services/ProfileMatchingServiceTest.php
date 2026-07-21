<?php

use App\Models\Company;
use App\Models\DocumentType;
use App\Models\Profile;
use App\Models\ProfileStatus;
use App\Services\ProfileMatchingService;

function profileMatchingFixtures(): array
{
    $company = Company::create(['nombre' => 'ACME', 'slug' => 'acme']);

    ProfileStatus::create([
        'company_id' => $company->id,
        'nombre' => 'No Afiliado',
        'slug' => 'no-afiliado',
        'is_default' => true,
    ]);

    DocumentType::firstOrCreate(['codigo' => 'CC'], ['nombre' => 'Cédula de Ciudadanía']);

    return [$company, DocumentType::resolveId('CC')];
}

test('un perfil nuevo normaliza nombres, apellidos, ciudad y pais a mayúscula inicial por palabra', function () {
    [$company, $cc] = profileMatchingFixtures();

    $result = app(ProfileMatchingService::class)->createOrMatch([
        'company_id' => $company->id,
        'document_type_id' => $cc,
        'numero_documento' => '123456',
        'nombres' => 'ANA MIRELLA MARTINEZ CUBIDES',
        'ciudad' => 'MANIZALES , CALDAS',
        'pais' => 'colombia',
    ], source: 'import');

    expect($result->profile->nombres)->toBe('Ana Mirella Martinez Cubides');
    expect($result->profile->ciudad)->toBe('Manizales , Caldas');
    expect($result->profile->pais)->toBe('Colombia');
});

test('el email se sigue guardando en minúscula, sin cambiar por el nuevo normalizado', function () {
    [$company, $cc] = profileMatchingFixtures();

    $result = app(ProfileMatchingService::class)->createOrMatch([
        'company_id' => $company->id,
        'document_type_id' => $cc,
        'numero_documento' => '123456',
        'email' => 'Nombre.Apellido@EMAIL.com',
        'nombres' => 'nombre en minuscula',
    ], source: 'import');

    expect($result->profile->email)->toBe('nombre.apellido@email.com');
    expect($result->profile->nombres)->toBe('Nombre En Minuscula');
});

test('al hacer match con un perfil existente, los campos vacíos se rellenan ya normalizados', function () {
    [$company, $cc] = profileMatchingFixtures();

    $existing = Profile::create([
        'company_id' => $company->id,
        'document_type_id' => $cc,
        'numero_documento' => '999',
        'profile_status_id' => ProfileStatus::forCompany($company->id)->first()->id,
    ]);

    $result = app(ProfileMatchingService::class)->createOrMatch([
        'company_id' => $company->id,
        'document_type_id' => $cc,
        'numero_documento' => '999',
        'ciudad' => 'BOGOTA',
        'pais' => 'COLOMBIA',
    ], source: 'import');

    expect($result->profile->id)->toBe($existing->id);
    expect($result->profile->ciudad)->toBe('Bogota');
    expect($result->profile->pais)->toBe('Colombia');
});
