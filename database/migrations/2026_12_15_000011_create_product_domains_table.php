<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Dominios asociados a un producto. Solo los registra: el DNS, los
     * certificados y los servidores pertenecen a Infraestructura.
     */
    public function up(): void
    {
        Schema::create('product_domains', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('saas_products')->cascadeOnDelete();
            $table->string('domain', 253)->unique();
            $table->string('environment', 16);
            $table->string('notes', 255)->nullable();
            $table->boolean('is_primary')->default(false);
            $table->timestamps();

            $table->index(['product_id', 'is_primary']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_domains');
    }
};
