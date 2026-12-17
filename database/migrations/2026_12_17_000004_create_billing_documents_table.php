<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Proformas y recibos que genera el sistema, y facturas emitidas fuera
     * de él que se registran aquí.
     *
     * Guarda una copia de los datos del emisor y del cliente: un documento
     * emitido no cambia aunque después cambien ellos.
     */
    public function up(): void
    {
        Schema::create('billing_documents', function (Blueprint $table) {
            $table->id();
            $table->string('type', 16);
            // Correlativo interno por tipo. No es una numeración fiscal.
            $table->unsignedInteger('number');
            $table->string('code', 20)->unique();
            $table->foreignId('client_id')->constrained()->restrictOnDelete();
            $table->foreignId('obligation_id')->nullable()->constrained('financial_obligations')->restrictOnDelete();
            $table->foreignId('payment_id')->nullable()->constrained()->restrictOnDelete();
            $table->json('issuer');
            $table->json('recipient');
            $table->string('concept', 150);
            $table->json('details');
            $table->string('notes', 500)->nullable();
            $table->char('currency', 3);
            $table->decimal('subtotal', 14, 2);
            $table->decimal('discount', 14, 2)->default(0);
            $table->decimal('tax', 14, 2)->default(0);
            $table->decimal('total', 14, 2);
            $table->date('issued_on');
            $table->date('due_on')->nullable();
            // Solo facturas: tal como figuran en la factura original.
            $table->string('fiscal_series', 20)->nullable();
            $table->string('fiscal_number', 40)->nullable();
            // Impide repetir una proforma, un recibo o una factura vigentes.
            $table->string('live_key', 100)->nullable()->unique();
            $table->dateTime('voided_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['type', 'number']);
            $table->index(['client_id', 'issued_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('billing_documents');
    }
};
