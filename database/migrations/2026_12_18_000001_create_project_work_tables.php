<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Trabajo de un proyecto: requerimientos, etapas con sus tareas, y
     * entregables con sus versiones. Los archivos van en attachments.
     */
    public function up(): void
    {
        Schema::create('project_requirements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('custom_projects')->restrictOnDelete();
            $table->string('category', 16);
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->string('module', 100)->nullable();
            $table->string('priority', 10);
            $table->string('status', 16);
            $table->text('notes')->nullable();
            // Fecha en que el cliente lo aprobó tal como está escrito.
            $table->date('approved_on')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('project_stages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('custom_projects')->restrictOnDelete();
            $table->string('name', 80);
            $table->unsignedSmallInteger('position');
            $table->timestamps();

            $table->unique(['project_id', 'name']);
        });

        Schema::create('project_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('custom_projects')->restrictOnDelete();
            $table->foreignId('stage_id')->constrained('project_stages')->restrictOnDelete();
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->foreignId('responsible_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('priority', 10);
            $table->string('status', 16);
            $table->unsignedTinyInteger('progress')->default(0);
            $table->date('starts_on')->nullable();
            $table->date('due_on')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['project_id', 'status']);
        });

        Schema::create('project_deliverables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('custom_projects')->restrictOnDelete();
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['project_id', 'name']);
        });

        Schema::create('project_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('deliverable_id')->constrained('project_deliverables')->restrictOnDelete();
            $table->string('number', 30);
            $table->date('delivered_on');
            $table->text('documentation')->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 16);
            $table->date('decided_on')->nullable();
            $table->string('decision_note', 500)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['deliverable_id', 'number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_versions');
        Schema::dropIfExists('project_deliverables');
        Schema::dropIfExists('project_tasks');
        Schema::dropIfExists('project_stages');
        Schema::dropIfExists('project_requirements');
    }
};
