<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Dominios, renovaciones y DNS registrado (Paso 10, entrega 4). El DNS es
 * solo un registro de la configuración: nada se aplica a un proveedor.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('domains', function (Blueprint $table) {
            $table->id();
            $table->string('name', 253)->unique();
            $table->string('kind', 12);
            // Un subdominio cuelga de un dominio registrado y hereda su vencimiento.
            $table->foreignId('parent_id')->nullable()->constrained('domains')->restrictOnDelete();
            $table->foreignId('client_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('installation_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('server_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('registrar_id')->nullable()->constrained('infrastructure_providers')->restrictOnDelete();
            $table->date('registered_on')->nullable();
            $table->date('expires_on')->nullable();
            $table->boolean('auto_renew')->default(false);
            $table->string('ssl_issuer', 80)->nullable();
            $table->date('ssl_expires_on')->nullable();
            $table->string('status', 16);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['status', 'expires_on']);
            $table->index('ssl_expires_on');
        });

        Schema::create('domain_renewals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('domain_id')->constrained()->restrictOnDelete();
            $table->date('renewed_on');
            $table->date('previous_expires_on')->nullable();
            $table->date('expires_on');
            $table->string('notes', 500)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('dns_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('domain_id')->constrained()->cascadeOnDelete();
            $table->string('type', 8);
            $table->string('host', 253);
            $table->string('value', 1000);
            $table->unsignedInteger('ttl')->nullable();
            $table->unsignedSmallInteger('priority')->nullable();
            $table->string('notes', 255)->nullable();
            $table->timestamps();
            $table->index(['domain_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dns_records');
        Schema::dropIfExists('domain_renewals');
        Schema::dropIfExists('domains');
    }
};
