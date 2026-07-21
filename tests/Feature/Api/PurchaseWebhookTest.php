<?php

use App\Enums\TriggerType;
use App\Jobs\ProcessPurchaseWebhookJob;
use App\Models\BusinessLine;
use App\Models\Company;
use App\Models\DocumentType;
use App\Models\PaymentWebhookLog;
use App\Models\Product;
use App\Models\Profile;
use App\Models\ProfileStatus;
use App\Models\User;
use App\Notifications\ProductWithoutTrigger;
use App\Services\ProfileMatchingService;
use App\Services\ProfileStatusService;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Notification as NotificationFacade;
use Illuminate\Support\Facades\Queue;

function purchaseWebhookCompany(): Company
{
    DocumentType::firstOrCreate(['codigo' => 'CC'], ['nombre' => 'Cédula de Ciudadanía']);

    $company = Company::create(['nombre' => 'ACME', 'slug' => 'acme']);

    ProfileStatus::create([
        'company_id' => $company->id,
        'nombre' => 'No Afiliado',
        'slug' => 'no-afiliado',
        'is_default' => true,
    ]);

    $company->update(['purchases_webhook_secret' => 'test-secret']);

    return $company;
}

function purchaseWebhookSignature(Company $company, array $payload): string
{
    return 'sha256='.hash_hmac('sha256', json_encode($payload), $company->purchases_webhook_secret);
}

test('rechaza el webhook con firma inválida con 401', function () {
    $company = purchaseWebhookCompany();

    $payload = [
        'event_id' => 'evt-1',
        'cliente' => ['email' => 'cliente@email.com'],
        'producto' => ['codigo' => 'SKU-1', 'nombre' => 'Producto', 'linea_negocio' => 'Membresías'],
        'monto' => 100000,
    ];

    $this->postJson("/api/v1/companies/{$company->id}/purchases/webhook", $payload, [
        'X-Signature' => 'sha256=firma-invalida',
    ])->assertStatus(401);

    expect(PaymentWebhookLog::count())->toBe(0);
});

test('rechaza el webhook de una empresa sin secreto configurado con 401', function () {
    $company = Company::create(['nombre' => 'ACME', 'slug' => 'acme']);

    $payload = [
        'event_id' => 'evt-1',
        'cliente' => ['email' => 'cliente@email.com'],
        'producto' => ['codigo' => 'SKU-1', 'nombre' => 'Producto', 'linea_negocio' => 'Membresías'],
        'monto' => 100000,
    ];

    $this->postJson("/api/v1/companies/{$company->id}/purchases/webhook", $payload, [
        'X-Signature' => 'sha256='.hash_hmac('sha256', json_encode($payload), 'cualquier-cosa'),
    ])->assertStatus(401);
});

test('rechaza sin numero_documento ni email con 422', function () {
    $company = purchaseWebhookCompany();

    $payload = [
        'event_id' => 'evt-1',
        'cliente' => [],
        'producto' => ['codigo' => 'SKU-1', 'nombre' => 'Producto', 'linea_negocio' => 'Membresías'],
        'monto' => 100000,
    ];

    $this->postJson("/api/v1/companies/{$company->id}/purchases/webhook", $payload, [
        'X-Signature' => purchaseWebhookSignature($company, $payload),
    ])
        ->assertStatus(422)
        ->assertJsonPath('error.code', 'validation_error');
});

test('acepta un evento válido, registra la compra y dispara el cambio de estado', function () {
    Queue::fake();

    $company = purchaseWebhookCompany();

    $statusAsociado = ProfileStatus::create([
        'company_id' => $company->id,
        'nombre' => 'Asociado',
        'slug' => 'asociado',
        'is_default' => false,
    ]);

    $businessLine = BusinessLine::create([
        'company_id' => $company->id,
        'nombre' => 'Membresías',
        'slug' => 'membresias',
        'default_triggers_status_id' => $statusAsociado->id,
    ]);

    $profile = Profile::create([
        'company_id' => $company->id,
        'email' => 'cliente@email.com',
        'nombres' => 'Juan',
    ]);

    $payload = [
        'event_id' => 'evt-2',
        'cliente' => ['email' => 'cliente@email.com'],
        'producto' => ['codigo' => 'MEMB-ANUAL-2026', 'nombre' => 'Membresía Anual 2026', 'linea_negocio' => 'Membresías'],
        'monto' => 150000,
        'referencia_pago' => 'pay_abc123',
    ];

    $this->postJson("/api/v1/companies/{$company->id}/purchases/webhook", $payload, [
        'X-Signature' => purchaseWebhookSignature($company, $payload),
    ])->assertStatus(200)->assertJsonPath('status', 'received');

    $log = PaymentWebhookLog::where('idempotency_key', 'evt-2')->firstOrFail();
    Queue::assertPushed(ProcessPurchaseWebhookJob::class, 1);

    $job = new ProcessPurchaseWebhookJob($log);
    $job->handle(app(ProfileMatchingService::class), app(ProfileStatusService::class));

    $log->refresh();
    expect($log->processed)->toBeTrue();
    expect($log->profile_id)->toBe($profile->id);

    $product = Product::where('company_id', $company->id)->where('sku', 'MEMB-ANUAL-2026')->firstOrFail();
    expect($product->business_line_id)->toBe($businessLine->id);
    expect($product->triggers_status_id)->toBe($statusAsociado->id);
    expect($profile->products()->where('product_id', $product->id)->exists())->toBeTrue();

    $profile->refresh();
    expect($profile->profile_status_id)->toBe($statusAsociado->id);
    expect($profile->statusHistory()->where('trigger_type', TriggerType::Webhook)->exists())->toBeTrue();
});

