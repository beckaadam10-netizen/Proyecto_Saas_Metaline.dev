<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cuentas por cobrar.
     *
     * Lo pagado, el saldo y el estado (pendiente, parcial, pagada, vencida)
     * no se guardan: se calculan desde los pagos confirmados, para que nunca
     * se contradigan.
     */
    public function up(): void
    {
        Schema::create('financial_obligations', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->nullable()->unique();
            $table->foreignId('client_id')->constrained()->restrictOnDelete();
            $table->string('service_type', 16);
            // Origen: suscripción hoy; proyecto o mantenimiento después.
            $table->nullableMorphs('source');
            // Evita generar dos veces la cuenta de un mismo período.
            $table->string('source_key', 120)->nullable()->unique();
            $table->string('concept', 150);
            $table->string('description', 500)->nullable();
            $table->char('currency', 3);
            $table->decimal('amount', 14, 2);
            $table->date('issued_on');
            $table->date('due_on');
            $table->dateTime('cancelled_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['client_id', 'currency']);
            $table->index(['cancelled_at', 'due_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('financial_obligations');
    }
};
