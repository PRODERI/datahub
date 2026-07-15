<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Asume que la tabla `users` estándar de Laravel ya existe.
        // Un usuario puede pertenecer a varias empresas (ej: comercial que trabaja en las 2).
        // 'role' se mantiene simple aquí; si más adelante necesitan permisos
        // más granulares, se puede migrar a spatie/laravel-permission con
        // su feature de "teams" escopeado por company_id sin romper este pivot.
        Schema::create('company_user', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->string('role', 30)->default('comercial'); // admin | comercial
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
