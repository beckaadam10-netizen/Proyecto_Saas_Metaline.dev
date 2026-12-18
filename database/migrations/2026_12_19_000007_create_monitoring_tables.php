<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Revisiones de dominios, alertas y umbrales (Paso 10, entrega 7).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('domains', function (Blueprint $table) {
            $table->boolean('is_monitored')->default(true)->after('status');
        });

        // Una sola fila. Sin ella rigen los valores de MonitorSettings.
        Schema::create('monitor_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('checks_enabled');
            $table->unsignedTinyInteger('failures_to_alert');
            $table->unsignedSmallInteger('expiry_notice_days');
            $table->unsignedInteger('slow_ms')->nullable();
            $table->timestamps();
        });

        Schema::create('domain_checks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('domain_id')->constrained()->cascadeOnDelete();
            $table->dateTime('checked_at')->index();
            // Vacío: no se pudo revisar (por ejemplo, apunta a una red privada).
            $table->boolean('reachable')->nullable();
            $table->boolean('secure')->nullable();
            $table->unsignedSmallInteger('http_status')->nullable();
            $table->unsignedInteger('response_ms')->nullable();
            $table->string('problem', 24)->nullable();
            $table->date('certificate_expires_on')->nullable();
            $table->index(['domain_id', 'id']);
        });

        Schema::create('monitor_alerts', function (Blueprint $table) {
            $table->id();
            // Mientras está abierta impide repetirla; al resolverse se vacía.
            $table->string('open_key', 80)->nullable()->unique();
            $table->string('type', 32);
            $table->string('severity', 12);
            $table->morphs('subject');
            $table->string('title', 255);
            $table->string('detail', 500)->nullable();
            $table->dateTime('opened_at')->index();
            $table->dateTime('resolved_at')->nullable()->index();
            $table->dateTime('acknowledged_at')->nullable();
            $table->foreignId('acknowledged_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('acknowledgement', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('monitor_alerts');
        Schema::dropIfExists('domain_checks');
        Schema::dropIfExists('monitor_settings');
        Schema::table('domains', fn (Blueprint $table) => $table->dropColumn('is_monitored'));
    }
};
