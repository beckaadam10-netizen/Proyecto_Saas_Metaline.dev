<?php

use App\Models\SecuritySettings;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Parámetros de seguridad (Paso 11, entrega 8): una sola fila. Sin ella
 * rigen los valores iniciales de SecuritySettings, los que ya había.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('security_settings', function (Blueprint $table) {
            $table->id();

            foreach (array_keys(SecuritySettings::FIELDS) as $field) {
                $table->unsignedSmallInteger($field);
            }

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('security_settings');
    }
};
