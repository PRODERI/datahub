<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Agrupa cada disparo de una campaña (un "run" = una ejecución
     * programada o manual). email_campaign_logs cuelga de aquí en vez de
     * colgar directo de email_campaigns, para que el Historial se pueda
     * ver como "se disparó tal día, X enviados, Y fallidos" en vez de
     * miles de filas sueltas por perfil.
     */
    public function up(): void
    {
        Schema::create('email_campaign_runs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('email_campaign_id')->constrained()->cascadeOnDelete();
            $table->string('trigger_type'); // App\Enums\TriggerType (Manual|Sistema)
            $table->unsignedInteger('total_profiles')->default(0);
            $table->unsignedInteger('sent_count')->default(0);
            $table->unsignedInteger('failed_count')->default(0);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->index('email_campaign_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_campaign_runs');
    }
};
