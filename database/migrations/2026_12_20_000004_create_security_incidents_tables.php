<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Incidentes de seguridad y su seguimiento (Paso 11, entrega 6). Son aparte
 * de las incidencias de servidores, que pertenecen a Infraestructura.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('security_incidents', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->nullable()->unique();
            $table->string('title', 150);
            $table->text('description');
            $table->string('type', 24);
            $table->string('level', 12);
            $table->string('status', 16);
            $table->dateTime('detected_at');
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('resolved_at')->nullable();
            $table->dateTime('closed_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['status', 'level']);
        });

        // Seguimiento: solo se agrega.
        Schema::create('security_incident_updates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('security_incident_id')->constrained()->restrictOnDelete();
            $table->string('kind', 16);
            $table->string('summary', 255)->nullable();
            $table->text('body')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['security_incident_id', 'id']);
        });

        Schema::table('security_events', function (Blueprint $table) {
            $table->foreignId('security_incident_id')->nullable()->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('security_events', fn (Blueprint $table) => $table->dropConstrainedForeignId('security_incident_id'));
        Schema::dropIfExists('security_incident_updates');
        Schema::dropIfExists('security_incidents');
    }
};
