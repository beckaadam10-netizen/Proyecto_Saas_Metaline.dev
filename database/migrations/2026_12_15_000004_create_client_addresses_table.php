<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Direcciones de cada cliente (fiscal, oficina, sucursal...). Una es la principal.
     */
    public function up(): void
    {
        Schema::create('client_addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->string('type', 16);
            $table->char('country_code', 2)->default('BO');
            $table->string('department', 100)->nullable();
            $table->string('city', 100)->nullable();
            $table->string('line', 255);
            $table->string('reference', 255)->nullable();
            $table->boolean('is_primary')->default(false);
            $table->timestamps();

            $table->index(['client_id', 'is_primary']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client_addresses');
    }
};
