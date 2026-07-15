<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('profile_merge_candidates', function (Blueprint $table) {
            // Bitácora de qué filas se reasignaron al fusionar, por tabla:
            // {"form_submissions": [...], "profile_comments": [...], "profile_products": [...], "profile_status_history": [...]}
            $table->json('moved_records')->nullable()->after('kept_profile_id');
        });

        Schema::table('companies', function (Blueprint $table) {
            $table->boolean('notify_new_leads')->default(true)->after('epayco_p_key');
            $table->string('slack_webhook_url')->nullable()->after('notify_new_leads');
        });
    }

    public function down(): void
    {
        Schema::table('profile_merge_candidates', function (Blueprint $table) {
            $table->dropColumn('moved_records');
        });

        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn(['notify_new_leads', 'slack_webhook_url']);
        });
    }
};
