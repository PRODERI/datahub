<?php

use App\Models\Company;
use App\Models\Profile;
use App\Models\ProfileStatus;
use Illuminate\Support\Facades\URL;

function unsubscribeFixtures(): Profile
{
    $company = Company::create(['nombre' => 'ACME', 'slug' => 'acme']);

    $status = ProfileStatus::create([
        'company_id' => $company->id,
        'nombre' => 'No Afiliado',
        'slug' => 'no-afiliado',
        'is_default' => true,
    ]);

    return Profile::create([
        'company_id' => $company->id,
        'nombres' => 'Juan',
        'email' => 'juan@test.com',
        'profile_status_id' => $status->id,
    ]);
}

test('una url firmada valida marca email_opt_out_at', function () {
    $profile = unsubscribeFixtures();

    $url = URL::signedRoute('email.unsubscribe', ['profile' => $profile->id]);

    $this->get($url)->assertOk();

    expect($profile->fresh()->email_opt_out_at)->not->toBeNull();
});

test('sin firma valida responde 403 y no marca opt-out', function () {
    $profile = unsubscribeFixtures();

    $this->get(route('email.unsubscribe', ['profile' => $profile->id]))
        ->assertForbidden();

    expect($profile->fresh()->email_opt_out_at)->toBeNull();
});

test('visitar la url dos veces es idempotente', function () {
    $profile = unsubscribeFixtures();

    $url = URL::signedRoute('email.unsubscribe', ['profile' => $profile->id]);

    $this->get($url)->assertOk();
    $firstOptOutAt = $profile->fresh()->email_opt_out_at;

    $this->get($url)->assertOk();
    $secondOptOutAt = $profile->fresh()->email_opt_out_at;

    expect($secondOptOutAt->equalTo($firstOptOutAt))->toBeTrue();
});
