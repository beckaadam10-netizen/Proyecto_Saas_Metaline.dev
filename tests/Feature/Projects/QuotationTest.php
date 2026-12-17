<?php

namespace Tests\Feature\Projects;

use App\Enums\ClientStatus;
use App\Enums\ProjectStatus;
use App\Enums\QuotationStatus;
use App\Enums\Role;
use App\Models\BillingIssuer;
use App\Models\Client;
use App\Models\CustomProject;
use App\Models\ProjectQuotation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use LogicException;
use Tests\TestCase;

/**
 * Cotizaciones de sistemas a la medida (Paso 8, entrega 2).
 */
class QuotationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $billing;

    private Client $client;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->travelTo('2026-03-10 10:00:00');
        $this->admin = User::factory()->role(Role::Admin)->create();
        $this->billing = User::factory()->role(Role::Billing)->create();
        $this->client = Client::factory()->create(['legal_name' => 'Vidal S.R.L.']);
        $this->actingAs($this->billing);
    }

    private function payload(array $overrides = []): array
    {
        return [
            'client_id' => $this->client->id, 'project_name' => 'Sistema de ventas', 'system_type' => 'sistema_web', 'currency' => 'BOB',
            'valid_until' => '2026-03-25', 'terms' => 'Mitad al inicio', 'items' => [
                ['module' => 'Ventas', 'description' => 'Registro de ventas', 'quantity' => '1', 'unit_price' => '1000'],
                ['module' => 'Ventas', 'description' => 'Horas de ajuste', 'quantity' => '2.5', 'unit_price' => '100.10'],
            ], ...$overrides,
        ];
    }

    private function quotation(array $overrides = []): ProjectQuotation
    {
        $this->post(route('projects.quotations.store'), $this->payload($overrides))->assertSessionHasNoErrors();

        return ProjectQuotation::query()->latest('id')->firstOrFail();
    }

    private function sent(array $overrides = []): ProjectQuotation
    {
        $quotation = $this->quotation($overrides);
        $this->post(route('projects.quotations.send', $quotation))->assertSessionHasNoErrors();

        return $quotation->refresh();
    }

    private function approve(ProjectQuotation $quotation, array $data = [])
    {
        return $this->actingAs($this->admin)->post(route('projects.quotations.approve', $quotation), ['decided_on' => '2026-03-10', ...$data]);
    }

    private function project(array $overrides = []): CustomProject
    {
        $this->actingAs($this->admin)->post(route('projects.store'), [
            'client_id' => $this->client->id, 'name' => 'Sistema de ventas', 'system_type' => 'sistema_web', 'priority' => 'media',
            'requested_on' => '2026-03-01', 'currency' => 'BOB', ...$overrides,
        ])->assertSessionHasNoErrors();

        return CustomProject::query()->latest('id')->firstOrFail();
    }

    public function test_each_role_only_does_what_it_is_allowed_to()
    {
        $quotation = $this->sent();

        // Facturación prepara y envía, pero no decide.
        foreach (['approve', 'reject', 'convert'] as $action) {
            $this->post(route("projects.quotations.{$action}", $quotation), [])->assertForbidden();
        }

        // Soporte no ve cotizaciones: son importes.
        $this->actingAs(User::factory()->role(Role::Support)->create());
        foreach (['index', 'create'] as $name) {
            $this->get(route("projects.quotations.{$name}"))->assertForbidden();
        }
        foreach (['show', 'edit', 'file'] as $name) {
            $this->get(route("projects.quotations.{$name}", $quotation))->assertForbidden();
        }
        $this->post(route('projects.quotations.store'), $this->payload())->assertForbidden();
        $this->get(route('projects.index'))->assertInertia(fn (Assert $page) => $page->where('summary.pendingQuotations', null));

        auth()->logout();
        $this->get(route('projects.quotations.file', $quotation))->assertRedirect(route('login'));
    }

    public function test_totals_are_calculated_on_the_server()
    {
        // 1000 + 250.25 = 1250.25; menos 50.25 = 1200; más 13 % = 1356.
        $quotation = $this->quotation(['discount' => '50.25', 'tax_rate' => '13', 'total' => '1', 'subtotal' => '1']);

        $this->assertSame(['COT-000001', QuotationStatus::Draft], [$quotation->reference(), $quotation->status]);
        $this->assertSame(['1250.25', '50.25', '156.00', '1356.00'], [$quotation->subtotal, $quotation->discount, $quotation->tax, $quotation->total]);
        $this->assertSame(['1000.00', '250.25'], $quotation->items->pluck('amount')->all());

        $this->put(route('projects.quotations.update', $quotation), $this->payload(['items' => [['description' => 'Todo', 'quantity' => '1', 'unit_price' => '900']]]))->assertSessionHasNoErrors();
        $this->assertSame(['900.00', 1], [$quotation->refresh()->total, $quotation->items()->count()]);
    }

    public function test_data_is_validated()
    {
        $post = fn (array $data) => $this->post(route('projects.quotations.store'), $this->payload($data));
        $line = ['description' => 'X', 'quantity' => '1', 'unit_price' => '10'];

        $post(['project_name' => '', 'valid_until' => '2026-03-09', 'tax_rate' => '101', 'items' => []])->assertSessionHasErrors(['project_name', 'valid_until', 'tax_rate', 'items']);
        $post(['items' => [[...$line, 'quantity' => '0', 'description' => '', 'unit_price' => '-1']]])->assertSessionHasErrors(['items.0.quantity', 'items.0.description', 'items.0.unit_price']);
        $post(['items' => [$line], 'discount' => '11'])->assertSessionHasErrors('discount');
        $post(['items' => [$line], 'discount' => '10'])->assertSessionHasErrors('items');
        $post(['client_id' => Client::factory()->status(ClientStatus::Suspended)->create()->id])->assertSessionHasErrors('client_id');
        $post(['client_id' => Client::factory()->create()->id, 'project_id' => $this->project()->id]);
        $this->actingAs($this->billing)->post(route('projects.quotations.store'), $this->payload(['client_id' => Client::factory()->create()->id, 'project_id' => CustomProject::sole()->id]))->assertSessionHasErrors('project_id');
        $this->assertSame(0, ProjectQuotation::count());
    }

    public function test_sending_freezes_the_content_and_stores_the_pdf()
    {
        $quotation = $this->quotation();
        $preview = $this->get(route('projects.quotations.file', $quotation))->assertOk();
        $this->assertStringStartsWith('%PDF-', $preview->getContent());
        $this->assertSame([], Storage::disk('local')->allFiles());

        $this->post(route('projects.quotations.send', $quotation))->assertSessionHasNoErrors();
        $this->post(route('projects.quotations.send', $quotation))->assertSessionHasErrors('record');
        $quotation->refresh();
        $this->assertSame([QuotationStatus::Sent, '2026-03-10', 'COT-000001.pdf'], [$quotation->status, $quotation->issued_on->toDateString(), $quotation->file->original_name]);
        $this->assertCount(1, Storage::disk('local')->allFiles());

        // Lo enviado no cambia aunque cambien los datos del cliente o de la empresa.
        $bytes = Storage::disk('local')->get($quotation->file->path);
        $this->client->forceFill(['legal_name' => 'Otra S.A.'])->save();
        BillingIssuer::current()->update(['name' => 'Otra']);
        $this->assertSame($bytes, $this->get(route('projects.quotations.file', $quotation))->assertOk()->streamedContent());
        $this->assertSame('Vidal S.R.L.', $quotation->recipient['legal_name']);

        $this->put(route('projects.quotations.update', $quotation), $this->payload())->assertSessionHasErrors('record');
        $this->get(route('projects.quotations.edit', $quotation))->assertRedirect(route('projects.quotations.show', $quotation));
        $this->delete(route('projects.quotations.destroy', $quotation))->assertSessionHasErrors('record');

        $this->expectException(LogicException::class);
        $quotation->update(['total' => '1.00']);
    }

    public function test_a_revision_replaces_the_previous_one_when_it_is_sent()
    {
        $first = $this->sent();
        $this->post(route('projects.quotations.revise', $first))->assertSessionHasNoErrors();
        $this->post(route('projects.quotations.revise', $first))->assertSessionHasErrors('record');

        $second = ProjectQuotation::query()->latest('id')->first();
        $this->assertSame(['COT-000001 rev. 2', 2, QuotationStatus::Sent], [$second->reference(), $second->items()->count(), $first->refresh()->status]);

        $this->post(route('projects.quotations.send', $second))->assertSessionHasNoErrors();
        $this->assertSame(QuotationStatus::Replaced, $first->refresh()->status);
        $this->approve($first)->assertSessionHasErrors('record');

        $this->approve($second->refresh())->assertSessionHasNoErrors();
        $this->actingAs($this->billing)->post(route('projects.quotations.revise', $second))->assertSessionHasErrors('record');

        // La numeración sigue por cotización, no por revisión.
        $this->assertSame('COT-000002', $this->quotation()->reference());
    }

    public function test_a_discarded_draft_does_not_free_its_number()
    {
        $this->delete(route('projects.quotations.destroy', $this->quotation()))->assertSessionHasNoErrors();
        $this->assertSame('COT-000002', $this->quotation()->reference());
    }

    public function test_an_expired_quotation_needs_a_revision()
    {
        $quotation = $this->sent();
        $this->travelTo('2026-03-26');
        $this->assertSame(QuotationStatus::Expired, $quotation->currentStatus());
        $this->approve($quotation, ['decided_on' => '2026-03-26'])->assertSessionHasErrors('record');

        $this->post(route('projects.quotations.revise', $quotation))->assertSessionHasNoErrors();
        $this->assertSame('2026-04-10', ProjectQuotation::query()->latest('id')->first()->valid_until->toDateString());
    }

    public function test_an_approved_quotation_becomes_one_project()
    {
        $quotation = $this->sent();
        $this->actingAs($this->admin)->post(route('projects.quotations.convert', $quotation))->assertSessionHasErrors('record');
        $this->approve($quotation, ['decided_on' => '2026-03-09'])->assertSessionHasErrors('decided_on');
        $this->approve($quotation, ['note' => 'Aceptó por correo'])->assertSessionHasNoErrors();
        $this->assertSame(0, CustomProject::count());

        $this->post(route('projects.quotations.convert', $quotation))->assertSessionHasNoErrors();
        $project = CustomProject::sole();
        $this->assertSame(['Sistema de ventas', ProjectStatus::Approved, '1250.25', $quotation->id], [$project->name, $project->status, $project->budget, $project->source_quotation_id]);
        $this->assertSame($project->id, $quotation->refresh()->project_id);
        $this->post(route('projects.quotations.convert', $quotation))->assertSessionHasErrors('record');
        $this->assertSame(1, CustomProject::count());
    }

    public function test_a_quotation_of_a_project_moves_it_forward_and_sets_its_budget()
    {
        $project = $this->project();
        $this->actingAs($this->billing);
        $quotation = $this->quotation(['project_id' => $project->id]);
        $this->assertSame(ProjectStatus::Quoting, $project->refresh()->status);
        $this->post(route('projects.quotations.send', $quotation));
        $this->assertSame(ProjectStatus::AwaitingApproval, $project->refresh()->status);
        $this->approve($quotation)->assertSessionHasNoErrors();
        $this->assertSame([ProjectStatus::Approved, '1250.25'], [$project->refresh()->status, $project->budget]);
        $this->post(route('projects.quotations.convert', $quotation))->assertSessionHasErrors('record');

        // Trabajo adicional: se suma y el proyecto no retrocede.
        $this->post(route('projects.status', $project), ['status' => 'desarrollo']);
        $extra = $this->sent(['project_id' => $project->id, 'items' => [['description' => 'Extra', 'quantity' => '1', 'unit_price' => '100']]]);
        $this->assertSame(ProjectStatus::Development, $project->refresh()->status);
        $this->approve($extra, ['budget_mode' => 'sumar'])->assertSessionHasNoErrors();
        $this->assertSame([ProjectStatus::Development, '1350.25'], [$project->refresh()->status, $project->budget]);

        $usd = $this->sent(['project_id' => $project->id, 'currency' => 'USD']);
        $this->approve($usd, ['budget_mode' => 'sumar'])->assertSessionHasErrors('budget_mode');

        // Con el proyecto cerrado no se aprueba nada.
        $this->post(route('projects.status', $project), ['status' => 'cancelado', 'reason' => 'x']);
        $this->approve($usd)->assertSessionHasErrors('record');
    }

    public function test_rejecting_needs_a_reason_and_allows_a_revision()
    {
        $quotation = $this->sent();
        $reject = fn (array $data) => $this->actingAs($this->admin)->post(route('projects.quotations.reject', $quotation), ['decided_on' => '2026-03-10', ...$data]);

        $reject([])->assertSessionHasErrors('note');
        $reject(['note' => 'Muy caro'])->assertSessionHasNoErrors();
        $this->approve($quotation)->assertSessionHasErrors('record');
        $this->post(route('projects.quotations.revise', $quotation))->assertSessionHasNoErrors();

        $this->assertFalse($this->project()->quotations()->exists());
        $this->client->forceFill(['status' => ClientStatus::Prospect])->save();
        $this->assertFalse($this->admin->can('delete', $this->client->fresh()));
    }

    public function test_the_list_filters_without_repeated_queries()
    {
        $this->sent();
        $this->sent(['project_name' => 'Tienda', 'valid_until' => '2026-03-12']);
        $this->quotation(['project_name' => 'App']);
        $this->travelTo('2026-03-15');

        $names = fn (array $query) => array_column($this->get(route('projects.quotations.index', $query))->viewData('page')['props']['quotations']['data'], 'projectName');
        $this->assertSame(['App', 'Tienda', 'Sistema de ventas'], $names([]));
        $this->assertSame(['Tienda'], $names(['estado' => 'vencida']));
        $this->assertSame(['Sistema de ventas'], $names(['estado' => 'enviada']));
        $this->assertSame(['Tienda'], $names(['q' => 'COT-000002']));
        $this->get(route('projects.quotations.index', ['estado' => 'x']))->assertRedirect(route('projects.quotations.index'));
        $this->get(route('projects.index'))->assertInertia(fn (Assert $page) => $page->where('summary.pendingQuotations', 1));

        $count = function (): int {
            DB::enableQueryLog();
            DB::flushQueryLog();
            $this->get(route('projects.quotations.index'))->assertOk();

            return count(DB::getQueryLog());
        };
        $count();
        $before = $count();
        foreach (range(1, 4) as $ignored) {
            $this->quotation(['valid_until' => '2026-03-30']);
        }
        $this->assertSame($before, $count());
    }
}
