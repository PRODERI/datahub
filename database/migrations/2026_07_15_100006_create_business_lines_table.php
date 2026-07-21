<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Deliberadamente separado de lead_sources: el origen del lead
        // (por dónde entró) no siempre coincide con lo que termina comprando.
        Schema::create('business_lines', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained()->cascadeOnDelete();
            $table->string('nombre');
            $table->string('slug');
            // Estado que hereda automáticamente un producto nuevo creado por
            // el webhook de compras cuando su sku no existía aún en esta
            // línea de negocio (docs/06-purchases-webhook-contract.md
            // sección 7.3).
            $table->foreignUuid('default_triggers_status_id')->nullable()
                ->constrained('profile_statuses')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['company_id', 'slug']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('business_lines');
    }
};
