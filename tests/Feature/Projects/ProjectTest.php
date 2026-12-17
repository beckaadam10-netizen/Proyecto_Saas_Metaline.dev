<?php

namespace Tests\Feature\Projects;

use App\Enums\ClientStatus;
use App\Enums\ProjectStatus;
use App\Enums\Role;
use App\Models\Client;
use App\Models\CustomProject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Sistemas a la medida: proyectos (Paso 8, entrega 1).
 */
class ProjectTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Client $client;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-03-10 10:00:00');
        $this->admin = User::factory()->role(Role::Admin)->create(['name' => 'Ana']);
        $this->client = Client::factory()->create(['trade_name' => 'Estudio Vidal']);
        $this->actingAs($this->admin);
    }

    private function payload(array $overrides = []): array
    {
        return [
            'client_id' => $this->client->id, 'name' => 'Página web', 'system_type' => 'sitio_web', 'priority' => 'media',
            'requested_on' => '2026-03-01', 'due_on' => '2026-03-31', 'budget' => '', 'currency' => 'BOB', ...$overrides,
        ];
    }

    private function project(array $overrides = []): CustomProject
    {
        $this->post(route('projects.store'), $this->payload($overrides))->assertSessionHasNoErrors();

        return CustomProject::query()->latest('id')->firstOrFail();
    }

    private function moveTo(CustomProject $project, string $status, ?string $reason = null)
    {
        return $this->post(route('projects.status', $project), ['status' => $status, 'reason' => $reason]);
    }

    public function test_each_role_only_does_what_it_is_allowed_to()
    {
        $project = $this->project(['budget' => '750']);
        $this->put(route('projects.update', $project), $this->payload(['budget' => '900']))->assertSessionHasNoErrors();

        // Soporte ve el proyecto, pero ningún importe: ni en la ficha, ni en la lista, ni en el historial.
        foreach ([[Role::Support, null, 0], [Role::Billing, 900, 1]] as [$role, $budget, $changes]) {
            $this->actingAs(User::factory()->role($role)->create());
            $this->get(route('projects.show', $project))->assertInertia(fn (Assert $page) => $page
                ->where('project.budget', $budget)->has('history.0.changes', $changes)->where('can.update', false)->where('can.delete', false));
            $this->get(route('projects.index'))->assertInertia(fn (Assert $page) => $page->where('projects.data.0.budget', $budget));

            $this->get(route('projects.create'))->assertForbidden();
            $this->get(route('projects.edit', $project))->assertForbidden();
            $this->post(route('projects.store'), $this->payload())->assertForbidden();
            $this->put(route('projects.update', $project), $this->payload())->assertForbidden();
            foreach (['status', 'archive', 'restore'] as $action) {
                $this->post(route("projects.{$action}", $project))->assertForbidden();
            }
            $this->delete(route('projects.destroy', $project))->assertForbidden();
        }

        auth()->logout();
        $this->get(route('projects.index'))->assertRedirect(route('login'));
    }

    public function test_a_project_is_created_as_requested()
    {
        $project = $this->project(['responsible_id' => $this->admin->id]);

        $this->assertSame(['PRY-000001', ProjectStatus::Requested, $this->admin->id, null], [$project->code, $project->status, $project->responsible_id, $project->budget]);

        // El cliente no cambia al editar.
        $other = Client::factory()->create();
        $this->put(route('projects.update', $project), $this->payload(['client_id' => $other->id, 'name' => 'Otro nombre', 'responsible_id' => '']))->assertSessionHasNoErrors();
        $project->refresh();
        $this->assertSame([$this->client->id, 'Otro nombre'], [$project->client_id, $project->name]);
        $log = $project->auditLogs()->where('event', 'updated')->sole();
        $this->assertEquals([['name' => 'Página web', 'responsible' => 'Ana'], ['name' => 'Otro nombre', 'responsible' => null]], [$log->old_values, $log->new_values]);
    }

    public function test_data_is_validated()
    {
        $post = fn (array $data) => $this->post(route('projects.store'), $this->payload($data));
        $outsider = User::factory()->create(['role' => null]);

        $post(['name' => '', 'system_type' => 'x', 'priority' => 'x', 'requested_on' => '2026-03-11', 'budget' => '-1', 'responsible_id' => $outsider->id])
            ->assertSessionHasErrors(['name', 'system_type', 'priority', 'requested_on', 'budget', 'responsible_id']);
        $post(['starts_on' => '2026-02-01'])->assertSessionHasErrors('starts_on');
        $post(['starts_on' => '2026-03-20', 'due_on' => '2026-03-15'])->assertSessionHasErrors('due_on');
        $post(['client_id' => Client::factory()->status(ClientStatus::Inactive)->create()->id])->assertSessionHasErrors('client_id');
        $this->assertSame(0, CustomProject::count());

        $post(['client_id' => Client::factory()->prospect()->create()->id])->assertSessionHasNoErrors();
    }

    public function test_status_rules()
    {
        $project = $this->project();

        $this->moveTo($project, 'analisis')->assertSessionHasNoErrors();
        $this->moveTo($project, 'analisis')->assertSessionHasErrors('status');
        // Sin presupuesto no se aprueba ni se desarrolla.
        $this->moveTo($project, 'aprobado')->assertSessionHasErrors('status');
        $this->put(route('projects.update', $project), $this->payload(['budget' => '750']))->assertSessionHasNoErrors();
        $this->moveTo($project, 'desarrollo')->assertSessionHasNoErrors();
        $this->assertSame('2026-03-10', $project->refresh()->starts_on->toDateString());
        $this->put(route('projects.update', $project), $this->payload())->assertSessionHasErrors('budget');

        // Retroceder, reabrir y cancelar exigen motivo.
        $this->moveTo($project, 'analisis')->assertSessionHasErrors('reason');
        $this->moveTo($project, 'finalizado')->assertSessionHasNoErrors();
        $this->assertSame('2026-03-10', $project->refresh()->finished_on->toDateString());
        $this->moveTo($project, 'pruebas')->assertSessionHasErrors('reason');
        $this->moveTo($project, 'pruebas', 'Falta un ajuste')->assertSessionHasNoErrors();
        $this->assertNull($project->refresh()->finished_on);
        $this->moveTo($project, 'cancelado')->assertSessionHasErrors('reason');
        $this->moveTo($project, 'cancelado', 'El cliente desistió')->assertSessionHasNoErrors();
        $this->assertSame('Motivo: El cliente desistió', $project->auditLogs()->latest('id')->first()->description);
    }

    public function test_archiving_hides_a_closed_project_and_locks_it()
    {
        $project = $this->project();
        $this->post(route('projects.archive', $project))->assertSessionHasErrors('record');
        $this->moveTo($project, 'cancelado', 'x');
        $this->post(route('projects.archive', $project))->assertSessionHasNoErrors();

        $codes = fn (array $query) => array_column($this->get(route('projects.index', $query))->viewData('page')['props']['projects']['data'], 'code');
        $this->assertSame([[], ['PRY-000001']], [$codes([]), $codes(['ver' => 'archivados'])]);
        $this->moveTo($project, 'solicitado', 'x')->assertSessionHasErrors('record');
        $this->put(route('projects.update', $project), $this->payload())->assertSessionHasErrors('record');
        $this->get(route('projects.edit', $project))->assertRedirect(route('projects.show', $project));

        $this->post(route('projects.restore', $project))->assertSessionHasNoErrors();
        $this->assertSame(['PRY-000001'], $codes([]));
    }

    public function test_only_a_just_requested_project_can_be_deleted()
    {
        $project = $this->project();
        $this->client->forceFill(['status' => ClientStatus::Prospect])->save();
        $this->assertFalse($this->admin->can('delete', $this->client->fresh()));

        $this->delete(route('projects.destroy', $project), ['password' => 'mala'])->assertSessionHasErrors('password');
        $this->delete(route('projects.destroy', $project), ['password' => 'password'])->assertRedirect(route('projects.index'));
        $this->assertSoftDeleted($project);
        $this->get(route('projects.show', $project))->assertNotFound();

        $second = $this->project();
        $this->assertSame('PRY-000002', $second->code);
        $this->moveTo($second, 'analisis');
        $this->delete(route('projects.destroy', $second), ['password' => 'password'])->assertSessionHasErrors('record');
    }

    public function test_the_list_filters_and_summarizes()
    {
        $late = $this->project(['name' => 'Atrasado', 'due_on' => '2026-03-05', 'priority' => 'urgente', 'responsible_id' => $this->admin->id]);
        $this->project(['name' => 'A tiempo', 'due_on' => '2026-03-10']);
        $done = $this->project(['name' => 'Hecho', 'due_on' => '2026-03-02', 'budget' => '100']);
        $this->moveTo($done, 'finalizado');

        $names = fn (array $query) => collect($this->get(route('projects.index', $query))->viewData('page')['props']['projects']['data'])->pluck('name')->sort()->values()->all();
        $this->assertSame(['A tiempo', 'Atrasado', 'Hecho'], $names([]));
        $this->assertSame(['Atrasado'], $names(['ver' => 'atrasados']));
        $this->assertSame(['A tiempo', 'Atrasado'], $names(['ver' => 'activos']));
        $this->assertSame(['Atrasado'], $names(['q' => $late->code]));
        $this->assertSame(['Atrasado'], $names(['prioridad' => 'urgente', 'responsable' => $this->admin->id]));
        $this->assertSame(['Hecho'], $names(['estado' => 'finalizado', 'cliente' => $this->client->id]));
        $this->get(route('projects.index', ['ver' => 'x']))->assertRedirect(route('projects.index'));

        $this->get(route('projects.index'))->assertInertia(fn (Assert $page) => $page
            ->where('summary', ['total' => 3, 'open' => 2, 'late' => 1, 'finished' => 1, 'contracts' => 0, 'openTickets' => 0, 'pendingQuotations' => 0]));
        $this->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
            ->where('dashboard.stats.standalone_systems.value', 3)->where('dashboard.stats.standalone_systems.available', true));
        $this->get(route('clients.show', $this->client))->assertInertia(fn (Assert $page) => $page->has('projects', 3));
    }

    public function test_the_screens_do_not_run_n_plus_one_queries()
    {
        $count = function (string $url): int {
            DB::enableQueryLog();
            DB::flushQueryLog();
            $this->get($url)->assertOk();

            return count(DB::getQueryLog());
        };
        $urls = [route('projects.index'), route('clients.show', $this->client)];
        $this->project(['responsible_id' => $this->admin->id]);
        $count($urls[0]);
        $before = array_map($count, $urls);
        foreach (range(1, 4) as $n) {
            $this->project(['name' => "P{$n}", 'responsible_id' => $this->admin->id]);
        }

        $this->assertSame($before, array_map($count, $urls));
    }
}
