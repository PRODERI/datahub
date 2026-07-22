<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * `contenido` (string plano) sigue usándose solo en modo HTML crudo.
     * El editor visual (RichEditor con merge tags oficiales de Filament)
     * necesita guardar el documento Tiptap como JSON estructurado, no
     * como HTML plano — RichContentRenderer resuelve los merge tags
     * caminando ese árbol, no reemplazando texto. Ambos son nullable
     * porque cada plantilla usa uno solo según `es_html_crudo`.
     */
    public function up(): void
    {
        Schema::table('email_templates', function (Blueprint $table) {
            $table->longText('contenido_json')->nullable()->after('contenido');
            $table->longText('contenido')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('email_templates', function (Blueprint $table) {
            $table->dropColumn('contenido_json');
            $table->longText('contenido')->nullable(false)->change();
        });
    }
};
