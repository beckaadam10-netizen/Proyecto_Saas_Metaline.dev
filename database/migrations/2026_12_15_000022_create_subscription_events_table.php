<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Bandeja de salida hacia las aplicaciones SaaS (ver docs/integracion-saas.md).
     *
     * Se escribe en la misma transacción que el cambio que describe. Hoy
     * nada la envía. El resultado del envío nunca modifica la suscripción.
     */
    public function up(): void
    {
        Schema::create('subscription_events', function (Blueprint $table) {
            $table->id();
            // Clave de idempotencia: el receptor descarta los repetidos.
            $table->uuid()->unique();
            $table->foreignId('subscription_id')->constrained()->restrictOnDelete();
            // Orden dentro de la suscripción: permite ignorar avisos atrasados.
            $table->unsignedInteger('sequence');
            $table->string('type', 40);
            $table->json('payload');
            $table->string('status', 16);
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->dateTime('next_attempt_at')->nullable();
            $table->dateTime('delivered_at')->nullable();
            $table->string('last_error', 500)->nullable();
            $table->timestamps();

            $table->unique(['subscription_id', 'sequence']);
            $table->index(['status', 'next_attempt_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_events');
    }
};
