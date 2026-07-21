<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Parche para bases que ya corrieron la versión vieja de
     * create_business_lines_table (antes de que se editara para incluir
     * esta columna desde el inicio). En instalación nueva no hay nada que
     * hacer, de ahí el Schema::hasColumn de guarda.
     */
    public function up(): void
    {
        if (Schema::hasColumn('business_lines', 'default_triggers_status_id')) {
            return;
        }

        Schema::table('business_lines', function (Blueprint $table) {
            // Si un producto nuevo se auto-crea bajo esta línea (webhook de
            // compras) y no tiene su propio triggers_status_id, hereda este.
            $table->foreignUuid('default_triggers_status_id')->nullable()->after('nombre')->constrained('profile_statuses')->nullOnDelete();
        });
    }

    public function down(): void
    {
        // No-op deliberado, mismo motivo que en la migración de companies.
    }
};
