<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Períodos de una suscripción: el primero es la activación y los demás,
     * renovaciones. Guarda el respaldo del pago registrado a mano; no es un
     * registro contable (eso corresponde al módulo de pagos).
     */
    public function up(): void
    {
        Schema::create('subscription_renewals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_id')->constrained()->restrictOnDelete();
            // Condiciones con las que se acordó este período.
            $table->foreignId('history_id')->constrained('subscription_histories')->restrictOnDelete();
            $table->unsignedSmallInteger('number');
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('billing_period', 16);
            $table->char('currency', 3);
            $table->decimal('amount', 12, 2);
            $table->string('backing', 16);
            $table->date('paid_on')->nullable();
            $table->string('payment_reference', 100)->nullable();
            $table->string('authorization_reason', 500)->nullable();
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            // Impide registrar dos veces el mismo período.
            $table->unique(['subscription_id', 'number']);
            $table->unique(['subscription_id', 'starts_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_renewals');
    }
};
