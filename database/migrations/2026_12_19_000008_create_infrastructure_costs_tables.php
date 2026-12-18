<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Costos de infraestructura (Paso 10, entrega 8): lo que se espera pagar y
 * lo que de verdad se pagó. Son gastos de Metaline, aparte de los cobros a
 * clientes. El costo mensual que estaba en la ficha del servidor pasa aquí.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('infrastructure_costs', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('category', 20);
            $table->foreignId('provider_id')->nullable()->constrained('infrastructure_providers')->restrictOnDelete();
            $table->foreignId('server_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('installation_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('saas_products')->restrictOnDelete();
            $table->string('cycle', 12);
            // Importe esperado por periodo. Lo pagado está en sus pagos.
            $table->decimal('amount', 12, 2);
            $table->string('currency', 3);
            $table->date('next_due_on')->nullable();
            // Día de cobro, para que un 31 no se corra al pasar por febrero.
            $table->unsignedTinyInteger('due_day')->nullable();
            $table->string('status', 12);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['status', 'next_due_on']);
        });

        Schema::create('infrastructure_cost_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('infrastructure_cost_id')->constrained()->restrictOnDelete();
            $table->decimal('amount', 12, 2);
            $table->string('currency', 3);
            $table->date('paid_on')->index();
            // Vencimiento que cubrió y el que dejó, para poder anularlo.
            $table->date('due_on')->nullable();
            $table->date('next_due_on')->nullable();
            $table->string('reference', 80)->nullable();
            $table->string('notes', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('voided_at')->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('void_reason', 255)->nullable();
            $table->timestamps();
        });

        foreach (DB::table('servers')->whereNotNull('monthly_cost')->orderBy('id')->get() as $server) {
            DB::table('infrastructure_costs')->insert([
                'name' => "Servidor {$server->name}",
                'category' => 'servidor',
                'provider_id' => $server->provider_id,
                'server_id' => $server->id,
                'cycle' => 'mensual',
                'amount' => $server->monthly_cost,
                'currency' => $server->currency ?? 'USD',
                // La renovación del servidor no es necesariamente su cobro mensual.
                'next_due_on' => null,
                'status' => $server->status === 'retirado' ? 'finalizado' : 'activo',
                'created_by' => $server->created_by,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        Schema::table('servers', fn (Blueprint $table) => $table->dropColumn(['monthly_cost', 'currency']));
    }

    public function down(): void
    {
        Schema::table('servers', function (Blueprint $table) {
            $table->decimal('monthly_cost', 12, 2)->nullable();
            $table->string('currency', 3)->nullable();
        });

        foreach (DB::table('infrastructure_costs')->whereNotNull('server_id')->where('cycle', 'mensual')->orderBy('id')->get() as $cost) {
            DB::table('servers')->where('id', $cost->server_id)->whereNull('monthly_cost')->update(['monthly_cost' => $cost->amount, 'currency' => $cost->currency]);
        }

        Schema::dropIfExists('infrastructure_cost_payments');
        Schema::dropIfExists('infrastructure_costs');
    }
};
