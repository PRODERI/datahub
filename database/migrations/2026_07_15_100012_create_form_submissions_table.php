<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('form_submissions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('profile_id')->constrained('profiles')->cascadeOnDelete();
            $table->foreignUuid('form_id')->constrained('forms')->restrictOnDelete();
            // Campo oculto de los formularios de WordPress: identifica de qué
            // webinar/curso/campaña específica vino el submission cuando varias
            // páginas comparten el mismo form_id/api_key. Columna propia (no
            // solo dentro de raw_payload) porque marketing necesita filtrar/
            // reportar por esto.
            $table->string('procedencia')->nullable();
            $table->timestamp('submitted_at'); // fecha real del formulario; puede diferir de created_at
            // raw_payload guarda el body completo recibido (incluye custom_fields
            // no mapeados aún). Preserva datos aunque el esquema no los use hoy.
            $table->json('raw_payload')->nullable();
            $table->timestamps();

            $table->index('profile_id');
            $table->index('form_id');
            $table->index('procedencia');
            $table->index('submitted_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('form_submissions');
    }
};
