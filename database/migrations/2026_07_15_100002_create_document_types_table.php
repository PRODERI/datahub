<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Catálogo global (no por empresa): CC, CE, TI, Pasaporte, NIT...
        // Es universal a nivel país, no tiene sentido duplicarlo por empresa.
        Schema::create('document_types', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('codigo', 10)->unique(); // CC, CE, TI, PAS, NIT
            $table->string('nombre');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_types');
    }
};
