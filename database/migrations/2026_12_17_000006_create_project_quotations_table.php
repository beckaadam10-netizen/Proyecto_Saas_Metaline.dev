<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cotizaciones de sistemas a la medida. Las revisiones comparten número;
     * una cotización enviada no se modifica: se crea otra revisión.
     */
    public function up(): void
    {
        Schema::create('project_quotations', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('number');
            $table->unsignedSmallInteger('revision')->default(1);
            $table->foreignId('client_id')->constrained()->restrictOnDelete();
            $table->foreignId('project_id')->nullable()->constrained('custom_projects')->restrictOnDelete();
            $table->string('project_name', 150);
            $table->string('system_type', 20);
            $table->text('description')->nullable();
            $table->string('status', 16);
            $table->char('currency', 3);
            $table->decimal('subtotal', 14, 2);
            $table->decimal('discount', 14, 2)->default(0);
            $table->decimal('tax_rate', 5, 2)->default(0);
            $table->decimal('tax', 14, 2)->default(0);
            $table->decimal('total', 14, 2);
            $table->date('issued_on')->nullable();
            $table->date('valid_until');
            $table->text('terms')->nullable();
            $table->text('notes')->nullable();
            // Copia de los datos al enviarla.
            $table->json('issuer')->nullable();
            $table->json('recipient')->nullable();
            $table->date('decided_on')->nullable();
            $table->string('decision_note', 500)->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            // Solo se descartan borradores que nunca se enviaron.
            $table->softDeletes();

            $table->unique(['number', 'revision']);
            $table->index(['status', 'valid_until']);
        });

        Schema::create('project_quotation_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quotation_id')->constrained('project_quotations')->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->string('module', 100)->nullable();
            $table->string('description', 500);
            $table->decimal('quantity', 10, 2);
            $table->decimal('unit_price', 14, 2);
            $table->decimal('amount', 14, 2);
            $table->timestamps();

            $table->unique(['quotation_id', 'position']);
        });

        Schema::table('custom_projects', function (Blueprint $table) {
            // Única: una cotización no se convierte dos veces.
            $table->foreignId('source_quotation_id')->nullable()->after('client_id')
                ->unique()->constrained('project_quotations')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('custom_projects', function (Blueprint $table) {
            $table->dropForeign(['source_quotation_id']);
            $table->dropUnique(['source_quotation_id']);
            $table->dropColumn('source_quotation_id');
        });
        Schema::dropIfExists('project_quotation_items');
        Schema::dropIfExists('project_quotations');
    }
};
