<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Instalaciones y su historial de despliegues (Paso 10, entrega 3).
 *
 * Reemplaza a project_deployments (Paso 8): cada proyecto, ambiente y
 * dominio pasa a ser una instalación, y cada registro anterior, un
 * despliegue de su historial. El servidor y el proveedor, que eran texto
 * libre, se conservan en las observaciones.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('installations', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->nullable()->unique();
            $table->foreignId('client_id')->constrained()->restrictOnDelete();
            $table->string('kind', 10);
            $table->foreignId('product_id')->nullable()->constrained('saas_products')->restrictOnDelete();
            $table->foreignId('subscription_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('project_id')->nullable()->constrained('custom_projects')->restrictOnDelete();
            $table->foreignId('server_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('environment', 16);
            $table->string('domain', 253)->nullable();
            $table->string('database_name', 64)->nullable();
            $table->string('version', 30)->nullable();
            $table->string('status', 16);
            $table->date('installed_on')->nullable();
            $table->date('last_deployed_on')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['server_id', 'status']);
            $table->index(['status', 'kind']);
            $table->index('domain');
        });

        Schema::create('installation_deployments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('installation_id')->constrained()->restrictOnDelete();
            $table->string('kind', 16);
            $table->string('version', 30)->nullable();
            $table->date('deployed_on');
            $table->string('result', 10);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['installation_id', 'deployed_on']);
        });

        $this->moveProjectDeployments();

        Schema::dropIfExists('project_deployments');
    }

    public function down(): void
    {
        // La tabla anterior vuelve vacía: los datos quedan en installations
        // hasta que se borre, para no perder nada al revertir.
        Schema::create('project_deployments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('custom_projects')->restrictOnDelete();
            $table->string('environment', 16);
            $table->string('version', 30)->nullable();
            $table->string('domain', 190)->nullable();
            $table->string('server', 120)->nullable();
            $table->string('provider', 80)->nullable();
            $table->string('database_name', 80)->nullable();
            $table->date('deployed_on');
            $table->string('status', 16);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['project_id', 'environment', 'status']);
        });

        Schema::dropIfExists('installation_deployments');
        Schema::dropIfExists('installations');
    }

    private function moveProjectDeployments(): void
    {
        if (! Schema::hasTable('project_deployments')) {
            return;
        }

        $clients = DB::table('custom_projects')->pluck('client_id', 'id');
        $groups = DB::table('project_deployments')->orderBy('deployed_on')->orderBy('id')->get()
            ->groupBy(fn ($row) => "{$row->project_id}|{$row->environment}|".mb_strtolower((string) $row->domain));

        $groups->each(function (Collection $rows) use ($clients) {
            $last = $rows->last();
            $working = $rows->where('status', '!=', 'fallido');
            $text = $rows->filter(fn ($row) => $row->server || $row->provider)->last();
            // El último dato conocido: un despliegue fallido no lo borra.
            $database = $rows->whereNotNull('database_name')->last()?->database_name;

            $id = DB::table('installations')->insertGetId([
                'client_id' => $clients[$last->project_id],
                'kind' => 'a_medida',
                'project_id' => $last->project_id,
                'environment' => $last->environment,
                'domain' => $last->domain,
                'database_name' => $database === null ? null : mb_substr($database, 0, 64),
                'version' => $working->last()?->version,
                'status' => match ($last->status) {
                    'activo' => 'activa',
                    'fallido' => 'error',
                    default => 'retirada',
                },
                'installed_on' => $rows->first()->deployed_on,
                'last_deployed_on' => $working->last()?->deployed_on,
                'notes' => collect([
                    $last->notes,
                    $text ? 'Antes registrado como texto: servidor '.($text->server ?? 'sin indicar').', proveedor '.($text->provider ?? 'sin indicar').'.' : null,
                ])->filter()->implode("\n\n") ?: null,
                'created_by' => $rows->first()->created_by,
                'created_at' => $rows->first()->created_at,
                'updated_at' => $last->updated_at,
            ]);
            DB::table('installations')->where('id', $id)->update(['code' => 'INS-'.str_pad((string) $id, 6, '0', STR_PAD_LEFT)]);

            foreach ($rows->values() as $index => $row) {
                DB::table('installation_deployments')->insert([
                    'installation_id' => $id,
                    'kind' => $index === 0 ? 'instalacion' : 'actualizacion',
                    'version' => $row->version,
                    'deployed_on' => $row->deployed_on,
                    'result' => $row->status === 'fallido' ? 'fallido' : 'exitoso',
                    'notes' => $row->notes,
                    'created_by' => $row->created_by,
                    'created_at' => $row->created_at,
                    'updated_at' => $row->updated_at,
                ]);
            }
        });
    }
};
