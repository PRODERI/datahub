<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Permite escribir el contenido como HTML/CSS crudo (pegado tal cual,
     * ej. exportado de otra herramienta) en vez del editor visual —
     * ambos guardan en la misma columna `contenido`, esto solo indica
     * cuál de los dos campos del formulario debe mostrarse/usarse.
     */
    public function up(): void
    {
        Schema::table('email_templates', function (Blueprint $table) {
            $table->boolean('es_html_crudo')->default(false)->after('contenido');
        });
    }

    public function down(): void
    {
        Schema::table('email_templates', function (Blueprint $table) {
            $table->dropColumn('es_html_crudo');
        });
    }
};
