<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Operación de un proyecto: dónde está instalado, sus contratos de
     * mantenimiento y sus tickets de soporte. Nunca contraseñas ni claves.
     */
    public function up(): void
    {
        Schema::create('project_deployments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('custom_projects')->restrictOnDelete();
            $table->string('environment', 16);
            $table->string('version', 30)->nullable();
            $table->string('domain', 190)->nullable();
            // Como texto: se vincularán cuando exista Infraestructura.
            $table->string('server', 120)->nullable();
            $table->string('provider', 80)->nullable();
            $table->string('database_name', 80)->nullable();
            $table->date('deployed_on');
            $table->string('status', 16);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['project_id', 'environment', 'status']);
        });

        Schema::create('maintenance_contracts', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->nullable()->unique();
            $table->foreignId('project_id')->constrained('custom_projects')->restrictOnDelete();
            $table->foreignId('client_id')->constrained()->restrictOnDelete();
            $table->string('name', 150);
            $table->text('scope')->nullable();
            $table->text('conditions')->nullable();
            // Copia del último período acordado; el historial está en maintenance_terms.
            $table->date('term_starts_on');
            $table->date('ends_on');
            $table->string('billing_period', 16);
            $table->char('currency', 3);
            $table->decimal('price', 14, 2);
            $table->dateTime('cancelled_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['cancelled_at', 'ends_on']);
        });

        Schema::create('maintenance_terms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contract_id')->constrained('maintenance_contracts')->restrictOnDelete();
            $table->unsignedSmallInteger('number');
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('billing_period', 16);
            $table->decimal('price', 14, 2);
            $table->string('notes', 500)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['contract_id', 'number']);
            $table->unique(['contract_id', 'starts_on']);
        });

        Schema::create('support_tickets', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->nullable()->unique();
            $table->foreignId('project_id')->constrained('custom_projects')->restrictOnDelete();
            $table->string('title', 150);
            $table->text('description')->nullable();
            $table->string('category', 16);
            $table->string('priority', 10);
            $table->string('status', 20);
            $table->foreignId('responsible_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('reported_on');
            $table->text('solution')->nullable();
            $table->date('resolved_on')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'priority']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('support_tickets');
        Schema::dropIfExists('maintenance_terms');
        Schema::dropIfExists('maintenance_contracts');
        Schema::dropIfExists('project_deployments');
    }
};
