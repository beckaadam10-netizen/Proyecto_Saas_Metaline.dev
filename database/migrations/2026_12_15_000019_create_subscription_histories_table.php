<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Versiones de lo contratado. Cada cambio de plan, precio o límites crea
     * una versión; las anteriores no se modifican. "terms" es la copia de
     * App\Support\PlanSnapshot en el momento del acuerdo.
     */
    public function up(): void
    {
        Schema::create('subscription_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('version');
            $table->string('change_type', 16);
            $table->string('status', 16);
            $table->foreignId('plan_id')->constrained()->restrictOnDelete();
            $table->foreignId('plan_price_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('billing_period', 16);
            $table->char('currency', 3);
            // Precio acordado; el de lista está en terms.price.
            $table->decimal('price', 12, 2);
            $table->string('price_reason', 255)->nullable();
            $table->json('terms');
            $table->string('reason', 500)->nullable();
            // Entrada en vigor; si está programada, es la fecha prevista.
            $table->date('effective_on')->nullable();
            $table->date('ended_on')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['subscription_id', 'version']);
            $table->index(['subscription_id', 'status']);
            $table->index(['status', 'effective_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_histories');
    }
};
