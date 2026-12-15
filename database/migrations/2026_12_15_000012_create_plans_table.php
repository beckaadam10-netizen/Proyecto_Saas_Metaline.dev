<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Planes comerciales de cada producto SaaS.
     *
     * Los precios están en plan_prices, las funcionalidades en plan_features
     * y los límites en plan_limits. Una suscripción guardará además una copia
     * de lo contratado (App\Support\PlanSnapshot), así que editar un plan no
     * altera los contratos anteriores.
     */
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            // Se asigna dentro de la misma transacción del alta: PLN-000001.
            $table->string('code', 20)->nullable()->unique();
            $table->foreignId('product_id')->constrained('saas_products')->restrictOnDelete();
            $table->string('name', 80);
            $table->string('description', 500)->nullable();
            $table->char('currency', 3);
            $table->string('status', 16);
            // Publicado u oculto: solo un plan activo puede estar publicado.
            $table->boolean('is_public')->default(false);
            $table->unsignedSmallInteger('position');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['product_id', 'position']);
            $table->index(['status', 'is_public']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plans');
    }
};
