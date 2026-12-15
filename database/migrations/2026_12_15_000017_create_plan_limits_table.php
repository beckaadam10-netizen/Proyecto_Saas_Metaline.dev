<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cantidad de cada límite en cada plan. Sin fila, el límite está sin
     * definir; con is_unlimited, value es nulo.
     */
    public function up(): void
    {
        Schema::create('plan_limits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_id')->constrained('plans')->cascadeOnDelete();
            $table->foreignId('limit_id')->constrained('product_limits')->cascadeOnDelete();
            $table->boolean('is_unlimited')->default(false);
            $table->decimal('value', 15, 2)->nullable();
            $table->timestamps();

            $table->unique(['plan_id', 'limit_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plan_limits');
    }
};
