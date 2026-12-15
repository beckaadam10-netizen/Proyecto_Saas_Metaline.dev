<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Precios de un plan. Solo se insertan: al cambiar un precio se cierra el
     * vigente (valid_until) y se crea otro. Así se conserva cada importe
     * contratado y las suscripciones podrán referirse a su precio exacto.
     */
    public function up(): void
    {
        Schema::create('plan_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_id')->constrained('plans')->cascadeOnDelete();
            $table->string('billing_period', 16);
            $table->char('currency', 3);
            $table->decimal('amount', 12, 2);
            $table->dateTime('valid_from');
            // Nulo mientras es el precio vigente.
            $table->dateTime('valid_until')->nullable();
            $table->string('reason', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['plan_id', 'billing_period', 'valid_until']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plan_prices');
    }
};
