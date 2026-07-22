<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('email_templates', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained()->cascadeOnDelete();
            $table->string('nombre');
            $table->string('asunto');
            // HTML plano generado por el RichEditor de Filament (sin adjuntos
            // embebidos en v1 — se renderiza en clientes de correo externos,
            // no en el navegador).
            $table->longText('contenido');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('company_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_templates');
    }
};
