<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Base del módulo de Seguridad (Paso 11, entrega 1): cuentas que se pueden
 * desactivar y bitácora consultable por fecha y por responsable.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('deactivated_at')->nullable()->after('role');
        });

        Schema::table('audit_logs', function (Blueprint $table) {
            $table->index('created_at');
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::table('audit_logs', function (Blueprint $table) {
            // La clave foránea necesita un índice propio antes de quitar el compuesto.
            $table->index('user_id', 'audit_logs_user_id_foreign_index');
            $table->dropIndex(['user_id', 'created_at']);
            $table->dropIndex(['created_at']);
        });

        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('deactivated_at'));
    }
};
