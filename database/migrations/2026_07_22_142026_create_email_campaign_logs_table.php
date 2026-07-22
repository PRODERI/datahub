<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('email_campaign_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('email_campaign_run_id')->constrained('email_campaign_runs')->cascadeOnDelete();
            // nullOnDelete (no cascade): conserva el historial de envíos
            // aunque el perfil se borre después, igual que payment_webhook_logs.
            $table->foreignUuid('profile_id')->nullable()->constrained('profiles')->nullOnDelete();
            $table->string('status'); // App\Enums\EmailCampaignLogStatus
            $table->text('error')->nullable();
            $table->timestamps();

            $table->index('email_campaign_run_id');
            $table->index('profile_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_campaign_logs');
    }
};
