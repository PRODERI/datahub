<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Rol de plataforma, distinto de admin/comercial (que son por
            // empresa vía Spatie teams) — puede crear y administrar
            // cualquier empresa. No se modela como rol de Spatie porque las
            // teams de Spatie están escopeadas por company_id; esto es
            // deliberadamente ortogonal a eso.
            $table->boolean('is_superadmin')->default(false)->after('password');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_superadmin');
        });
    }
};
