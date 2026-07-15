<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Campo oculto de los formularios de WordPress: identifica de qué
        // webinar/curso/campaña específica vino el submission cuando varias
        // páginas comparten el mismo form_id/api_key. Se guarda como columna
        // propia (no solo dentro de raw_payload) porque marketing necesita
        // filtrar/reportar por esto — es el dato central de seguimiento de
        // "en qué formularios se ha registrado este perfil y cuándo".
        Schema::table('form_submissions', function (Blueprint $table) {
            $table->string('procedencia')->nullable()->after('form_id');
            $table->index('procedencia');
        });
    }

    public function down(): void
    {
        Schema::table('form_submissions', function (Blueprint $table) {
            $table->dropColumn('procedencia');
        });
    }
};
