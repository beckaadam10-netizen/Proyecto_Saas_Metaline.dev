<?php

namespace Tests\Feature\Projects;

use App\Enums\ObligationStatus;
use App\Enums\Role;
use App\Enums\ServiceType;
use App\Models\Client;
use App\Models\CustomProject;
use App\Models\FinancialObligation;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\ProjectMilestone;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Plan de cobros de un proyecto y su enlace con Pagos (Paso 8, entrega 3).
 */
class MilestoneTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $billing;

    private Client $client;

    private CustomProject $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-03-10 10:00:00');
        $this->admin = User::factory()->role(Role::Admin)->create();
        $this->billing = User::factory()->role(Role::Billing)->create();
        $this->client = Client::factory()->create();
        $this->actingAs($this->admin);
        $this->project = $this->project();
        $this->actingAs($this->billing);
    }

    private function data(array $overrides = []): array
    {
        return [
            'client_id' => $this->client->id, 'name' => 'Página web', 'system_type' => 'sitio_web', 'priority' => 'media',
            'requested_on' => '2026-03-01', 'budget' => '1000', 'currency' => 'BOB', ...$overrides,
        ];
    }

    private function project(array $overrides = []): CustomProject
    {
        $this->post(route('projects.store'), $this->data($overrides))->assertSessionHasNoErrors();

        return CustomProject::query()->latest('id')->firstOrFail();
    }

    private function add(string $amount, string $name = 'Anticipo')
    {
        return $this->post(route('projects.milestones.store', $this->project), ['kind' => 'anticipo', 'name' => $name, 'amount' => $amount]);
    }

    private function charge(ProjectMilestone $milestone)
    {
        return $this->post(route('projects.milestones.charge', [$this->project, $milestone]), ['due_on' => '2026-03-20']);
    }

    private function obligation(array $overrides = []): FinancialObligation
    {
        $this->post(route('billing.obligations.store'), [
            'client_id' => $this->client->id, 'service_type' => 'otro', 'concept' => 'Desarrollo web', 'currency' => 'BOB', 'amount' => '750',
            'issued_on' => '2026-03-01', 'due_on' => '2026-03-31', ...$overrides,
        ])->assertSessionHasNoErrors();

        return FinancialObligation::query()->latest('id')->firstOrFail();
    }

    private function pay(FinancialObligation $obligation, string $amount): Payment
    {
        $cash = PaymentMethod::query()->firstOrCreate(['name' => 'Efectivo'], ['type' => 'efectivo', 'requires_reference' => false]);
        $this->actingAs($this->admin)->post(route('billing.payments.store'), [
            'client_id' => $this->client->id, 'submission_id' => (string) Str::uuid(), 'payment_method_id' => $cash->id, 'service_type' => 'proyecto',
            'concept' => 'Pago', 'currency' => 'BOB', 'amount' => $amount, 'paid_on' => '2026-03-10', 'allocations' => [$obligation->id => $amount],
        ])->assertSessionHasNoErrors();
        $payment = Payment::query()->latest('id')->firstOrFail();
        $this->post(route('billing.payments.confirm', $payment))->assertSessionHasNoErrors();

        return $payment;
    }

    private function plan(): array
    {
        return $this->get(route('projects.show', $this->project))->viewData('page')['props']['plan'];
    }

    public function test_support_never_sees_charges()
    {
        $this->add('400')->assertSessionHasNoErrors();
        $milestone = ProjectMilestone::sole();

        $this->actingAs(User::factory()->role(Role::Support)->create());
        $this->get(route('projects.show', $this->project))->assertInertia(fn (Assert $page) => $page
            ->where('plan', null)->where('linkable', [])->where('can.charge', false)->where('can.viewCharges', false)->has('history', 1));
        $this->add('1')->assertForbidden();
        $this->charge($milestone)->assertForbidden();
        foreach (['preset', 'link'] as $action) {
            $this->post(route("projects.milestones.{$action}", $this->project))->assertForbidden();
        }
        $this->put(route('projects.milestones.update', [$this->project, $milestone]))->assertForbidden();
        $this->delete(route('projects.milestones.destroy', [$this->project, $milestone]))->assertForbidden();
    }

    public function test_the_plan_never_exceeds_the_budget()
    {
        $this->add('600')->assertSessionHasNoErrors();
        $this->add('400.01')->assertSessionHasErrors(['amount' => 'Supera lo que queda del presupuesto por planificar: 400.00 BOB.']);
        $this->add('400', 'Entrega')->assertSessionHasNoErrors();

        $first = ProjectMilestone::query()->first();
        $this->put(route('projects.milestones.update', [$this->project, $first]), ['kind' => 'etapa', 'name' => 'Etapa 1', 'amount' => '600.01'])->assertSessionHasErrors('amount');
        $this->put(route('projects.milestones.update', [$this->project, $first]), ['kind' => 'etapa', 'name' => 'Etapa 1', 'amount' => '500'])->assertSessionHasNoErrors();

        // Ni bajando el presupuesto, ni cambiando la moneda.
        $this->actingAs($this->admin);
        $this->put(route('projects.update', $this->project), $this->data(['budget' => '899']))->assertSessionHasErrors('budget');
        $this->put(route('projects.update', $this->project), $this->data(['currency' => 'USD']))->assertSessionHasErrors('currency');
        $this->put(route('projects.update', $this->project), $this->data(['budget' => '900']))->assertSessionHasNoErrors();

        // Un cobro de otro proyecto no se puede tocar.
        $other = $this->project();
        $this->delete(route('projects.milestones.destroy', [$other, $first]))->assertNotFound();
    }

    public function test_a_quick_plan_distributes_every_cent()
    {
        $this->actingAs($this->admin)->put(route('projects.update', $this->project), $this->data(['budget' => '100.01']));
        $preset = fn (string $name) => $this->post(route('projects.milestones.preset', $this->project), ['preset' => $name]);

        $preset('10-90')->assertSessionHasErrors('preset');
        $preset('40-30-30')->assertSessionHasNoErrors();
        $this->assertSame(['40.00', '30.00', '30.01'], ProjectMilestone::query()->orderBy('id')->pluck('amount')->all());
        $preset('50-50')->assertSessionHasErrors('record');
    }

    public function test_generating_a_charge_creates_the_account_and_payments_update_the_project()
    {
        $this->add('400');
        $milestone = ProjectMilestone::sole();
        $this->charge($milestone)->assertSessionHasNoErrors();
        $this->charge($milestone)->assertSessionHasErrors('record');

        $obligation = FinancialObligation::sole();
        $this->assertSame(['400.00', ServiceType::Project, '2026-03-20', $this->client->id], [$obligation->amount, $obligation->service_type, $obligation->due_on->toDateString(), $obligation->client_id]);
        $this->assertStringContainsString("{$this->project->code}: Anticipo", $obligation->concept);

        // Generado, ya no se edita ni se quita desde el plan, ni cambia de importe en Cobros.
        $this->put(route('projects.milestones.update', [$this->project, $milestone]), ['kind' => 'etapa', 'name' => 'X', 'amount' => '1'])->assertSessionHasErrors('record');
        $this->delete(route('projects.milestones.destroy', [$this->project, $milestone]))->assertSessionHasErrors('record');
        $this->put(route('billing.obligations.update', $obligation), ['service_type' => 'proyecto', 'concept' => 'X', 'amount' => '1', 'due_on' => '2026-03-30'])->assertSessionHasErrors('amount');

        $payment = $this->pay($obligation, '150');
        $plan = $this->plan();
        $this->assertEquals([1000, 400, 600, 400, 150, 850], [$plan['budget'], $plan['planned'], $plan['unplanned'], $plan['billed'], $plan['collected'], $plan['pending']]);
        $this->assertSame('parcial', $plan['items'][0]['obligation']['status']);
        $this->get(route('billing.obligations.show', $obligation))->assertInertia(fn (Assert $page) => $page
            ->where('obligation.origin', ['kind' => 'proyecto', 'id' => $this->project->id, 'code' => $this->project->code])->where('obligation.fixedAmount', true));

        // Anular el pago devuelve la deuda al proyecto.
        $this->post(route('billing.payments.void', $payment), ['reason' => 'x', 'password' => 'password'])->assertSessionHasNoErrors();
        $this->assertEquals(0, $this->plan()['collected']);
    }

    public function test_a_cancelled_charge_frees_the_budget_and_can_be_generated_again()
    {
        $this->add('1000');
        $milestone = ProjectMilestone::sole();
        $this->charge($milestone);
        $this->actingAs($this->admin)->post(route('billing.obligations.cancel', FinancialObligation::sole()), ['reason' => 'Cambió el plan'])->assertSessionHasNoErrors();
        $this->assertEquals([0, 1000], [$this->plan()['planned'], $this->plan()['unplanned']]);

        $this->add('300', 'Otro')->assertSessionHasNoErrors();
        $this->charge($milestone)->assertSessionHasErrors('record'); // Ya no cabe.
        $this->delete(route('projects.milestones.destroy', [$this->project, ProjectMilestone::query()->latest('id')->first()]))->assertSessionHasNoErrors();
        $this->charge($milestone)->assertSessionHasNoErrors();
        $this->assertSame([2, ObligationStatus::Pending], [FinancialObligation::count(), $milestone->refresh()->obligation->status()]);
    }

    public function test_an_existing_account_can_be_linked_with_its_payments_and_unlinked()
    {
        $obligation = $this->obligation();
        $this->pay($obligation, '750');
        $link = fn (FinancialObligation $target) => $this->post(route('projects.milestones.link', $this->project), ['obligation_id' => $target->id, 'kind' => 'anticipo']);

        $this->get(route('projects.show', $this->project))->assertInertia(fn (Assert $page) => $page->has('linkable', 1));
        $link($obligation)->assertSessionHasNoErrors();
        $link($obligation)->assertSessionHasErrors('obligation_id');
        $this->assertSame(ServiceType::Project, $obligation->refresh()->service_type);
        $plan = $this->plan();
        $this->assertEquals([750, 250, true], [$plan['collected'], $plan['pending'], $plan['items'][0]['linked']]);
        $this->get(route('projects.show', $this->project))->assertInertia(fn (Assert $page) => $page->where('linkable', []));

        // Lo que no corresponde se rechaza.
        $link($this->obligation(['amount' => '251']))->assertSessionHasErrors('obligation_id');
        $link($this->obligation(['currency' => 'USD', 'amount' => '10']))->assertSessionHasErrors('obligation_id');
        $link($this->obligation(['client_id' => Client::factory()->create()->id, 'amount' => '10']))->assertSessionHasErrors('obligation_id');

        // Desvincular no toca la cuenta ni sus pagos.
        $this->delete(route('projects.milestones.destroy', [$this->project, ProjectMilestone::sole()]))->assertSessionHasNoErrors();
        $obligation->refresh();
        $this->assertSame([null, ObligationStatus::Paid], [$obligation->source_id, $obligation->status()]);
    }

    public function test_closed_or_unbudgeted_projects()
    {
        $this->actingAs($this->admin);
        $this->add('100');
        $this->delete(route('projects.destroy', $this->project), ['password' => 'password'])->assertSessionHasErrors('record');

        $this->post(route('projects.status', $this->project), ['status' => 'cancelado', 'reason' => 'x']);
        $this->add('1')->assertSessionHasErrors('record');
        $this->charge(ProjectMilestone::sole())->assertSessionHasErrors('record');

        $this->project = $this->project(['budget' => '']);
        $this->add('1')->assertSessionHasErrors('record');
        $this->get(route('projects.show', $this->project))->assertInertia(fn (Assert $page) => $page->where('plan', null)->where('can.viewCharges', true)->where('can.charge', false));
    }
}
