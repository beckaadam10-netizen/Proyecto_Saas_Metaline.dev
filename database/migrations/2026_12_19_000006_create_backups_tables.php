<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Políticas, respaldos y restauraciones (Paso 10, entrega 6). Es un registro:
 * el panel no hace copias, no las borra ni las restaura.
 */
return new class extends Migration
{
    public function up(): void
    {
        $target = function (Blueprint $table) {
            $table->foreignId('installation_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('database_instance_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('server_id')->nullable()->constrained()->restrictOnDelete();
        };

        Schema::create('backup_schedules', function (Blueprint $table) use ($target) {
            $table->id();
            $table->string('name', 120);
            $target($table);
            $table->string('type', 16);
            $table->string('frequency', 12);
            $table->date('next_run_on')->nullable();
            // Vacío: se conservan sin límite.
            $table->unsignedSmallInteger('retention_days')->nullable();
            $table->string('storage', 20);
            $table->string('location', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['is_active', 'next_run_on']);
        });

        Schema::create('backups', function (Blueprint $table) use ($target) {
            $table->id();
            $table->string('code', 20)->nullable()->unique();
            $table->foreignId('backup_schedule_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('name', 120);
            $target($table);
            $table->string('type', 16);
            $table->string('status', 16);
            $table->dateTime('scheduled_for');
            $table->dateTime('started_at')->nullable();
            $table->dateTime('finished_at')->nullable();
            $table->decimal('size_mb', 14, 2)->nullable();
            $table->string('storage', 20);
            $table->string('location', 255)->nullable();
            $table->string('failure_reason', 500)->nullable();
            // Sin verificación no hay respaldo completado.
            $table->string('verification', 500)->nullable();
            $table->dateTime('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->date('keep_until')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['status', 'scheduled_for']);
            $table->index(['database_instance_id', 'status', 'finished_at']);
        });

        Schema::create('backup_restores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('backup_id')->constrained()->restrictOnDelete();
            $table->string('kind', 12);
            $table->string('destination', 150);
            $table->string('reason', 500);
            $table->foreignId('authorized_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('authorized_at');
            // Vacío hasta que el equipo la haga y anote cómo salió.
            $table->boolean('succeeded')->nullable();
            $table->date('performed_on')->nullable();
            $table->string('outcome', 500)->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('backup_restores');
        Schema::dropIfExists('backups');
        Schema::dropIfExists('backup_schedules');
    }
};
