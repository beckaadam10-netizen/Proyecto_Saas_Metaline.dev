<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Inventario de servidores e incidencias (Paso 10, entrega 2). Ningún
 * acceso se guarda: como mucho, dónde está en el gestor de secretos.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('servers', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->nullable()->unique();
            $table->string('name', 80)->unique();
            $table->foreignId('provider_id')->nullable()->constrained('infrastructure_providers')->restrictOnDelete();
            $table->string('type', 16);
            $table->string('mode', 12);
            // Solo un servidor exclusivo tiene cliente.
            $table->foreignId('client_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('operating_system', 80)->nullable();
            $table->string('public_ip', 45)->nullable()->unique();
            $table->string('region', 60)->nullable();
            $table->string('location', 120)->nullable();
            $table->unsignedSmallInteger('cpu_cores')->nullable();
            $table->decimal('ram_gb', 8, 2)->nullable();
            $table->unsignedInteger('storage_gb')->nullable();
            $table->string('storage_type', 8)->nullable();
            $table->date('contracted_on')->nullable();
            $table->date('renews_on')->nullable();
            $table->decimal('monthly_cost', 12, 2)->nullable();
            $table->char('currency', 3)->nullable();
            $table->string('status', 16);
            $table->string('secret_reference', 150)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['status', 'mode']);
            $table->index('renews_on');
        });

        Schema::create('server_incidents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('server_id')->constrained()->restrictOnDelete();
            $table->string('title', 150);
            $table->text('description')->nullable();
            $table->string('severity', 10);
            $table->dateTime('occurred_at');
            $table->dateTime('resolved_at')->nullable();
            $table->text('resolution')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['server_id', 'resolved_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('server_incidents');
        Schema::dropIfExists('servers');
    }
};
