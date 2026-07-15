<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profiles', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained()->cascadeOnDelete();

            // Deduplicación: documento como criterio principal, email como
            // respaldo. Ambos son nullable a nivel de BD porque un lead puede
            // llegar sin documento (ej: solo dejó email en un formulario);
            // la validación de "al menos uno de los dos" vive en el
            // Form Request / LeadIngestionService, no en la BD.
            $table->foreignUuid('document_type_id')->nullable()->constrained('document_types')->nullOnDelete();
            $table->string('numero_documento', 30)->nullable(); // normalizado: solo dígitos
            $table->string('email')->nullable(); // normalizado: lowercase/trim
            $table->string('telefono', 30)->nullable(); // normalizado, nunca se usa como criterio de dedup

            $table->string('nombres')->nullable();
            $table->string('apellidos')->nullable();
            $table->string('ciudad')->nullable();
            $table->string('pais')->nullable();

            $table->foreignUuid('profile_status_id')->nullable()->constrained('profile_statuses')->nullOnDelete();
            $table->foreignUuid('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();
            $table->softDeletes();

            // MySQL permite múltiples NULL en un índice unique, así que esto
            // no bloquea perfiles sin documento; solo evita duplicar el mismo
            // documento dentro de la misma empresa.
            $table->unique(['company_id', 'document_type_id', 'numero_documento'], 'profiles_company_doc_unique');
            $table->index(['company_id', 'email']);
            $table->index(['company_id', 'telefono']);
            $table->index('deleted_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profiles');
    }
};
