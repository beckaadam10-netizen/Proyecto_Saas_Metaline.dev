<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Suscripciones: la contratación de un producto SaaS por un cliente.
     *
     * Plan, precio, moneda y período reflejan lo vigente; la copia completa
     * de lo contratado está en subscription_histories. No hay eliminación:
     * una suscripción que termina se cancela y conserva su historial.
     */
    public function up(): void
    {
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            // Identificador para las aplicaciones SaaS: no revela el id interno.
            $table->uuid()->unique();
            $table->string('code', 20)->nullable()->unique();
            $table->foreignId('client_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_id')->constrained('saas_products')->restrictOnDelete();
            $table->foreignId('plan_id')->constrained()->restrictOnDelete();

            // Empresa (tenant) que usará el producto. Puede no ser el cliente.
            $table->uuid('tenant_uuid')->unique();
            $table->string('tenant_name', 120);

            $table->string('status', 16);
            $table->string('billing_period', 16);
            $table->char('currency', 3);
            $table->decimal('price', 12, 2);

            $table->date('contracted_on');
            $table->date('starts_on')->nullable();
            // Día de referencia de los períodos: evita que un contrato del 31
            // se desplace al 28 después de febrero.
            $table->date('anchor_on')->nullable();
            $table->date('period_starts_on')->nullable();
            // Último día cubierto, incluido.
            $table->date('period_ends_on')->nullable();
            $table->unsignedTinyInteger('grace_days');
            $table->date('grace_ends_on')->nullable();

            $table->dateTime('suspended_at')->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->text('notes')->nullable();

            // Cliente + producto + empresa mientras no está cancelada; nulo
            // después. La base de datos impide así contratar dos veces.
            $table->string('live_key', 64)->nullable()->unique();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'period_ends_on']);
            $table->index(['status', 'grace_ends_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscriptions');
    }
};
