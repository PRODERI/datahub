<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('forms', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained()->cascadeOnDelete();
            // restrictOnDelete: no se puede borrar un lead_source si tiene formularios
            // creados bajo él (forzar reasignar/desactivar primero).
            $table->foreignUuid('lead_source_id')->constrained('lead_sources')->restrictOnDelete();
            $table->string('nombre');
            $table->string('external_form_id')->nullable(); // id del formulario en WordPress u otro sistema origen
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('company_id');
            $table->index('lead_source_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('forms');
    }
};
