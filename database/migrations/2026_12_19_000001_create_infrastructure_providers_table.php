<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Catálogo de proveedores de infraestructura (Paso 10). No guarda
 * credenciales: como mucho, una referencia a la cuenta.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('infrastructure_providers', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->nullable()->unique();
            $table->string('name', 80)->unique();
            $table->string('type', 16);
            // Adaptador de integración; "manual" mientras no haya conexión automática.
            $table->string('integration', 24)->default('manual');
            $table->string('website', 190)->nullable();
            $table->string('contact_name', 120)->nullable();
            $table->string('contact_email', 150)->nullable();
            $table->string('contact_phone', 40)->nullable();
            $table->string('account_reference', 120)->nullable();
            $table->text('services')->nullable();
            $table->char('currency', 3);
            $table->string('status', 12);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['status', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('infrastructure_providers');
    }
};
