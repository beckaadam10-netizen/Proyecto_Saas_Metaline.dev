<?php

namespace Tests\Feature\Infrastructure;

use App\Enums\BackupFrequency;
use App\Enums\Role;
use App\Models\Backup;
use App\Models\BackupSchedule;
use App\Models\Client;
use App\Models\DatabaseInstance;
use App\Models\Installation;
use App\Models\SaasProduct;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Políticas, respaldos y restauraciones (Paso 10, entrega 6).
 */
class BackupTest extends TestCase
{
    use RefreshDatabase;

    private User $support;

    private DatabaseInstance $database;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-03-10 10:00:00');
        $this->support = User::factory()->role(Role::Support)->create();
        $this->actingAs($this->support);

        $this->post(route('infrastructure.installations.store'), [
            'kind' => 'saas', 'client_id' => Client::factory()->create()->id, 'product_id' => SaasProduct::factory()->create()->id, 'environment' => 'produccion', 'status' => 'pendiente',
        ])->assertSessionHasNoErrors();
        $this->post(route('infrastructure.databases.store'), ['name' => 'juridico', 'engine' => 'mariadb', 'installation_id' => Installation::query()->value('id')])->assertSessionHasNoErrors();
        $this->database = DatabaseInstance::query()->firstOrFail();
    }

    private function payload(array $overrides = []): array
    {
        return ['name' => 'Diario', 'type' => 'base_datos', 'target_kind' => 'base', 'target_id' => $this->database->id, 'storage' => 's3', 'location' => 'bucket/juridico', ...$overrides];
    }

    private function backup(array $overrides = []): Backup
    {
        $this->post(route('infrastructure.backups.store'), $this->payload(['scheduled_for' => '2026-03-10 09:00', ...$overrides]))->assertSessionHasNoErrors();

        return Backup::query()->latest('id')->firstOrFail();
    }

    private function schedule(array $overrides = []): BackupSchedule
    {
        $this->post(route('infrastructure.schedules.store'), $this->payload(['frequency' => 'diaria', 'next_run_on' => '2026-03-08', 'retention_days' => 7, ...$overrides]))->assertSessionHasNoErrors();

        return BackupSchedule::query()->latest('id')->firstOrFail();
    }

    private function completion(array $overrides = []): array
    {
        return [
            'started_at' => '2026-03-10 09:00', 'finished_at' => '2026-03-10 09:30', 'size' => '2', 'unit' => 'GB', 'storage' => 's3',
            'location' => 'bucket/juridico/10.sql.gz', 'verification' => 'Abrí el archivo y están todas las tablas', 'verified' => '1', ...$overrides,
        ];
    }

    private function completed(array $overrides = []): Backup
    {
        $backup = $this->backup($overrides);
        $this->post(route('infrastructure.backups.complete', $backup), $this->completion())->assertSessionHasNoErrors();

        return $backup->refresh();
    }

    public function test_only_the_technical_team_works_with_backups()
    {
        $backup = $this->backup();
        $schedule = $this->schedule();

        $this->actingAs(User::factory()->role(Role::Billing)->create());
        foreach ([route('infrastructure.backups.index'), route('infrastructure.backups.show', $backup), route('infrastructure.schedules.index')] as $url) {
            $this->get($url)->assertForbidden();
        }
        foreach (['start', 'complete', 'fail', 'cancel', 'restore'] as $action) {
            $this->post(route("infrastructure.backups.{$action}", $backup), [])->assertForbidden();
        }
        $this->post(route('infrastructure.backups.store'), [])->assertForbidden();
        $this->post(route('infrastructure.schedules.store'), [])->assertForbidden();
        $this->post(route('infrastructure.schedules.toggle', $schedule))->assertForbidden();
        $this->delete(route('infrastructure.backups.destroy', $backup))->assertForbidden();
    }

    public function test_the_target_resolves_its_installation()
    {
        $backup = $this->backup();
        $this->assertSame([$this->database->id, $this->database->installation_id, 'programado', 'RSP-000001'], [$backup->database_instance_id, $backup->installation_id, $backup->status->value, $backup->code]);

        $this->post(route('infrastructure.backups.store'), $this->payload(['scheduled_for' => '2026-03-10', 'target_id' => 999, 'type' => 'archivos', 'location' => 's3://clave:secreta@bucket']))
            ->assertSessionHasErrors(['target_id', 'type', 'location']);
        $this->post(route('infrastructure.backups.store'), $this->payload(['scheduled_for' => '2026-03-10', 'target_kind' => 'users']))->assertSessionHasErrors('target_kind');

        $this->get(route('infrastructure.installations.show', $this->database->installation_id))->assertInertia(fn (Assert $page) => $page->has('backups', 1));
        $this->assertFalse($this->database->canBeDeleted());
        $this->assertFalse($this->database->installation->canBeDeleted());
    }

    public function test_completed_means_someone_verified_the_copy()
    {
        $backup = $this->backup();
        $url = route('infrastructure.backups.complete', $backup);

        $this->post($url, $this->completion(['verified' => null, 'verification' => 'ok', 'size' => '0', 'location' => '']))->assertSessionHasErrors(['verified', 'verification', 'size', 'location']);
        $this->post($url, $this->completion(['finished_at' => '2026-03-10 11:00']))->assertSessionHasErrors('finished_at');
        $this->post($url, $this->completion(['started_at' => '2026-03-10 09:45']))->assertSessionHasErrors('started_at');
        $this->assertSame('programado', $backup->refresh()->status->value);

        $this->post(route('infrastructure.backups.start', $backup))->assertSessionHasNoErrors();
        $this->post($url, $this->completion())->assertSessionHasNoErrors();
        $backup->refresh();
        $this->assertSame(['completado', '2048.00', $this->support->id], [$backup->status->value, $backup->size_mb, $backup->verified_by]);

        // El resultado es definitivo.
        $this->post(route('infrastructure.backups.fail', $backup), ['finished_at' => '2026-03-10 09:50', 'reason' => 'x'])->assertSessionHasErrors('record');
        $this->delete(route('infrastructure.backups.destroy', $backup))->assertForbidden();

        $this->get(route('infrastructure.databases.show', $this->database))->assertInertia(fn (Assert $page) => $page->where('database.lastBackupAt', $backup->finished_at->toIso8601String()));
    }

    public function test_the_schedule_moves_only_with_a_verified_backup()
    {
        $schedule = $this->schedule();
        $this->get(route('infrastructure.backups.index'))->assertInertia(fn (Assert $page) => $page->where('overdueSchedules', 1));

        $failed = $this->backup(['backup_schedule_id' => $schedule->id, 'target_kind' => 'servidor', 'target_id' => 5]);
        $this->assertSame($this->database->id, $failed->database_instance_id);
        $this->post(route('infrastructure.backups.fail', $failed), ['finished_at' => '2026-03-10 09:10', 'reason' => 'Sin espacio'])->assertSessionHasNoErrors();
        $this->assertSame('2026-03-08', $schedule->refresh()->next_run_on->toDateString());
        $this->assertSame(1, Backup::query()->needsAttention()->count());

        $backup = $this->completed(['backup_schedule_id' => $schedule->id]);
        $this->assertSame(['2026-03-11', '2026-03-17'], [$schedule->refresh()->next_run_on->toDateString(), $backup->keep_until->toDateString()]);
        $this->assertSame([0, 0], [Backup::query()->needsAttention()->count(), BackupSchedule::query()->overdue()->count()]);

        $this->delete(route('infrastructure.schedules.destroy', $schedule))->assertForbidden();
        $this->travelTo('2026-03-20');
        $this->assertTrue($schedule->isOverdue());
        $this->post(route('infrastructure.schedules.toggle', $schedule));
        $this->assertSame(0, BackupSchedule::query()->overdue()->count());
        $this->get(route('infrastructure.schedules.index'))->assertInertia(fn (Assert $page) => $page->where('schedules.data.0.isActive', false)->where('schedules.data.0.backupsCount', 2));
    }

    public function test_monthly_dates_do_not_drift()
    {
        $next = BackupFrequency::Monthly->nextAfter(CarbonImmutable::parse('2026-01-31'), CarbonImmutable::parse('2026-03-01'));
        $this->assertSame('2026-03-31', $next->toDateString());
        $this->assertNull(BackupFrequency::Manual->nextAfter(today(), today()));
        $this->assertNull($this->schedule(['frequency' => 'manual'])->next_run_on);
        $this->post(route('infrastructure.schedules.store'), $this->payload(['frequency' => 'semanal']))->assertSessionHasErrors('next_run_on');
    }

    public function test_restores_need_a_verified_backup_destination_and_password()
    {
        $data = ['kind' => 'prueba', 'destination' => 'vps-pruebas / juridico_prueba', 'destination_confirmation' => 'vps-pruebas / juridico_prueba', 'reason' => 'Prueba mensual', 'password' => 'password'];

        $pending = $this->backup();
        $this->post(route('infrastructure.backups.restore', $pending), $data)->assertSessionHasErrors('record');

        $backup = $this->completed();
        $url = route('infrastructure.backups.restore', $backup);
        $this->post($url, [...$data, 'password' => 'otra', 'destination_confirmation' => 'producción'])->assertSessionHasErrors(['password', 'destination_confirmation']);
        $this->post($url, [...$data, 'kind' => 'real'])->assertForbidden();
        $this->post($url, $data)->assertSessionHasNoErrors();
        $this->post($url, $data)->assertSessionHasErrors('record');

        $restore = $backup->restores()->firstOrFail();
        $this->assertNull($restore->succeeded);
        $result = ['succeeded' => '1', 'performed_on' => '2026-03-10', 'outcome' => 'Entré y vi los datos'];
        $this->post(route('infrastructure.backups.restores.result', [$pending, $restore]), $result)->assertNotFound();
        $this->post(route('infrastructure.backups.restores.result', [$backup, $restore]), $result)->assertSessionHasNoErrors();
        $this->post(route('infrastructure.backups.restores.result', [$backup, $restore]), $result)->assertSessionHasErrors('record');

        $this->actingAs(User::factory()->role(Role::Admin)->create());
        $this->post($url, [...$data, 'kind' => 'real'])->assertSessionHasNoErrors();
        $real = $backup->restores()->latest('id')->firstOrFail();
        $this->actingAs($this->support);
        $this->post(route('infrastructure.backups.restores.result', [$backup, $real]), $result)->assertForbidden();

        $this->assertDatabaseHas('audit_logs', ['event' => 'restore_authorized', 'auditable_id' => $backup->id]);
        $this->get(route('infrastructure.backups.show', $backup))->assertInertia(fn (Assert $page) => $page
            ->component('infrastructure/backups/show')->has('backup.restores', 2)->where('can.test', false)->has('history', 5));
    }

    public function test_the_list_is_filtered()
    {
        $this->completed();
        $late = $this->backup(['name' => 'Semanal', 'type' => 'completo']);

        foreach ([['q' => 'RSP-000002'], ['tipo' => 'completo'], ['estado' => 'programado'], ['atencion' => '1']] as $query) {
            $this->get(route('infrastructure.backups.index', $query))->assertInertia(fn (Assert $page) => $page->has('backups.data', 1)->where('backups.data.0.id', $late->id));
        }

        $this->post(route('infrastructure.backups.cancel', $late), ['reason' => 'Ya no hace falta'])->assertSessionHasNoErrors();
        $this->get(route('infrastructure.backups.index'))->assertInertia(fn (Assert $page) => $page->where('attention', 0)->where('statusCounts.cancelado', 1));
    }
}
