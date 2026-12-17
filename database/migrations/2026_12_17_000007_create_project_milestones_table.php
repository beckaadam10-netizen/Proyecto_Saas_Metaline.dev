<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Plan de cobros de un proyecto. Cada cobro genera, cuando corresponde,
     * una cuenta por cobrar en Pagos y facturación: aquí no se registra
     * dinero. El importe está en la moneda del proyecto.
     */
    public function up(): void
    {
        Schema::create('project_milestones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('custom_projects')->restrictOnDelete();
            $table->string('kind', 16);
            $table->string('name', 120);
            $table->decimal('amount', 14, 2);
            $table->date('due_on')->nullable();
            // Única: una cuenta corresponde a un solo cobro del plan.
            $table->foreignId('obligation_id')->nullable()->unique()->constrained('financial_obligations')->restrictOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_milestones');
    }
};