test('el mismo event_id no crea un segundo log ni despacha el job de nuevo', function () {
    Queue::fake();

    $company = purchaseWebhookCompany();

    $payload = [
        'event_id' => 'evt-3',
        'cliente' => ['email' => 'cliente@email.com'],
        'producto' => ['codigo' => 'SKU-3', 'nombre' => 'Producto', 'linea_negocio' => 'Membresías'],
        'monto' => 100000,
    ];

    $headers = ['X-Signature' => purchaseWebhookSignature($company, $payload)];

    $this->postJson("/api/v1/companies/{$company->id}/purchases/webhook", $payload, $headers)->assertStatus(200);
    $this->postJson("/api/v1/companies/{$company->id}/purchases/webhook", $payload, $headers)->assertStatus(200);

    expect(PaymentWebhookLog::where('idempotency_key', 'evt-3')->count())->toBe(1);
    Queue::assertPushed(ProcessPurchaseWebhookJob::class, 1);
});

test('si no encuentra perfil, crea uno nuevo con los datos del cliente', function () {
    Queue::fake();

    $company = purchaseWebhookCompany();

    BusinessLine::create(['company_id' => $company->id, 'nombre' => 'Membresías', 'slug' => 'membresias']);

    $payload = [
        'event_id' => 'evt-4',
        'cliente' => ['tipo_documento' => 'CC', 'numero_documento' => '999888777', 'email' => 'nuevo@email.com'],
        'producto' => ['codigo' => 'SKU-4', 'nombre' => 'Producto', 'linea_negocio' => 'Membresías'],
        'monto' => 100000,
    ];

    $this->postJson("/api/v1/companies/{$company->id}/purchases/webhook", $payload, [
        'X-Signature' => purchaseWebhookSignature($company, $payload),
    ])->assertStatus(200);

    $log = PaymentWebhookLog::where('idempotency_key', 'evt-4')->firstOrFail();

    $job = new ProcessPurchaseWebhookJob($log);
    $job->handle(app(ProfileMatchingService::class), app(ProfileStatusService::class));

    $log->refresh();
    expect($log->processed)->toBeTrue();

    $profile = Profile::where('numero_documento', '999888777')->firstOrFail();
    expect($log->profile_id)->toBe($profile->id);
    expect($profile->products()->count())->toBe(1);
});

test('crea el producto y la línea de negocio automáticamente cuando el sku no existe, y avisa a los admins si no hay estado configurado', function () {
    NotificationFacade::fake();
    Queue::fake();

    $company = purchaseWebhookCompany();

    RoleSeeder::seedForCompany($company);

    $admin = User::factory()->create();
    $company->users()->syncWithoutDetaching([$admin->id]);
    setPermissionsTeamId($company->id);
    $admin->assignRole('admin');

    $profile = Profile::create(['company_id' => $company->id, 'email' => 'cliente@email.com']);

    $payload = [
        'event_id' => 'evt-5',
        'cliente' => ['email' => 'cliente@email.com'],
        'producto' => ['codigo' => 'SKU-NUEVO', 'nombre' => 'Curso Nuevo', 'linea_negocio' => 'Cursos'],
        'monto' => 50000,
    ];

    $this->postJson("/api/v1/companies/{$company->id}/purchases/webhook", $payload, [
        'X-Signature' => purchaseWebhookSignature($company, $payload),
    ])->assertStatus(200);

    $log = PaymentWebhookLog::where('idempotency_key', 'evt-5')->firstOrFail();

    $job = new ProcessPurchaseWebhookJob($log);
    $job->handle(app(ProfileMatchingService::class), app(ProfileStatusService::class));

    $businessLine = BusinessLine::where('company_id', $company->id)->where('slug', 'cursos')->firstOrFail();
    $product = Product::where('company_id', $company->id)->where('sku', 'SKU-NUEVO')->firstOrFail();
    expect($product->business_line_id)->toBe($businessLine->id);
    expect($product->triggers_status_id)->toBeNull();

    NotificationFacade::assertSentTo($admin, ProductWithoutTrigger::class);
});
