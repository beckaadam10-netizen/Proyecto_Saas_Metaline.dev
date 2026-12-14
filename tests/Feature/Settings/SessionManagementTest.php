<?php

namespace Tests\Feature\Settings;

use App\Enums\SecurityEventType;
use App\Models\SecurityEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Gestión de sesiones activas (Paso 2.7).
 */
class SessionManagementTest extends TestCase
{
    use RefreshDatabase;

    private function storeSession(User $user, string $userAgent, string $ip = '10.0.0.5', ?string $id = null): string
    {
        $id ??= Str::random(40);

        DB::table('sessions')->insert([
            'id' => $id,
            'user_id' => $user->id,
            'ip_address' => $ip,
            'user_agent' => $userAgent,
            'payload' => base64_encode('a:0:{}'),
            'last_activity' => now()->getTimestamp(),
        ]);

        return $id;
    }

    private function key(string $sessionId): string
    {
        return hash_hmac('sha256', $sessionId, (string) config('app.key'));
    }

    private string $currentId = '';

    /**
     * Abre el panel con una sesión "actual" registrada en la tabla
     * "sessions" y enviando su cookie, como lo haría el navegador.
     */
    private function visitAs(User $user): TestResponse
    {
        $this->currentId = Str::random(40);
        $this->storeSession($user, 'Mozilla/5.0 (Windows NT 10.0) Chrome/130.0', '127.0.0.1', $this->currentId);

        $this->actingAs($user)->withCookie(config('session.cookie'), $this->currentId);

        return $this->get(route('sessions.index'));
    }

    public function test_it_lists_only_the_users_sessions_without_exposing_session_ids()
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $phoneId = $this->storeSession($user, 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0) Mobile Safari/604.1');
        $foreignId = $this->storeSession($other, 'Mozilla/5.0 Firefox/130.0');

        $response = $this->visitAs($user)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('settings/sessions')
                ->has('sessions', 2)
                ->where('sessions.0.isCurrent', true)
                ->where('sessions.0.device', 'Chrome en Windows')
                ->where('sessions.1.device', 'Safari en iPhone')
                ->where('sessions.1.mobile', true)
            );

        $response->assertDontSee($phoneId)
            ->assertDontSee($this->currentId)
            ->assertDontSee($foreignId);
    }

    public function test_another_session_can_be_closed_with_the_correct_password()
    {
        $user = User::factory()->create();
        $otherDevice = $this->storeSession($user, 'Mozilla/5.0 Firefox/130.0');
        $this->visitAs($user);

        $this->delete(route('sessions.destroy', $this->key($otherDevice)), ['password' => 'password'])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('sessions', ['id' => $otherDevice]);
        $this->assertDatabaseHas('sessions', ['id' => $this->currentId]);
        $this->assertTrue(SecurityEvent::where('event', SecurityEventType::SessionTerminated)->exists());
    }

    public function test_closing_a_session_requires_the_current_password()
    {
        $user = User::factory()->create();
        $otherDevice = $this->storeSession($user, 'Mozilla/5.0 Firefox/130.0');
        $this->visitAs($user);

        $this->delete(route('sessions.destroy', $this->key($otherDevice)), ['password' => 'incorrecta'])
            ->assertSessionHasErrors('password');

        $this->assertDatabaseHas('sessions', ['id' => $otherDevice]);
    }

    public function test_sessions_of_other_users_cannot_be_closed()
    {
        $user = User::factory()->create();
        $victim = User::factory()->create();
        $victimSession = $this->storeSession($victim, 'Mozilla/5.0 Firefox/130.0');
        $this->visitAs($user);

        $this->delete(route('sessions.destroy', $this->key($victimSession)), ['password' => 'password'])
            ->assertNotFound();

        $this->assertDatabaseHas('sessions', ['id' => $victimSession]);
    }

    public function test_all_other_sessions_can_be_closed_keeping_the_current_one()
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $first = $this->storeSession($user, 'Mozilla/5.0 Firefox/130.0');
        $second = $this->storeSession($user, 'Mozilla/5.0 (iPhone) Mobile Safari/604.1');
        $foreign = $this->storeSession($other, 'Mozilla/5.0 Firefox/130.0');
        $this->visitAs($user);

        $this->delete(route('sessions.destroy-others'), ['password' => 'password'])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('sessions', ['id' => $first]);
        $this->assertDatabaseMissing('sessions', ['id' => $second]);
        $this->assertDatabaseHas('sessions', ['id' => $this->currentId]);
        $this->assertDatabaseHas('sessions', ['id' => $foreign]);

        $event = SecurityEvent::where('event', SecurityEventType::OtherSessionsTerminated)->firstOrFail();
        $this->assertSame(2, $event->metadata['sesiones_cerradas']);
    }

    public function test_session_management_requires_two_factor()
    {
        $user = User::factory()->withoutTwoFactor()->create();

        $this->actingAs($user)->get(route('sessions.index'))
            ->assertRedirect(route('two-factor.setup'));
    }
}
