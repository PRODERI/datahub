<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_webhook_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained()->cascadeOnDelete();
            $table->string('provider', 30); // wompi | payu | epayco...
            $table->string('event_type')->nullable();
            // idempotency_key = event id que manda el proveedor. Evita procesar
            // el mismo evento 2 veces si el proveedor reintenta la entrega.
            $table->string('idempotency_key')->unique();
            $table->json('payload');
            $table->boolean('processed')->default(false);
            $table->foreignUuid('profile_id')->nullable()->constrained('profiles')->nullOnDelete(); // resuelto tras el matching
            $table->text('error')->nullable();
            $table->timestamps();

            $table->index('company_id');
            $table->index('processed');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_webhook_logs');
    }
};
