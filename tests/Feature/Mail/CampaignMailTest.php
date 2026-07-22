<?php

use App\Mail\CampaignMail;
use App\Models\Company;
use App\Models\EmailTemplate;
use App\Models\Profile;
use App\Models\ProfileStatus;

function campaignMailFixtures(): array
{
    $company = Company::create(['nombre' => 'ACME', 'slug' => 'acme']);

    $status = ProfileStatus::create([
        'company_id' => $company->id,
        'nombre' => 'No Afiliado',
        'slug' => 'no-afiliado',
        'is_default' => true,
    ]);

    $profile = Profile::create([
        'company_id' => $company->id,
        'nombres' => 'Ana',
        'apellidos' => 'Gómez',
        'email' => 'ana@test.com',
        'profile_status_id' => $status->id,
    ]);

    return [$company, $profile];
}

test('modo html crudo reemplaza variables por strtr y agrega el link de unsubscribe', function () {
    [$company, $profile] = campaignMailFixtures();

    $template = EmailTemplate::create([
        'company_id' => $company->id,
        'nombre' => 'Recordatorio',
        'asunto' => 'Hola {{nombre}}',
        'contenido' => '<p>Hola {{nombre}}, tu estado es {{estado}}</p>',
        'es_html_crudo' => true,
    ]);

    $html = (new CampaignMail($template, $profile))->render();

    expect($html)->toContain('Hola Ana Gómez, tu estado es No Afiliado');
    expect($html)->toContain('darte de baja');
});

test('editor visual resuelve merge tags via RichContentRenderer', function () {
    [$company, $profile] = campaignMailFixtures();

    $doc = [
        'type' => 'doc',
        'content' => [
            [
                'type' => 'paragraph',
                'content' => [
                    ['type' => 'text', 'text' => 'Hola '],
                    ['type' => 'mergeTag', 'attrs' => ['id' => 'nombre']],
                    ['type' => 'text', 'text' => ', tu estado es '],
                    ['type' => 'mergeTag', 'attrs' => ['id' => 'estado']],
                ],
            ],
        ],
    ];

    $template = EmailTemplate::create([
        'company_id' => $company->id,
        'nombre' => 'Recordatorio visual',
        'asunto' => 'Hola {{nombre}}',
        'contenido_json' => $doc,
        'es_html_crudo' => false,
    ]);

    $html = (new CampaignMail($template, $profile))->render();

    expect($html)->toContain('Ana Gómez');
    expect($html)->toContain('No Afiliado');
});

test('un nombre con caracteres especiales no inyecta html en modo crudo', function () {
    [$company, $profile] = campaignMailFixtures();
    $profile->update(['nombres' => '<script>alert(1)</script>']);

    $template = EmailTemplate::create([
        'company_id' => $company->id,
        'nombre' => 'Recordatorio',
        'asunto' => 'Hola {{nombre}}',
        'contenido' => '<p>Hola {{nombre}}</p>',
        'es_html_crudo' => true,
    ]);

    $html = (new CampaignMail($template, $profile))->render();

    expect($html)->not->toContain('<script>alert(1)</script>');
    expect($html)->toContain('&lt;script&gt;');
});
