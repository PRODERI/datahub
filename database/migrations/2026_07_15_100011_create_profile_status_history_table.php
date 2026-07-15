<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profile_status_history', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('profile_id')->constrained('profiles')->cascadeOnDelete();
            $table->foreignUuid('from_status_id')->nullable()->constrained('profile_statuses')->nullOnDelete();
            // restrictOnDelete: un estado no se puede borrar si ya fue usado en
            // historial (forzar desactivarlo con is_active en vez de eliminarlo).
            $table->foreignUuid('to_status_id')->constrained('profile_statuses')->restrictOnDelete();
            $table->foreignUuid('changed_by_user_id')->nullable()->constrained('users')->nullOnDelete(); // null = automático (webhook/sistema)
            // trigger_type: manual | webhook | sistema
            // Se guarda como string (no enum de BD) para poder agregar nuevos
            // tipos de trigger sin migración; castear a PHP enum en el modelo.
            $table->string('trigger_type', 20);
            $table->string('source_reference')->nullable(); // ej: id de transacción de la pasarela de pago
            $table->text('note')->nullable();
            $table->timestamps();

            $table->index('profile_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profile_status_history');
    }
};
