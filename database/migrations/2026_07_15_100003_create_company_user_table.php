<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Asume que la tabla `users` estándar de Laravel ya existe.
        // Un usuario puede pertenecer a varias empresas (ej: comercial que
        // trabaja en las 2). El rol dentro de cada empresa vive en Spatie
        // (teams escopeadas por company_id), no en este pivot.
        Schema::create('company_user', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['company_id', 'user_id']);
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_user');
    }
};
