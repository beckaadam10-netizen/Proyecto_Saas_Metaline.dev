<?php

namespace Tests\Feature\Security;

use App\Enums\Role;
use App\Enums\SecurityEventType;
use App\Enums\SecurityLevel;
use App\Models\AuditLog;
use App\Models\SecurityEvent;
use App\Models\User;
use App\Services\SecurityLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use LogicException;
use Tests\TestCase;

/**
 * Gravedad y revisión de eventos (Paso 11, entrega 5).
 */
class SecurityEventReviewTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-03-10 10:00:00');
        $this->admin = User::factory()->role(Role::Admin)->create();
    }

    private function log(SecurityEventType $type, ?User $user = null, ?string $email = null, string $ip = '203.0.113.1'): SecurityEvent
    {
        request()->server->set('REMOTE_ADDR', $ip);

        return app(SecurityLogger::class)->record($type, $user, $email);
    }

    public function test_no_type_is_critical_by_itself()
    {
        foreach (SecurityEventType::cases() as $type) {
            $this->assertNotSame(SecurityLevel::Critical, $type->level(), $type->value);
        }
    }

    public function test_the_level_depends_on_what_happened_before()
    {
        $user = User::factory()->create();

        $this->assertSame(SecurityLevel::Info, $this->log(SecurityEventType::Login, $user)->level);
        $this->assertSame(SecurityLevel::Info, $this->log(SecurityEventType::Login, $user)->level);
        $elsewhere = $this->log(SecurityEventType::Login, $user, ip: '198.51.100.7');
        $this->assertSame([SecurityLevel::Medium, null], [$elsewhere->level, $elsewhere->review]);

        foreach (range(1, 5) as $_) {
            $this->assertSame(SecurityLevel::Low, $this->log(SecurityEventType::LoginFailed, $user)->level);
        }
        $high = $this->log(SecurityEventType::Login, $user);
        $this->assertSame([SecurityLevel::High, 'pendiente'], [$high->level, $high->review]);

        foreach (range(1, 4) as $_) {
            $this->log(SecurityEventType::LoginFailed, $user);
        }
        $tenth = $this->log(SecurityEventType::LoginFailed, $user);
        $this->assertSame(SecurityLevel::High, $tenth->level);
        $critical = $this->log(SecurityEventType::Login, $user);
        $this->assertSame(SecurityLevel::Critical, $critical->level);
        $this->assertStringContainsString('10 intentos fallidos', $critical->reason);

        // Pasada la hora, aquello ya no dice nada de este acceso.
        $this->travel(61)->minutes();
        $this->assertSame(SecurityLevel::Info, $this->log(SecurityEventType::Login, $user)->level);
    }

    public function test_trying_many_accounts_from_one_address_is_high()
    {
        foreach (range(1, 4) as $number) {
            $this->assertSame(SecurityLevel::Low, $this->log(SecurityEventType::LoginFailed, email: "a{$number}@x.test")->level);
        }

        $this->assertSame(SecurityLevel::Low, $this->log(SecurityEventType::LoginFailed, email: 'a9@x.test', ip: '192.0.2.50')->level);
        $this->assertSame(SecurityLevel::High, $this->log(SecurityEventType::LoginFailed, email: 'a5@x.test')->level);
    }

    public function test_an_event_is_reviewed_without_changing_what_happened()
    {
        $event = $this->log(SecurityEventType::Login, $this->admin);
        $url = route('security.events.review', $event);
        $this->actingAs($this->admin);

        $this->post($url, ['review' => 'pendiente'])->assertSessionHasNoErrors();
        $this->assertSame('pendiente', $event->refresh()->review);
        $this->post($url, ['review' => 'revisado'])->assertSessionHasErrors('note');
        $this->post($url, ['review' => 'otro', 'note' => 'x'])->assertSessionHasErrors('review');
        $this->post($url, ['review' => 'revisado', 'note' => 'Era yo'])->assertSessionHasNoErrors();
        $this->assertSame(['revisado', $this->admin->id, 'Era yo'], [$event->refresh()->review, $event->reviewed_by, $event->review_note]);
        $this->assertSame(['marked_for_review', 'reviewed'], AuditLog::query()->orderBy('id')->pluck('event')->all());

        $this->expectException(LogicException::class);
        $event->forceFill(['level' => SecurityLevel::Info, 'ip_address' => '1.1.1.1'])->save();
    }

    public function test_filters_counts_and_access()
    {
        $other = User::factory()->superAdmin()->create(['name' => 'Beto']);
        $this->log(SecurityEventType::Login, $this->admin);
        $this->log(SecurityEventType::Lockout, email: 'x@x.test', ip: '198.51.100.3');
        $this->log(SecurityEventType::RoleChanged, $other);

        $this->actingAs($this->admin);
        $this->get(route('security.events.index'))->assertInertia(fn (Assert $page) => $page
            ->component('security/events')->has('events.data', 3)->where('pending', 2)->where('levelCounts.alto', 2)->where('canReview', true));

        foreach ([['gravedad' => 'alto'], ['q' => 'beto'], ['q' => '198.51'], ['tipo' => 'login'], ['usuario' => $other->id], ['revision' => 'pendiente'], ['hasta' => '2026-03-09']] as $index => $query) {
            $this->get(route('security.events.index', $query))->assertInertia(fn (Assert $page) => $page->has('events.data', [2, 1, 1, 1, 1, 2, 0][$index]));
        }

        $this->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
            ->where('dashboard.alerts.0.count', 2)->where('dashboard.alerts.0.href', route('security.events.index', ['revision' => 'pendiente'], false)));

        foreach ([Role::Support, Role::Billing] as $role) {
            $this->actingAs(User::factory()->role($role)->create());
            $this->get(route('security.events.index'))->assertForbidden();
            $this->post(route('security.events.review', SecurityEvent::query()->first()), ['review' => 'revisado', 'note' => 'x'])->assertForbidden();
        }
    }
}
