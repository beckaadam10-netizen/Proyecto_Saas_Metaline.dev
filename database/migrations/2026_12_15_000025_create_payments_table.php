<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pagos recibidos. Solo cuentan como dinero cobrado desde que se
     * confirman. Un pago confirmado no se edita: se anula o se reembolsa.
     */
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->nullable()->unique();
            $table->foreignId('client_id')->constrained()->restrictOnDelete();
            $table->foreignId('payment_method_id')->constrained()->restrictOnDelete();
            $table->string('service_type', 16);
            $table->string('concept', 150);
            $table->string('description', 500)->nullable();
            $table->char('currency', 3);
            $table->decimal('amount', 14, 2);
            $table->date('paid_on');
            $table->string('reference', 100)->nullable();
            // Método + referencia mientras el pago es válido; nulo si se
            // rechaza o anula. Impide registrar dos veces la misma operación.
            $table->string('reference_key', 64)->nullable()->unique();
            // Identifica el envío del formulario: un doble clic no duplica.
            $table->uuid('submission_id')->unique();
            $table->string('status', 24);
            $table->string('notes', 1000)->nullable();
            $table->foreignId('registered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('confirmed_at')->nullable();
            $table->timestamps();

            $table->index(['client_id', 'status']);
            $table->index(['status', 'paid_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
