<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Versiones de un producto. Es un registro del catálogo: no despliega nada.
     * Sin released_at, la versión está en preparación.
     */
    public function up(): void
    {
        Schema::create('product_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('saas_products')->cascadeOnDelete();
            $table->string('number', 40);
            $table->date('released_at')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_current')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['product_id', 'number']);
            $table->index(['product_id', 'is_current']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_versions');
    }
};
