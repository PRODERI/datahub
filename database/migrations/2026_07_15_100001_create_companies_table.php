<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('nombre');
            $table->string('slug')->unique();
            $table->boolean('is_active')->default(true);
            // Cifrado (no hash): HMAC_SHA256(cuerpo, secreto) necesita el
            // secreto en texto plano para recalcularse y verificar la firma
            // del webhook de compras — un hash de una sola vía no sirve
            // (docs/06-purchases-webhook-contract.md sección 3).
            $table->text('purchases_webhook_secret')->nullable();
            $table->unsignedInteger('purchases_webhook_rate_limit_per_minute')->default(60);
            $table->boolean('notify_new_leads')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('companies');
    }
};
