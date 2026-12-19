<?php

use App\Enums\SecurityEventType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Gravedad y revisión de los eventos (Paso 11, entrega 5). La gravedad se
 * guarda porque depende de lo que estaba pasando en ese momento.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('security_events', function (Blueprint $table) {
            $table->string('level', 12)->default('informativo');
            // Qué elevó la gravedad por encima de la habitual de su tipo.
            $table->string('reason', 255)->nullable();
            $table->string('review', 12)->nullable();
            $table->string('review_note', 500)->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->index(['level', 'created_at']);
            $table->index(['review', 'created_at']);
        });

        // Los anteriores toman la gravedad de su tipo y no piden revisión.
        foreach (SecurityEventType::cases() as $type) {
            DB::table('security_events')->where('event', $type->value)->update(['level' => $type->level()->value]);
        }
    }

    public function down(): void
    {
        Schema::table('security_events', function (Blueprint $table) {
            $table->dropForeign(['reviewed_by']);
            $table->dropIndex(['level', 'created_at']);
            $table->dropIndex(['review', 'created_at']);
            $table->dropColumn(['level', 'reason', 'review', 'review_note', 'reviewed_at', 'reviewed_by']);
        });
    }
};
