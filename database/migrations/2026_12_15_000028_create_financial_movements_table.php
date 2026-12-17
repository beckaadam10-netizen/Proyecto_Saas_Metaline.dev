<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Libro de entradas y salidas de dinero. Solo se agregan filas. Los
     * ingresos de cualquier período son la suma de sus importes.
     */
    public function up(): void
    {
        Schema::create('financial_movements', function (Blueprint $table) {
            $table->id();
            // "payment:5:in", "payment:5:void", "refund:3": cada hecho una vez.
            $table->string('movement_key', 40)->unique();
            $table->string('type', 16);
            $table->foreignId('client_id')->constrained()->restrictOnDelete();
            $table->foreignId('payment_id')->constrained()->restrictOnDelete();
            $table->foreignId('refund_id')->nullable()->constrained()->restrictOnDelete();
            $table->char('currency', 3);
            // Positivo si entra dinero, negativo si sale o se revierte.
            $table->decimal('amount', 14, 2);
            $table->date('occurred_on');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->nullable();

            $table->index(['currency', 'occurred_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('financial_movements');
    }
};
