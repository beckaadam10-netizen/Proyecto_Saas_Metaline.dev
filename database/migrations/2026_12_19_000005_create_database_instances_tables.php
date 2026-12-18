<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Inventario de bases de datos y su tamaño (Paso 10, entrega 5). Solo
 * metadatos: nunca usuarios, contraseñas ni cadenas de conexión.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('database_instances', function (Blueprint $table) {
            $table->id();
            $table->string('name', 64);
            $table->string('engine', 16);
            $table->string('version', 30)->nullable();
            $table->foreignId('client_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('installation_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('server_id')->nullable()->constrained()->restrictOnDelete();
            $table->date('created_on')->nullable();
            // Copia de la última medición, para listar sin recorrer el historial.
            $table->decimal('size_mb', 14, 2)->nullable();
            $table->date('size_measured_on')->nullable();
            $table->string('secret_reference', 150)->nullable();
            $table->string('status', 16)->index();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['server_id', 'name']);
        });

        Schema::create('database_sizes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('database_instance_id')->constrained()->restrictOnDelete();
            $table->date('measured_on');
            $table->decimal('size_mb', 14, 2);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['database_instance_id', 'measured_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('database_sizes');
        Schema::dropIfExists('database_instances');
    }
};
