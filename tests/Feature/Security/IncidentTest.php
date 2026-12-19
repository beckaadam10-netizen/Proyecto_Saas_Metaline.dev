<?php

namespace Tests\Feature\Security;

use App\Enums\Role;
use App\Enums\SecurityEventType;
use App\Models\SecurityEvent;
use App\Models\SecurityIncident;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;
use LogicException;
use Tests\TestCase;

/**
 * Incidentes de seguridad (Paso 11, entrega 6).
 */
class IncidentTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-03-10 10:00:00');
        $this->admin = User::factory()->role(Role::Admin)->create(['name' => 'Ana']);
        $this->actingAs($this->admin);
    }

    private function payload(array $overrides = []): array
    {
        return ['title' => 'Correo sospechoso', 'description' => 'Pidieron datos de acceso', 'type' => 'credencial_expuesta', 'level' => 'alto', 'detected_at' => '2026-03-10 09:00', ...$overrides];
    }

    private function incident(array $overrides = []): SecurityIncident
    {
        $this->post(route('security.incidents.store'), $this->payload($overrides))->assertSessionHasNoErrors();

        return SecurityIncident::query()->latest('id')->firstOrFail();
    }

    private function move(SecurityIncident $incident, string $status)
    {
        return $this->post(route('security.incidents.status', $incident), ['status' => $status, 'note' => 'Porque sí']);
    }

    private function follow(SecurityIncident $incident, string $kind = 'accion')
    {
        return $this->post(route('security.incidents.follow', $incident), ['kind' => $kind, 'body' => 'Se cambió la contraseña']);
    }

    public function test_only_security_staff_manage_incidents_and_nobody_deletes_them()
    {
        $incident = $this->incident();

        foreach ([Role::Support, Role::Billing] as $role) {
            $this->actingAs(User::factory()->role($role)->create());
            $this->get(route('security.incidents.index'))->assertForbidden();
            $this->get(route('security.incidents.show', $incident))->assertForbidden();
            $this->post(route('security.incidents.store'), $this->payload())->assertForbidden();
            $this->put(route('security.incidents.update', $incident), $this->payload())->assertForbidden();
            $this->move($incident, 'investigacion')->assertForbidden();
            $this->follow($incident)->assertForbidden();
        }

        $this->assertEmpty(collect(Route::getRoutes()->getRoutes())->filter(fn ($route) => str_contains($route->uri(), 'incidentes') && in_array('DELETE', $route->methods(), true)));
    }

    public function test_an_incident_is_followed_until_it_is_closed()
    {
        $incident = $this->incident(['assigned_to' => $this->admin->id]);
        $this->assertSame(['INC-000001', 'abierto', $this->admin->id], [$incident->code, $incident->status->value, $incident->assigned_to]);

        $this->move($incident, 'cerrado')->assertSessionHasErrors('status');
        $this->move($incident, 'investigacion')->assertSessionHasNoErrors();
        // Resolver exige decir qué se corrigió.
        $this->move($incident, 'resuelto')->assertSessionHasErrors('status');
        $this->follow($incident, 'observacion')->assertSessionHasNoErrors();
        $this->move($incident, 'resuelto')->assertSessionHasErrors('status');
        $this->follow($incident)->assertSessionHasNoErrors();
        $this->move($incident, 'resuelto')->assertSessionHasNoErrors();
        $this->assertNotNull($incident->refresh()->resolved_at);

        // Si reaparece, vuelve atrás.
        $this->move($incident, 'investigacion')->assertSessionHasNoErrors();
        $this->assertNull($incident->refresh()->resolved_at);
        $this->move($incident, 'resuelto')->assertSessionHasNoErrors();
        $this->move($incident, 'cerrado')->assertSessionHasNoErrors();
        $this->assertNotNull($incident->refresh()->closed_at);

        // Cerrado, ya no cambia.
        $this->move($incident, 'investigacion')->assertForbidden();
        $this->follow($incident)->assertForbidden();
        $this->put(route('security.incidents.update', $incident), $this->payload())->assertForbidden();

        $this->get(route('security.incidents.show', $incident))->assertInertia(fn (Assert $page) => $page
            ->component('security/incidents/show')->has('incident.updates', 8)->where('form', null)->where('nextStatuses', []));

        $this->expectException(LogicException::class);
        $incident->updates()->first()->delete();
    }

    public function test_it_is_validated_and_assigned_only_to_who_can_manage_it()
    {
        $support = User::factory()->role(Role::Support)->create();
        $inactive = User::factory()->role(Role::Admin)->create(['name' => 'Beto']);
        $inactive->forceFill(['deactivated_at' => now()])->save();

        foreach ([$support, $inactive] as $user) {
            $this->post(route('security.incidents.store'), $this->payload(['assigned_to' => $user->id]))->assertSessionHasErrors('assigned_to');
        }
        $this->post(route('security.incidents.store'), $this->payload(['title' => '', 'type' => 'x', 'level' => 'informativo', 'detected_at' => '2026-03-11', 'description' => 'password: Abc12345!']))
            ->assertSessionHasErrors(['title', 'type', 'level', 'detected_at', 'description']);

        $incident = $this->incident();
        $boss = User::factory()->superAdmin()->create(['name' => 'Jefa']);
        $this->put(route('security.incidents.update', $incident), $this->payload(['level' => 'critico', 'assigned_to' => $boss->id]))->assertSessionHasNoErrors();
        $this->assertSame(['critico', $boss->id], [$incident->refresh()->level->value, $incident->assigned_to]);
        $this->assertSame(['Incidente registrado', 'Datos modificados', 'Responsable: Jefa'], $incident->updates()->orderBy('id')->pluck('summary')->all());
    }

    public function test_it_can_start_from_an_event()
    {
        $event = SecurityEvent::query()->create(['event' => SecurityEventType::Lockout, 'email' => 'x@x.test', 'ip_address' => '203.0.113.9']);
        $this->get(route('security.incidents.index', ['evento' => $event->id]))->assertInertia(fn (Assert $page) => $page
            ->where('fromEvent.eventId', $event->id)->where('fromEvent.level', 'alto')->where('fromEvent.detectedAt', '2026-03-10T10:00'));

        $incident = $this->incident(['event_id' => $event->id]);
        $this->assertSame([$incident->id, 'revisado'], [$event->refresh()->security_incident_id, $event->review]);
        $this->get(route('security.incidents.show', $incident))->assertInertia(fn (Assert $page) => $page->has('incident.events', 1));
        $this->get(route('security.events.index'))->assertInertia(fn (Assert $page) => $page->where('events.data.0.incident.code', $incident->code));

        $this->post(route('security.incidents.store'), $this->payload(['event_id' => $event->id]))->assertSessionHasErrors('record');
        $this->assertSame(1, SecurityIncident::query()->count());
        $this->get(route('security.incidents.index', ['evento' => $event->id]))->assertInertia(fn (Assert $page) => $page->where('fromEvent', null));
    }

    public function test_the_list_puts_the_urgent_first()
    {
        $this->incident(['title' => 'Leve', 'level' => 'bajo']);
        $this->incident(['title' => 'Grave', 'level' => 'critico', 'type' => 'fuga_datos']);

        $this->get(route('security.incidents.index'))->assertInertia(fn (Assert $page) => $page->where('incidents.data.0.title', 'Grave')->where('statusCounts.abierto', 2));
        foreach ([['q' => 'INC-000002'], ['gravedad' => 'critico'], ['tipo' => 'fuga_datos']] as $query) {
            $this->get(route('security.incidents.index', $query))->assertInertia(fn (Assert $page) => $page->has('incidents.data', 1)->where('incidents.data.0.title', 'Grave'));
        }
    }
}
