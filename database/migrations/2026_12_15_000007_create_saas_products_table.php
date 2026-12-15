<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Catálogo comercial de productos SaaS (multi-tenant).
     *
     * No describe despliegues ni sistemas a la medida: esos módulos tendrán
     * sus propias tablas. Planes, suscripciones y tenants usarán product_id.
     *
     * La versión actual y el dominio principal no se guardan aquí: se leen
     * de product_versions (is_current) y product_domains (is_primary).
     */
    public function up(): void
    {
        Schema::create('saas_products', function (Blueprint $table) {
            $table->id();
            // Se asigna dentro de la misma transacción del alta: PRD-000001.
            $table->string('code', 20)->nullable()->unique();
            $table->string('name', 120)->index();
            // Único también frente a productos eliminados (son recuperables).
            $table->string('slug', 140)->unique();
            $table->string('short_description', 200)->nullable();
            $table->text('description')->nullable();
            $table->foreignId('category_id')->nullable()->constrained('product_categories')->restrictOnDelete();
            $table->string('logo_path')->nullable();
            $table->string('status', 16)->index();
            $table->string('availability', 16)->index();
            $table->string('architecture', 24);
            $table->string('access_url')->nullable();
            $table->text('technical_notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saas_products');
    }
};
