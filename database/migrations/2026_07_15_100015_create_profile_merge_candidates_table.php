<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Caso de conflicto: el documento de un submission coincide con
        // profile_id_a pero el email coincide con un profile_id_b distinto.
        // No se auto-resuelve -> se encola aquí para que un comercial decida
        // si son la misma persona (merge) o no (reject).
        Schema::create('profile_merge_candidates', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('profile_id_a')->constrained('profiles')->cascadeOnDelete();
            $table->foreignUuid('profile_id_b')->constrained('profiles')->cascadeOnDelete();
            $table->string('matched_by', 20); // documento | email
            $table->string('status', 20)->default('pending'); // pending | merged | rejected
            $table->foreignUuid('resolved_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUuid('kept_profile_id')->nullable()->constrained('profiles')->nullOnDelete();
            // Bitácora de qué filas se reasignaron al fusionar, por tabla:
            // {"form_submissions": [...], "profile_comments": [...], "profile_products": [...], "profile_status_history": [...]}
            $table->json('moved_records')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index('company_id');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profile_merge_candidates');
    }
};
