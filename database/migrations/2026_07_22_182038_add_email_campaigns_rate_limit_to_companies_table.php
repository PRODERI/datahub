<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Default conservador (30/min) — enviar miles de correos de golpe sin
     * throttle arriesga que el proveedor SMTP (Mailjet) lo detecte como
     * envío anómalo y suspenda/limite la cuenta. Ajustable por empresa
     * según el plan real contratado con el proveedor.
     */
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->unsignedInteger('email_campaigns_rate_limit_per_minute')->default(30)->after('purchases_webhook_rate_limit_per_minute');
        });
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn('email_campaigns_rate_limit_per_minute');
        });
    }
};
