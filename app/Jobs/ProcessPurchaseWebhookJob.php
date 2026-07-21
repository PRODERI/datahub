<?php

namespace App\Jobs;

use App\Enums\ProfileMatchStatus;
use App\Enums\ProfileProductSource;
use App\Enums\TriggerType;
use App\Models\BusinessLine;
use App\Models\DocumentType;
use App\Models\PaymentWebhookLog;
use App\Models\Product;
use App\Notifications\ProductWithoutTrigger;
use App\Services\ProfileMatchingService;
use App\Services\ProfileStatusService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

class ProcessPurchaseWebhookJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public PaymentWebhookLog $log,
    ) {}

    /**
     * Flujo descrito en docs/06-purchases-webhook-contract.md sección 7.
     * Busca o crea el perfil vía ProfileMatchingService (nunca directo,
     * ver .claude/rules/laravel-domain-invariants.md) — un pago aprobado es
     * una fuente de datos de perfil tan válida como un lead de formulario.
     */
    public function handle(ProfileMatchingService $profileMatchingService, ProfileStatusService $profileStatusService): void
    {
        $payload = $this->log->payload;
        $cliente = $payload['cliente'] ?? [];
        $productoData = $payload['producto'] ?? [];

        $documentTypeId = DocumentType::resolveId($cliente['tipo_documento'] ?? 'CC');

        $result = $profileMatchingService->createOrMatch([
            'company_id' => $this->log->company_id,
            'document_type_id' => $documentTypeId,
            'numero_documento' => $cliente['numero_documento'] ?? null,
            'email' => $cliente['email'] ?? null,
        ], source: 'webhook');

        $profile = $result->profile;
        $product = $this->resolveProduct($productoData);

        $profile->products()->attach($product->id, [
            'fecha_adquisicion' => isset($payload['fecha_compra'])
                ? Carbon::parse($payload['fecha_compra'])->toDateString()
                : now()->toDateString(),
            'monto' => $payload['monto'] ?? null,
            'payment_reference' => $payload['referencia_pago'] ?? null,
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

        $this->log->update([
            'processed' => true,
            'profile_id' => $profile->id,
            'error' => $result->status === ProfileMatchStatus::Conflict
                ? "Conflicto de perfiles detectado (merge_candidate_id: {$result->mergeCandidate->id}); la compra se registró sobre el perfil encontrado por documento mientras se revisa manualmente."
                : null,
        ]);
    }

    /**
     * Busca el producto por sku dentro de la empresa. Si no existe, lo crea
     * (buscando o creando también la línea de negocio) y hereda el estado
     * que dispara configurado en esa línea; si la línea no tiene uno
     * configurado, el producto queda sin disparador y se avisa a los
     * admins por correo — una sola vez, en la creación.
     *
     * @param  array<string, mixed>  $productoData
     */
    protected function resolveProduct(array $productoData): Product
    {
        $product = Product::query()
            ->where('company_id', $this->log->company_id)
            ->where('sku', $productoData['codigo'])
            ->first();

        if ($product) {
            return $product;
        }

        $businessLine = BusinessLine::firstOrCreate(
            [
                'company_id' => $this->log->company_id,
                'slug' => Str::slug($productoData['linea_negocio']),
            ],
            [
                'nombre' => $productoData['linea_negocio'],
                'is_active' => true,
            ],
        );

        $product = Product::create([
            'company_id' => $this->log->company_id,
            'business_line_id' => $businessLine->id,
            'triggers_status_id' => $businessLine->default_triggers_status_id,
            'nombre' => $productoData['nombre'],
            'sku' => $productoData['codigo'],
            'is_active' => true,
        ]);

        if (blank($product->triggers_status_id)) {
            Notification::send($this->log->company->admins(), new ProductWithoutTrigger($product));
        }

        return $product;
    }
}
