<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Datos de la empresa que emite los documentos. Es una sola fila; los
     * datos fiscales quedan vacíos hasta que alguien los complete.
     */
    public function up(): void
    {
        Schema::create('billing_issuer', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('legal_name', 150)->nullable();
            $table->string('tax_id', 30)->nullable();
            $table->string('address', 200)->nullable();
            $table->string('city', 80)->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('email', 150)->nullable();
            $table->timestamps();
        });

        DB::table('billing_issuer')->insert(['name' => 'Metaline.dev', 'created_at' => now(), 'updated_at' => now()]);
    }

    public function down(): void
    {
        Schema::dropIfExists('billing_issuer');
    }
};
