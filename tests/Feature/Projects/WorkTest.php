<?php

namespace Tests\Feature\Projects;

use App\Enums\QuotationStatus;
use App\Enums\Role;
use App\Models\Attachment;
use App\Models\Client;
use App\Models\CustomProject;
use App\Models\ProjectDeliverable;
use App\Models\ProjectQuotation;
use App\Models\ProjectRequirement;
use App\Models\ProjectStage;
use App\Models\ProjectTask;
use App\Models\ProjectVersion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Requerimientos, tareas y entregables (Paso 8, entrega 4).
 */
class WorkTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $support;

    private Client $client;

    private CustomProject $project;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->travelTo('2026-03-10 10:00:00');
        $this->admin = User::factory()->role(Role::Admin)->create();
        $this->support = User::factory()->role(Role::Support)->create();
        $this->client = Client::factory()->create();
        $this->project = $this->project();
        $this->actingAs($this->support);
    }

    private function project(): CustomProject
    {
        $this->actingAs($this->admin)->post(route('projects.store'), [
            'client_id' => $this->client->id, 'name' => 'Ventas', 'system_type' => 'sistema_web', 'priority' => 'media',
            'requested_on' => '2026-03-01', 'currency' => 'BOB', 'budget' => '1000',
        ])->assertSessionHasNoErrors();

        return CustomProject::query()->latest('id')->firstOrFail();
    }

    private function requirement(array $overrides = []): array
    {
        return ['category' => 'funcional', 'name' => 'Registrar ventas', 'description' => 'Con cliente', 'priority' => 'media', 'status' => 'pendiente', ...$overrides];
    }

    private function task(array $overrides = []): array
    {
        return ['stage_id' => ProjectStage::query()->value('id'), 'name' => 'Formulario', 'priority' => 'media', 'status' => 'pendiente', 'progress' => 0, ...$overrides];
    }

    private function work(): array
    {
        return $this->get(route('projects.show', $this->project))->viewData('page')['props']['work'];
    }

    private function upload(string $name, string $content): UploadedFile
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'ent');
        file_put_contents($path, $content);

        return new UploadedFile($path, $name, null, null, true);
    }

    private function version(array $overrides = [])
    {
        if (! ProjectDeliverable::query()->exists()) {
            $this->post(route('projects.deliverables.store', $this->project), ['name' => 'Manual'])->assertSessionHasNoErrors();
        }

        return $this->post(route('projects.versions.store', [$this->project, ProjectDeliverable::query()->first()]), ['number' => '1.0', 'delivered_on' => '2026-03-09', ...$overrides]);
    }

    // ── Permisos ─────────────────────────────────────────────────────

    public function test_billing_only_reads_and_records_belong_to_their_project()
    {
        $this->post(route('projects.requirements.store', $this->project), $this->requirement())->assertSessionHasNoErrors();
        $this->post(route('projects.stages.defaults', $this->project))->assertSessionHasNoErrors();
        $this->post(route('projects.tasks.store', $this->project), $this->task())->assertSessionHasNoErrors();
        $this->version(['file' => $this->upload('m.pdf', "%PDF-1.4\n%%EOF")])->assertSessionHasNoErrors();
        [$requirement, $task, $version, $file] = [ProjectRequirement::sole(), ProjectTask::sole(), ProjectVersion::sole(), Attachment::sole()];

        $other = $this->project();
        $this->put(route('projects.requirements.update', [$other, $requirement]), $this->requirement())->assertNotFound();
        $this->put(route('projects.tasks.update', [$other, $task]), $this->task())->assertNotFound();
        $this->delete(route('projects.versions.destroy', [$other, $version]))->assertNotFound();
        $this->get(route('projects.files.show', [$other, $version, $file]))->assertNotFound();
        // Una etapa de otro proyecto tampoco sirve.
        $this->post(route('projects.tasks.store', $other), $this->task())->assertSessionHasErrors('stage_id');

        $this->actingAs(User::factory()->role(Role::Billing)->create());
        $this->get(route('projects.files.show', [$this->project, $version, $file]))->assertOk();
        $this->get(route('projects.show', $this->project))->assertInertia(fn (Assert $page) => $page
            ->where('can.tasks', false)->where('can.requirements', false)->where('can.deliverables', false)->has('work.requirements', 1));
        $this->post(route('projects.requirements.store', $this->project), $this->requirement())->assertForbidden();
        $this->post(route('projects.tasks.store', $this->project), $this->task())->assertForbidden();
        $this->patch(route('projects.tasks.finish', [$this->project, $task]))->assertForbidden();
        $this->post(route('projects.deliverables.store', $this->project), ['name' => 'X'])->assertForbidden();
        $this->delete(route('projects.files.destroy', [$this->project, $version, $file]))->assertForbidden();
    }

    // ── Requerimientos ───────────────────────────────────────────────

    public function test_changing_an_approved_requirement_withdraws_the_approval()
    {
        $this->post(route('projects.requirements.store', $this->project), $this->requirement(['approved_on' => '2026-03-11']))->assertSessionHasErrors('approved_on');
        $this->post(route('projects.requirements.store', $this->project), $this->requirement(['approved_on' => '2026-03-05']))->assertSessionHasNoErrors();
        $requirement = ProjectRequirement::sole();
        $update = fn (array $data) => $this->put(route('projects.requirements.update', [$this->project, $requirement]), $this->requirement($data))->assertSessionHasNoErrors();

        // El estado no afecta lo aprobado; el texto, sí.
        $update(['approved_on' => '2026-03-05', 'status' => 'en_proceso']);
        $this->assertNotNull($requirement->refresh()->approved_on);
        $update(['approved_on' => '2026-03-05', 'status' => 'en_proceso', 'description' => 'Con cliente y vendedor']);
        $this->assertNull($requirement->refresh()->approved_on);
        $update(['approved_on' => '2026-03-10', 'description' => 'Con cliente, vendedor y fecha']);
        $this->assertSame('2026-03-10', $requirement->refresh()->approved_on->toDateString());
    }

    public function test_requirements_are_brought_once_from_the_approved_quotation()
    {
        $import = fn () => $this->post(route('projects.requirements.import', $this->project));
        $import()->assertSessionHasErrors('record');

        $this->actingAs($this->admin)->post(route('projects.quotations.store'), [
            'client_id' => $this->client->id, 'project_id' => $this->project->id, 'project_name' => 'Ventas', 'system_type' => 'sistema_web', 'currency' => 'BOB', 'valid_until' => '2026-03-25',
            'items' => [['module' => 'Ventas', 'description' => 'Registro', 'quantity' => '1', 'unit_price' => '100'], ['description' => str_repeat('a', 200), 'quantity' => '1', 'unit_price' => '50']],
        ])->assertSessionHasNoErrors();
        ProjectQuotation::sole()->forceFill(['status' => QuotationStatus::Approved])->save();

        $this->actingAs($this->support);
        $this->assertSame(2, $this->work()['importable']);
        $import()->assertSessionHasNoErrors();
        $this->assertSame([['Ventas', 'Registro', null], [null, str_repeat('a', 147).'...', str_repeat('a', 200)]],
            ProjectRequirement::query()->orderBy('id')->get()->map(fn ($item) => [$item->module, $item->name, $item->description])->all());
        $import()->assertSessionHasErrors('record');
    }

    // ── Etapas y tareas ──────────────────────────────────────────────

    public function test_progress_is_the_real_average_of_the_tasks()
    {
        $this->post(route('projects.stages.defaults', $this->project))->assertSessionHasNoErrors();
        $this->post(route('projects.stages.defaults', $this->project))->assertSessionHasErrors('record');
        $this->assertSame([6, null], [count($this->work()['stages']), $this->work()['progress']]);

        $add = fn (array $data) => $this->post(route('projects.tasks.store', $this->project), $this->task($data));
        $add(['status' => 'en_curso', 'progress' => 50])->assertSessionHasNoErrors();
        $add(['status' => 'pendiente', 'progress' => 80])->assertSessionHasNoErrors(); // Pendiente siempre es 0.
        $add(['status' => 'cancelada', 'progress' => 90])->assertSessionHasNoErrors(); // No cuenta.
        $add(['status' => 'en_curso', 'progress' => 100])->assertSessionHasNoErrors(); // 100 solo al terminarla.
        $this->assertSame([50, 0, 90, 99], ProjectTask::query()->orderBy('id')->pluck('progress')->all());
        $this->assertSame([49, 49], [$this->work()['progress'], $this->work()['stages'][0]['progress']]);

        foreach (ProjectTask::query()->where('status', '!=', 'cancelada')->get() as $task) {
            $this->patch(route('projects.tasks.finish', [$this->project, $task]))->assertSessionHasNoErrors();
        }
        $this->assertSame(100, $this->work()['progress']);
        $this->get(route('projects.index'))->assertInertia(fn (Assert $page) => $page->where('projects.data.0.progress', 100));
    }

    public function test_tasks_and_stages_are_validated()
    {
        $this->post(route('projects.stages.store', $this->project), ['name' => 'Diseño'])->assertSessionHasNoErrors();
        $this->post(route('projects.stages.store', $this->project), ['name' => 'Diseño'])->assertSessionHasErrors('name');
        $this->post(route('projects.stages.store', $this->project), ['name' => 'Pruebas'])->assertSessionHasNoErrors();
        [$first, $second] = ProjectStage::query()->orderBy('position')->get()->all();

        $this->patch(route('projects.stages.move', [$this->project, $second]), ['direction' => 'arriba'])->assertSessionHasNoErrors();
        $this->patch(route('projects.stages.move', [$this->project, $second]), ['direction' => 'arriba'])->assertSessionHasNoErrors();
        $this->assertSame(['Pruebas', 'Diseño'], array_column($this->work()['stages'], 'name'));

        $add = fn (array $data) => $this->post(route('projects.tasks.store', $this->project), $this->task($data));
        $add(['name' => '', 'progress' => 101, 'responsible_id' => User::factory()->create(['role' => null])->id, 'starts_on' => '2026-03-10', 'due_on' => '2026-03-09'])
            ->assertSessionHasErrors(['name', 'progress', 'responsible_id', 'due_on']);
        $add(['due_on' => '2026-03-09', 'responsible_id' => $this->support->id])->assertSessionHasNoErrors();
        $this->assertTrue(collect($this->work()['stages'])->pluck('tasks')->flatten(1)->sole()['isLate']);

        $this->delete(route('projects.stages.destroy', [$this->project, $first]))->assertSessionHasErrors('record');
        $this->delete(route('projects.stages.destroy', [$this->project, $second]))->assertSessionHasNoErrors();
        $this->delete(route('projects.tasks.destroy', [$this->project, ProjectTask::sole()]))->assertSessionHasNoErrors();
        $this->assertNull($this->work()['progress']);
    }

    // ── Entregables ──────────────────────────────────────────────────

    public function test_versions_keep_their_files_once_the_client_answers()
    {
        $this->version(['file' => $this->upload('manual.pdf', "%PDF-1.4\n%%EOF")])->assertSessionHasNoErrors();
        $this->version()->assertSessionHasErrors('number');
        $this->assertCount(1, Storage::disk('local')->allFiles());
        $version = ProjectVersion::sole();
        $decide = fn (array $data) => $this->post(route('projects.versions.decide', [$this->project, $version]), ['decided_on' => '2026-03-10', ...$data]);

        $this->post(route('projects.files.store', [$this->project, $version]), ['file' => $this->upload('notas.txt', 'Texto simple')])->assertSessionHasNoErrors();
        $note = Attachment::query()->latest('id')->first();
        $this->get(route('projects.files.show', [$this->project, $version, $note]))->assertOk()->assertHeader('Content-Disposition', 'attachment; filename=notas.txt');
        $this->delete(route('projects.files.destroy', [$this->project, $version, $note]))->assertSessionHasNoErrors();

        $decide(['status' => 'rechazada'])->assertSessionHasErrors('note');
        $decide(['status' => 'aprobada', 'decided_on' => '2026-03-08'])->assertSessionHasErrors('decided_on');
        $decide(['status' => 'aprobada'])->assertSessionHasNoErrors();
        $decide(['status' => 'rechazada', 'note' => 'x'])->assertSessionHasErrors('record');

        $this->delete(route('projects.versions.destroy', [$this->project, $version]))->assertSessionHasErrors('record');
        $this->delete(route('projects.files.destroy', [$this->project, $version, Attachment::sole()]))->assertSessionHasErrors('record');
        $this->delete(route('projects.deliverables.destroy', [$this->project, ProjectDeliverable::sole()]))->assertSessionHasErrors('record');
        $this->post(route('projects.files.store', [$this->project, $version]), ['file' => $this->upload('x.pdf', "%PDF-1.4\n%%EOF")])->assertSessionHasErrors('record');
        $this->assertCount(1, Storage::disk('local')->allFiles());
    }

    public function test_a_version_registered_by_mistake_is_removed_with_its_files()
    {
        $this->version(['file' => $this->upload('m.pdf', "%PDF-1.4\n%%EOF")]);
        $this->delete(route('projects.versions.destroy', [$this->project, ProjectVersion::sole()]))->assertSessionHasNoErrors();
        $this->assertSame([0, 0, []], [ProjectVersion::count(), Attachment::withTrashed()->count(), Storage::disk('local')->allFiles()]);
        $this->delete(route('projects.deliverables.destroy', [$this->project, ProjectDeliverable::sole()]))->assertSessionHasNoErrors();
    }

    public function test_dangerous_files_are_rejected()
    {
        foreach (['a.html' => '<script>alert(1)</script>', 'a.php' => '<?php echo 1;', 'a.svg' => '<svg xmlns="http://www.w3.org/2000/svg"><script>1</script></svg>', 'a.pdf' => '<html><body>x</body></html>'] as $name => $content) {
            $this->version(['file' => $this->upload($name, $content)])->assertSessionHasErrors('file');
        }
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    // ── Cierre ───────────────────────────────────────────────────────

    public function test_a_cancelled_project_keeps_its_work_but_cannot_change()
    {
        $this->post(route('projects.requirements.store', $this->project), $this->requirement())->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->delete(route('projects.destroy', $this->project), ['password' => 'password'])->assertSessionHasErrors('record');
        $this->post(route('projects.status', $this->project), ['status' => 'cancelado', 'reason' => 'x']);

        $this->post(route('projects.requirements.store', $this->project), $this->requirement())->assertSessionHasErrors('record');
        $this->post(route('projects.deliverables.store', $this->project), ['name' => 'X'])->assertSessionHasErrors('record');
        $this->get(route('projects.show', $this->project))->assertInertia(fn (Assert $page) => $page->where('can.tasks', false)->has('work.requirements', 1));
    }

    public function test_the_project_page_does_not_repeat_queries()
    {
        $this->post(route('projects.stages.defaults', $this->project));
        $fill = function (int $times) {
            foreach (range(1, $times) as $ignored) {
                $this->post(route('projects.tasks.store', $this->project), $this->task(['responsible_id' => $this->support->id]))->assertSessionHasNoErrors();
                $this->version(['number' => uniqid(), 'file' => $this->upload('m.pdf', "%PDF-1.4\n%%EOF")])->assertSessionHasNoErrors();
            }
        };
        $count = function (): int {
            DB::enableQueryLog();
            DB::flushQueryLog();
            $this->get(route('projects.show', $this->project))->assertOk();

            return count(DB::getQueryLog());
        };
        $fill(1);
        $count();
        $before = $count();
        $fill(4);
        $this->assertSame($before, $count());
    }
}
