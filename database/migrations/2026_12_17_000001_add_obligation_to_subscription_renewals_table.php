<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cuenta por cobrar del período. Queda vacía si se autorizó una cortesía
     * o si el precio era cero.
     */
    public function up(): void
    {
        Schema::table('subscription_renewals', function (Blueprint $table) {
            // Única: una misma cuenta no respalda dos períodos.
            $table->foreignId('obligation_id')->nullable()->after('history_id')
                ->unique()->constrained('financial_obligations')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('subscription_renewals', function (Blueprint $table) {
            $table->dropForeign(['obligation_id']);
            $table->dropUnique(['obligation_id']);
            $table->dropColumn('obligation_id');
        });
    }
};
