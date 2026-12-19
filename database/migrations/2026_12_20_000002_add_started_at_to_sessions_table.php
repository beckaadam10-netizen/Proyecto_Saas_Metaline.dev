<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Cuándo empezó cada sesión. La pone la base de datos al insertar la fila:
 * Laravel crea una fila nueva al iniciar sesión y después solo la actualiza,
 * así que no hace falta cambiar su mecanismo de sesiones.
 */
return new class extends Migration
{
    public function up(): void
    {
        // SQLite (pruebas) no admite agregar una columna con valor calculado.
        $calculated = DB::getDriverName() !== 'sqlite';

        Schema::table('sessions', function (Blueprint $table) use ($calculated) {
            $column = $table->unsignedInteger('started_at')->nullable();

            if ($calculated) {
                $column->default(DB::raw('(UNIX_TIMESTAMP())'));
            }
        });

        // De las que ya estaban abiertas no se sabe.
        DB::table('sessions')->update(['started_at' => null]);
    }

    public function down(): void
    {
        Schema::table('sessions', fn (Blueprint $table) => $table->dropColumn('started_at'));
    }
};
