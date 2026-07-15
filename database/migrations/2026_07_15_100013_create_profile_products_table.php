<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profile_products', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('profile_id')->constrained('profiles')->cascadeOnDelete();
            $table->foreignUuid('product_id')->constrained('products')->restrictOnDelete();
            $table->date('fecha_adquisicion');
            $table->decimal('monto', 12, 2)->nullable();
            $table->string('payment_reference')->nullable(); // id de transacción; cruce con payment_webhook_logs
            $table->string('source', 20)->default('manual'); // manual | webhook
            $table->foreignUuid('registered_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('profile_id');
            $table->index('product_id');
            $table->index('payment_reference');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profile_products');
    }
};
