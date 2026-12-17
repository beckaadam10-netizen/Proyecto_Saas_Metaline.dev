<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Métodos de pago configurables. De una cuenta bancaria solo se guarda
     * lo necesario para reconocerla: nunca el número completo.
     */
    public function up(): void
    {
        Schema::create('payment_methods', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->string('type', 16);
            $table->boolean('requires_reference')->default(false);
            $table->string('bank_name', 80)->nullable();
            $table->string('account_alias', 80)->nullable();
            $table->char('account_last4', 4)->nullable();
            $table->string('notes', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_methods');
    }
};
