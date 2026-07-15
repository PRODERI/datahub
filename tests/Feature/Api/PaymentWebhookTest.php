<?php

use App\Enums\TriggerType;
use App\Jobs\ProcessPaymentWebhookJob;
use App\Models\BusinessLine;
use App\Models\Company;
use App\Models\PaymentWebhookLog;
use App\Models\Product;
use App\Models\Profile;
use App\Models\ProfileStatus;
use App\Services\ProfileStatusService;
use Illuminate\Support\Facades\Queue;

function epaycoCompany(): Company
{
    return Company::create([
        'nombre' => 'ACME',
        'slug' => 'acme',
        'epayco_p_cust_id_cliente' => '12345',
        'epayco_p_key' => 'test-p-key',
    ]);
}

function epaycoSignature(string $custId, string $pKey, string $refPayco, string $transactionId, string $amount, string $currency): string
{
    return hash('sha256', "{$custId}^{$pKey}^{$refPayco}^{$transactionId}^{$amount}^{$currency}");
}

test('rechaza el webhook con firma inválida con 401', function () {
    epaycoCompany();

    $this->postJson('/api/v1/payments/webhook/epayco', [
        'x_cust_id_cliente' => '12345',
        'x_ref_payco' => 'ref-1',
        'x_transaction_id' => 'tx-1',
        'x_amount' => '100000',
        'x_currency_code' => 'COP',
        'x_cod_transaction_state' => '1',
        'x_signature' => 'firma-invalida',
    ])->assertStatus(401);

    expect(PaymentWebhookLog::count())->toBe(0);
});

test('acepta un webhook válido, registra la compra y dispara el cambio de estado', function () {
    Queue::fake();

    $company = epaycoCompany();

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
    ]);

    $product = Product::create([
        'company_id' => $company->id,
        'business_line_id' => $businessLine->id,
        'triggers_status_id' => $statusAsociado->id,
        'nombre' => 'Membresía Anual',
    ]);

    $profile = Profile::create([
        'company_id' => $company->id,
        'email' => 'cliente@email.com',
        'nombres' => 'Juan',
    ]);

    $signature = epaycoSignature('12345', 'test-p-key', 'ref-2', 'tx-2', '150000', 'COP');

    $this->postJson('/api/v1/payments/webhook/epayco', [
        'x_cust_id_cliente' => '12345',
        'x_ref_payco' => 'ref-2',
        'x_transaction_id' => 'tx-2',
        'x_amount' => '150000',
        'x_currency_code' => 'COP',
        'x_cod_transaction_state' => '1',
        'x_customer_email' => 'cliente@email.com',
        'x_extra1' => (string) $product->id,
        'x_signature' => $signature,
    ])->assertStatus(200);

    $log = PaymentWebhookLog::where('idempotency_key', 'ref-2')->firstOrFail();

    Queue::assertPushed(ProcessPaymentWebhookJob::class, 1);

    $job = new ProcessPaymentWebhookJob($log);
    $job->handle(app(ProfileStatusService::class));

    $log->refresh();
    expect($log->processed)->toBeTrue();
    expect($log->profile_id)->toBe($profile->id);
    expect($profile->products()->where('product_id', $product->id)->exists())->toBeTrue();

    $profile->refresh();
    expect($profile->profile_status_id)->toBe($statusAsociado->id);
    expect($profile->statusHistory()->where('trigger_type', TriggerType::Webhook)->exists())->toBeTrue();
});

test('el mismo x_ref_payco no crea un segundo log ni despacha el job de nuevo', function () {
    Queue::fake();

    epaycoCompany();

    $signature = epaycoSignature('12345', 'test-p-key', 'ref-3', 'tx-3', '100000', 'COP');
    $payload = [
        'x_cust_id_cliente' => '12345',
        'x_ref_payco' => 'ref-3',
        'x_transaction_id' => 'tx-3',
        'x_amount' => '100000',
        'x_currency_code' => 'COP',
        'x_cod_transaction_state' => '1',
        'x_signature' => $signature,
    ];

    $this->postJson('/api/v1/payments/webhook/epayco', $payload)->assertStatus(200);
    $this->postJson('/api/v1/payments/webhook/epayco', $payload)->assertStatus(200);

    expect(PaymentWebhookLog::where('idempotency_key', 'ref-3')->count())->toBe(1);
    Queue::assertPushed(ProcessPaymentWebhookJob::class, 1);
});

test('si no encuentra el perfil, marca error sin lanzar excepción', function () {
    epaycoCompany();

    $signature = epaycoSignature('12345', 'test-p-key', 'ref-4', 'tx-4', '100000', 'COP');

    $this->postJson('/api/v1/payments/webhook/epayco', [
        'x_cust_id_cliente' => '12345',
        'x_ref_payco' => 'ref-4',
        'x_transaction_id' => 'tx-4',
        'x_amount' => '100000',
        'x_currency_code' => 'COP',
        'x_cod_transaction_state' => '1',
        'x_customer_email' => 'no-existe@email.com',
        'x_signature' => $signature,
    ])->assertStatus(200);

    $log = PaymentWebhookLog::where('idempotency_key', 'ref-4')->firstOrFail();

    $job = new ProcessPaymentWebhookJob($log);
    $job->handle(app(ProfileStatusService::class));

    $log->refresh();
    expect($log->processed)->toBeFalse();
    expect($log->error)->not->toBeNull();
});
