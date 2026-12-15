<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Clientes comerciales de Metaline.dev (empresas o personas).
     *
     * Importante: un cliente NO es un tenant SaaS. Los tenants, suscripciones,
     * pagos y sistemas independientes tendrán su propia tabla con client_id.
     *
     * El contacto y la dirección principales viven en client_contacts y
     * client_addresses (is_primary), no se duplican aquí.
     */
    public function up(): void
    {
        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            // Se asigna dentro de la misma transacción del alta: CLI-000001.
            $table->string('code', 20)->nullable()->unique();
            $table->string('type', 16)->index();
            $table->string('trade_name', 150)->index();
            $table->string('legal_name', 200)->nullable()->index();
            // País fiscal del NIT (ISO 3166-1 alfa-2).
            $table->char('tax_country', 2)->default('BO');
            $table->string('tax_id', 20)->nullable();
            $table->string('website')->nullable();
            $table->string('status', 16)->index();
            $table->string('source', 24)->nullable()->index();
            $table->date('registered_at');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            // La unicidad del NIT (por país, entre clientes no eliminados) se
            // valida en la aplicación; este índice acelera esa búsqueda.
            $table->index(['tax_country', 'tax_id']);
            $table->index(['status', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clients');
    }
};
