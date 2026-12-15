<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Detalles configurables de una funcionalidad dentro de un plan, por
     * ejemplo "Formatos": "PDF y Excel".
     */
    public function up(): void
    {
        Schema::create('plan_feature_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_feature_id')->constrained('plan_features')->cascadeOnDelete();
            $table->string('name', 80);
            $table->string('value', 160);
            $table->unsignedSmallInteger('position');
            $table->timestamps();

            $table->unique(['plan_feature_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plan_feature_values');
    }
};
