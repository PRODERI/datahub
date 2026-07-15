<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profile_comments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('profile_id')->constrained('profiles')->cascadeOnDelete();
            // restrictOnDelete a propósito: un usuario con comentarios no debe
            // poder borrarse en duro (desactivar cuenta, no eliminar), para no
            // perder la autoría de un comentario ya registrado.
            $table->foreignUuid('user_id')->constrained('users')->restrictOnDelete();
            $table->text('comment');
            $table->timestamps();

            $table->index('profile_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profile_comments');
    }
};
