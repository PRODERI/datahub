<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Parche para bases de datos que ya corrieron la versión vieja de
     * create_companies_table (antes de que esa migración se editara para
     * incluir estas columnas desde el inicio). En una instalación nueva,
     * create_companies_table ya las trae — aquí no hay nada que hacer, de
     * ahí los Schema::hasColumn/hasColumn de guarda.
     */
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            if (! Schema::hasColumn('companies', 'purchases_webhook_secret')) {
                $table->text('purchases_webhook_secret')->nullable()->after('slug');
            }

            if (! Schema::hasColumn('companies', 'purchases_webhook_rate_limit_per_minute')) {
                $table->unsignedInteger('purchases_webhook_rate_limit_per_minute')->default(60)->after('purchases_webhook_secret');
            }

            if (Schema::hasColumn('companies', 'epayco_p_cust_id_cliente')) {
                $table->dropColumn('epayco_p_cust_id_cliente');
            }

            if (Schema::hasColumn('companies', 'epayco_p_key')) {
                $table->dropColumn('epayco_p_key');
            }
        });
    }

    public function down(): void
    {
        // No-op deliberado: revertir dejaría bases nuevas y viejas en
        // estados distintos según si create_companies_table ya traía las
        // columnas o no. Si hace falta revertir, hacerlo a mano.
    }
};
