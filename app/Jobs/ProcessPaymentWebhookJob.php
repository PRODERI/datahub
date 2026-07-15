<?php

namespace App\Jobs;

use App\Enums\ProfileProductSource;
use App\Enums\TriggerType;
use App\Models\PaymentWebhookLog;
use App\Models\Product;
use App\Models\Profile;
use App\Services\ProfileStatusService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ProcessPaymentWebhookJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public PaymentWebhookLog $log,
    ) {}

    public function handle(ProfileStatusService $profileStatusService): void
    {
        $payload = $this->log->payload;

        if (($payload['x_cod_transaction_state'] ?? null) !== '1') {
            $this->log->update([
                'error' => 'Transacción no aceptada (x_cod_transaction_state != 1).',
                'processed' => true,
            ]);

            return;
        }

        $profile = Profile::query()
            ->where('company_id', $this->log->company_id)
            ->where(function ($query) use ($payload) {
                $query->orWhere('email', $payload['x_customer_email'] ?? null)
                    ->orWhere('numero_documento', $payload['x_customer_document'] ?? null);
            })
            ->first();

        if (! $profile) {
            $this->log->update([
                'error' => 'No se encontró un perfil para este pago.',
                'processed' => false,
            ]);

            return;
        }

        $productId = $payload['x_extra1'] ?? null;
        $product = $productId ? Product::find($productId) : null;

        if (! $product) {
            $this->log->update([
                'error' => 'x_extra1 no referencia un producto válido.',
                'processed' => false,
                'profile_id' => $profile->id,
            ]);

            return;
        }

        $profile->products()->attach($product->id, [
            'fecha_adquisicion' => now()->toDateString(),
            'monto' => $payload['x_amount'] ?? null,
            'payment_reference' => $this->log->idempotency_key,
            'source' => ProfileProductSource::Webhook,
        ]);

        if ($product->triggers_status_id) {
            $profileStatusService->change(
                profile: $profile,
                toStatusId: $product->triggers_status_id,
                trigger: TriggerType::Webhook,
                sourceReference: $this->log->idempotency_key,
            );
        }

        $this->log->update(['processed' => true, 'profile_id' => $profile->id]);
    }
}
