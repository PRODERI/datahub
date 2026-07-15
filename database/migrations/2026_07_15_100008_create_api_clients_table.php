<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Un api_client queda ligado a exactamente un formulario (no a toda la
        // empresa): si una key se filtra o un formulario se da de baja, el
        // radio de impacto de revocarla es mínimo.
        //
        // No se pone unique() en form_id a nivel de BD para permitir rotación
        // de keys (crear una nueva mientras la anterior sigue activa antes de
        // desactivarla). La regla de "solo una key activa por formulario" se
        // valida a nivel de aplicación.
        Schema::create('api_clients', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('form_id')->constrained('forms')->cascadeOnDelete();
            $table->string('nombre');
            $table->string('api_key_hash', 64)->unique(); // sha256 del key; el key en claro nunca se persiste
            $table->timestamp('last_used_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('rate_limit_per_minute')->default(60);
            $table->timestamps();

            $table->index('company_id');
            $table->index('form_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('api_clients');
    }
};
