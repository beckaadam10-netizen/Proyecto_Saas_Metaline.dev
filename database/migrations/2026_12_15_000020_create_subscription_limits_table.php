<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Límites que se aplican hoy a una suscripción.
     *
     * Una reducción se guarda en pending_value y no se aplica hasta que se
     * confirma que el consumo del cliente cabe: nunca se borran sus datos.
     */
    public function up(): void
    {
        Schema::create('subscription_limits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_id')->constrained()->restrictOnDelete();
            $table->string('key', 100);
            $table->string('name', 80);
            $table->string('value_type', 16);
            $table->string('unit', 40);
            $table->boolean('is_unlimited')->default(false);
            $table->decimal('value', 15, 2)->nullable();
            $table->decimal('pending_value', 15, 2)->nullable();
            $table->date('pending_since')->nullable();
            $table->unsignedSmallInteger('position');
            $table->timestamps();

            $table->unique(['subscription_id', 'key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_limits');
    }
};
