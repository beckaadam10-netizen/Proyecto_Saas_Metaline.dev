<?php

namespace Tests\Feature\Security;

use App\Enums\Role;
use App\Enums\SecurityEventType;
use App\Models\AuditLog;
use App\Models\SecurityEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Sesiones de todo el equipo (Paso 11, entrega 3).
 */
class SessionAdministrationTest extends TestCase
{
    use RefreshDatabase;

    private User $boss;

    private User $ana;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-03-10 10:00:00');
        $this->boss = User::factory()->superAdmin()->create(['name' => 'Jefe', 'email' => 'jefe@metaline.test']);
        $this->ana = User::factory()->role(Role::Support)->create(['name' => 'Ana']);
        $this->actingAs($this->boss);
    }

    private function open(?User $user, string $id, int $minutesAgo = 0, string $ip = '203.0.113.7'): string
    {
        DB::table('sessions')->insert([
            'id' => $id, 'user_id' => $user?->id, 'ip_address' => $ip, 'payload' => 'secreto', 'user_agent' => 'Mozilla/5.0 (Windows NT 10.0) Chrome/140.0',
            'last_activity' => now()->subMinutes($minutesAgo)->timestamp, 'started_at' => now()->subHours(2)->timestamp,
        ]);

        return hash_hmac('sha256', $id, (string) config('app.key'));
    }

    public function test_the_list_shows_open_sessions_without_their_identifier()
    {
        $key = $this->open($this->ana, 'id-real-de-ana', 1);
        $this->open($this->boss, 'id-del-jefe', 60, '198.51.100.9');
        $this->open($this->ana, 'id-vencida', 121);
        $this->open(null, 'id-visitante');

        $response = $this->get(route('security.sessions.index'))->assertInertia(fn (Assert $page) => $page
            ->component('security/sessions/index')->has('sessions.data', 2)
            ->where('sessions.data.0.key', $key)->where('sessions.data.0.user.name', 'Ana')->where('sessions.data.0.device', 'Chrome en Windows')
            ->where('sessions.data.0.inUse', true)->where('sessions.data.1.inUse', false)
            ->where('sessions.data.0.startedAt', fn (string $date) => now()->subHours(2)->equalTo($date)));
        $this->assertStringNotContainsString('id-real-de-ana', $response->getContent());
        $this->assertStringNotContainsString('secreto', $response->getContent());

        foreach ([['q' => 'ana'], ['q' => '203.0'], ['usuario' => $this->ana->id]] as $query) {
            $this->get(route('security.sessions.index', $query))->assertInertia(fn (Assert $page) => $page->has('sessions.data', 1)->where('sessions.data.0.key', $key));
        }
    }

    public function test_a_session_is_closed_with_password_and_stays_recorded()
    {
        $key = $this->open($this->ana, 'a');
        $this->open($this->ana, 'b');
        $url = route('security.sessions.destroy', [$this->ana, $key]);

        $this->delete($url, ['password' => 'mala'])->assertSessionHasErrors('password');
        // La huella solo vale con la cuenta a la que pertenece.
        $this->delete(route('security.sessions.destroy', [$this->boss, $key]), ['password' => 'password'])->assertSessionHasErrors('record');
        $this->assertSame(2, DB::table('sessions')->where('user_id', $this->ana->id)->count());

        $this->delete($url, ['password' => 'password'])->assertSessionHasNoErrors();
        $this->assertSame(['b'], DB::table('sessions')->where('user_id', $this->ana->id)->pluck('id')->all());
        $this->delete($url, ['password' => 'password'])->assertSessionHasErrors('record');

        $event = SecurityEvent::query()->where('event', SecurityEventType::SessionTerminated->value)->sole();
        $this->assertSame([$this->ana->id, $this->boss->email, '203.0.113.7'], [$event->user_id, $event->metadata['responsable'], $event->metadata['ip_sesion']]);
        $this->assertSame([$this->boss->id, 'session_closed'], [AuditLog::query()->sole()->user_id, AuditLog::query()->sole()->event]);
    }

    public function test_the_admin_sees_sessions_but_does_not_close_them()
    {
        $key = $this->open($this->ana, 'a');

        $this->actingAs(User::factory()->role(Role::Admin)->create());
        $this->get(route('security.sessions.index'))->assertInertia(fn (Assert $page) => $page->where('sessions.data.0.canRevoke', false));
        $this->delete(route('security.sessions.destroy', [$this->ana, $key]), ['password' => 'password'])->assertForbidden();

        $this->actingAs($this->ana)->get(route('security.sessions.index'))->assertForbidden();
        $this->delete(route('security.sessions.destroy', [$this->ana, $key]), ['password' => 'password'])->assertForbidden();
    }
}
