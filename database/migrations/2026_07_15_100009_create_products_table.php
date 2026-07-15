<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('business_line_id')->constrained('business_lines')->restrictOnDelete();
            // Si se compra este producto, cambia automáticamente el perfil a este
            // estado (ej: producto de línea "Membresías" -> triggers_status_id
            // apunta al estado "Asociado"). Configurable sin tocar código.
            $table->foreignUuid('triggers_status_id')->nullable()->constrained('profile_statuses')->nullOnDelete();
            $table->string('nombre');
            $table->string('sku')->nullable();
            $table->decimal('precio_referencia', 12, 2)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('company_id');
            $table->index('business_line_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
