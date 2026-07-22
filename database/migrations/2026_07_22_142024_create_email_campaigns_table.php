<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('email_campaigns', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained()->cascadeOnDelete();
            // No se puede borrar una plantilla o un estado mientras una
            // campaña activa les apunte.
            $table->foreignUuid('email_template_id')->constrained('email_templates')->restrictOnDelete();
            $table->foreignUuid('profile_status_id')->constrained('profile_statuses')->restrictOnDelete();
            $table->string('nombre');
            $table->string('frecuencia'); // App\Enums\EmailFrequency
            $table->unsignedTinyInteger('dia_semana')->nullable(); // 0-6, solo si frecuencia=semanal
            $table->unsignedTinyInteger('dia_mes')->nullable(); // 1-31, solo si frecuencia=mensual
            $table->time('hora');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('company_id');
            $table->index('is_active'); // el scheduler filtra por esto en cada tick
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_campaigns');
    }
};
