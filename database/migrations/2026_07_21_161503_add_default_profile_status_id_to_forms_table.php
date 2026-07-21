<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('forms', function (Blueprint $table) {
            // Si viene vacío, un perfil nuevo creado desde este formulario
            // cae al estado por defecto de la empresa (comportamiento de
            // siempre). Configurable por admin en Catálogos → Formularios,
            // nunca decidido por lo que mande el sistema externo.
            $table->foreignUuid('default_profile_status_id')->nullable()->after('lead_source_id')->constrained('profile_statuses')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('forms', function (Blueprint $table) {
            $table->dropConstrainedForeignId('default_profile_status_id');
        });
    }
};
