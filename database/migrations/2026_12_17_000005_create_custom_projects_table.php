<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Sistemas a la medida: un proyecto de software para un cliente. No usa
     * planes ni suscripciones.
     */
    public function up(): void
    {
        Schema::create('custom_projects', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->nullable()->unique();
            $table->foreignId('client_id')->constrained()->restrictOnDelete();
            $table->string('name', 150);
            $table->string('system_type', 20);
            $table->text('description')->nullable();
            $table->foreignId('responsible_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 20);
            $table->string('priority', 10);
            $table->date('requested_on');
            $table->date('starts_on')->nullable();
            $table->date('due_on')->nullable();
            $table->date('finished_on')->nullable();
            $table->decimal('budget', 14, 2)->nullable();
            $table->char('currency', 3);
            $table->text('notes')->nullable();
            $table->dateTime('archived_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'due_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('custom_projects');
    }
};
