<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Límites de uso que existen en cada producto (p. ej. Usuarios máximos).
     * Se definen una sola vez por producto; la cantidad está en plan_limits.
     * "key" es un identificador estable: no cambia aunque cambie el nombre.
     */
    public function up(): void
    {
        Schema::create('product_limits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('saas_products')->cascadeOnDelete();
            $table->string('key', 100);
            $table->string('name', 80);
            $table->string('description', 255)->nullable();
            $table->string('value_type', 16);
            $table->string('unit', 40);
            $table->boolean('allows_unlimited')->default(false);
            $table->unsignedSmallInteger('position');
            $table->timestamps();

            $table->unique(['product_id', 'key']);
            $table->index(['product_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_limits');
    }
};
