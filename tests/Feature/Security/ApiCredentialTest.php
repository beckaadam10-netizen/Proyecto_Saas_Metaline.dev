<?php

namespace Tests\Feature\Security;

use App\Enums\Role;
use App\Enums\SecurityEventType;
use App\Models\ApiCredential;
use App\Models\ApiRequestNonce;
use App\Models\AuditLog;
use App\Models\Client;
use App\Models\Installation;
use App\Models\SaasProduct;
use App\Models\SecurityEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Credenciales y API de instalaciones (Paso 11, entrega 7).
 */
class ApiCredentialTest extends TestCase
{
    use RefreshDatabase;

    private const PATH = '/api/v1/instalacion/estado';

    private User $boss;

    private Installation $installation;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-03-10 10:00:00');
        $this->boss = User::factory()->superAdmin()->create();
        $this->actingAs($this->boss);
        $this->installation = $this->installation();
    }

    private function installation(): Installation
    {
        $this->post(route('infrastructure.installations.store'), [
            'kind' => 'saas', 'client_id' => Client::factory()->create()->id, 'product_id' => SaasProduct::factory()->create()->id, 'environment' => 'produccion', 'status' => 'activa', 'version' => '1.0', 'installed_on' => '2026-01-01',
        ])->assertSessionHasNoErrors();

        return Installation::query()->latest('id')->firstOrFail();
    }

    private function payload(array $overrides = []): array
    {
        return ['installation_id' => $this->installation->id, 'name' => 'Producción', 'abilities' => ['estado.informar'], 'expires_on' => '2026-09-01', 'password' => 'password', ...$overrides];
    }

    /**
     * @return array{ApiCredential, string}
     */
    private function credential(array $overrides = []): array
    {
        $this->post(route('security.api.store'), $this->payload($overrides))->assertSessionHasNoErrors();
        $credential = ApiCredential::query()->latest('id')->firstOrFail();

        return [$credential, $this->get(route('security.api.show', $credential))->inertiaPage()['flash']['apiSecret']];
    }

    /** Firma como lo indica docs/api-instalaciones.md, sin usar el código propio. */
    private function call_api(string $key, string $secret, array $body = [], array $override = []): TestResponse
    {
        $content = json_encode(['instalacion' => $this->installation->code, 'version' => '1.4.2', ...$body]);
        $time = $override['time'] ?? (string) now()->timestamp;
        $nonce = $override['nonce'] ?? Str::random(32);
        $signature = hash_hmac('sha256', implode("\n", ['POST', self::PATH, $time, $nonce, hash('sha256', $content)]), $secret);

        return $this->call('POST', self::PATH, server: [
            'CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json', 'HTTP_X_METALINE_KEY' => $key, 'HTTP_X_METALINE_TIMESTAMP' => $time,
            'HTTP_X_METALINE_NONCE' => $nonce, 'HTTP_X_METALINE_SIGNATURE' => $override['signature'] ?? $signature, 'REMOTE_ADDR' => $override['ip'] ?? '203.0.113.20',
        ], content: $override['content'] ?? $content);
    }

    private function lastReason(): ?string
    {
        return SecurityEvent::query()->whereIn('event', [SecurityEventType::ApiAuthFailed->value, SecurityEventType::ApiReplay->value])->latest('id')->first()?->metadata['motivo'];
    }

    public function test_the_secret_is_shown_once_and_stored_encrypted()
    {
        [$credential, $secret] = $this->credential();
        $this->assertSame(64, strlen($secret));

        $again = $this->get(route('security.api.show', $credential));
        $this->assertArrayNotHasKey('apiSecret', $again->inertiaPage()['flash'] ?? []);
        $this->assertStringNotContainsString($secret, $again->getContent().$this->get(route('security.api.index'))->getContent());
        $this->assertStringNotContainsString($secret, (string) DB::table('api_credentials')->value('secret'));
        $this->assertStringNotContainsString($secret, AuditLog::query()->get()->toJson().SecurityEvent::query()->get()->toJson().$credential->toJson());
        $this->assertFalse($this->installation->canBeDeleted());
    }

    public function test_an_installation_reports_its_status()
    {
        [$credential, $secret] = $this->credential();

        $this->call_api($credential->key_id, $secret)->assertOk()->assertJson(['ok' => true, 'instalacion' => $this->installation->code]);
        $credential->refresh();
        $this->assertSame(['1.4.2', '203.0.113.20', 1], [$credential->reported_version, $credential->last_used_ip, $credential->requests_count]);
        // La versión que anotó el equipo no se toca.
        $this->assertSame('1.0', $this->installation->refresh()->version);
        $this->assertSame(0, SecurityEvent::query()->where('event', SecurityEventType::ApiAuthFailed->value)->count());

        $this->call_api($credential->key_id, $secret, ['instalacion' => 'INS-999999'])->assertStatus(422);
        $this->call_api($credential->key_id, $secret, ['version' => 'a b'])->assertStatus(422);
    }

    public function test_every_bad_request_gets_the_same_answer_and_its_reason_is_recorded()
    {
        [$credential, $secret] = $this->credential(['allowed_ips' => "203.0.113.20\n203.0.113.21"]);
        $key = $credential->key_id;

        foreach ([
            [fn () => $this->call_api('mtl_'.str_repeat('a', 24), $secret), 'La credencial no existe'],
            [fn () => $this->call_api('<script>', $secret), 'La credencial no existe'],
            [fn () => $this->call_api($key, 'otro secreto'), 'La firma no coincide'],
            [fn () => $this->call_api($key, $secret, override: ['content' => '{"instalacion":"INS-000002"}']), 'La firma no coincide'],
            [fn () => $this->call_api($key, $secret, override: ['time' => (string) now()->subSeconds(301)->timestamp]), 'La fecha de la solicitud está fuera de rango'],
            [fn () => $this->call_api($key, $secret, override: ['nonce' => 'corto']), 'El identificador de la solicitud no es válido'],
            [fn () => $this->call_api($key, $secret, override: ['ip' => '198.51.100.1']), 'La IP no está autorizada'],
        ] as [$call, $reason]) {
            $call()->assertStatus(401)->assertExactJson(['ok' => false, 'mensaje' => 'No autorizado.']);
            $this->assertSame($reason, $this->lastReason());
            $this->travel(61)->seconds();
        }

        $this->assertSame(0, $credential->refresh()->requests_count);
        $this->get(route('security.api.show', $credential))->assertInertia(fn (Assert $page) => $page->has('rejections', 5));
        $this->post(self::PATH)->assertStatus(401);
    }

    public function test_a_request_cannot_be_repeated()
    {
        [$credential, $secret] = $this->credential();
        $nonce = Str::random(32);

        $this->call_api($credential->key_id, $secret, override: ['nonce' => $nonce])->assertOk();
        $this->call_api($credential->key_id, $secret, override: ['nonce' => $nonce])->assertStatus(401);
        $event = SecurityEvent::query()->where('event', SecurityEventType::ApiReplay->value)->sole();
        $this->assertSame(['alto', 'pendiente'], [$event->level->value, $event->review]);

        $this->travel(2)->hours();
        $this->artisan('model:prune', ['--model' => [ApiRequestNonce::class]])->assertSuccessful();
        $this->assertSame(0, ApiRequestNonce::query()->count());
    }

    public function test_revoked_expired_or_retired_credentials_stop_working()
    {
        [$revoked, $secret] = $this->credential();
        $this->post(route('security.api.revoke', $revoked), ['reason' => 'Se filtró', 'password' => 'mala'])->assertSessionHasErrors('password');
        $this->post(route('security.api.revoke', $revoked), ['reason' => 'Se filtró', 'password' => 'password'])->assertSessionHasNoErrors();
        $this->call_api($revoked->key_id, $secret)->assertStatus(401);
        $this->assertSame('La credencial está revocada', $this->lastReason());
        $this->post(route('security.api.revoke', $revoked), ['reason' => 'x', 'password' => 'password'])->assertForbidden();

        [$expired, $secret] = $this->credential(['expires_on' => '2026-03-11']);
        $this->travelTo('2026-03-12 00:00:01');
        $this->call_api($expired->key_id, $secret)->assertStatus(401);
        $this->assertSame('La credencial está vencida', $this->lastReason());

        [$credential, $secret] = $this->credential();
        $this->installation->forceFill(['status' => 'retirada'])->save();
        $this->call_api($credential->key_id, $secret)->assertStatus(401);
        $this->assertSame('La instalación está retirada', $this->lastReason());
        $this->post(route('security.api.store'), $this->payload())->assertSessionHasErrors('installation_id');
    }

    public function test_rotation_leaves_time_to_change_it()
    {
        [$old, $secret] = $this->credential(['allowed_ips' => '203.0.113.20']);
        $this->post(route('security.api.rotate', $old), ['grace' => '24', 'expires_on' => '2026-12-01', 'password' => 'password'])->assertSessionHasNoErrors();
        $new = ApiCredential::query()->latest('id')->firstOrFail();
        $newSecret = $this->get(route('security.api.show', $new))->inertiaPage()['flash']['apiSecret'];

        $this->assertNotSame($old->key_id, $new->key_id);
        $this->assertSame([$new->id, $old->allowed_ips], [$old->refresh()->replaced_by_id, $new->allowed_ips]);
        $this->call_api($old->key_id, $secret)->assertOk();
        $this->call_api($new->key_id, $newSecret)->assertOk();
        $this->post(route('security.api.rotate', $old), ['grace' => '24', 'expires_on' => '2026-12-01', 'password' => 'password'])->assertSessionHasErrors('record');

        $this->travel(25)->hours();
        $this->call_api($old->key_id, $secret)->assertStatus(401);
        $this->call_api($new->key_id, $newSecret)->assertOk();
    }

    public function test_a_credential_only_does_what_it_was_allowed()
    {
        [$credential, $secret] = $this->credential();
        $credential->forceFill(['abilities' => []])->save();
        $this->call_api($credential->key_id, $secret)->assertStatus(403);

        $this->post(route('security.api.store'), $this->payload(['abilities' => ['todo'], 'expires_on' => '2027-04-01', 'allowed_ips' => 'x', 'name' => 'token: abc']))
            ->assertSessionHasErrors(['abilities.0', 'expires_on', 'allowed_ips.0', 'name']);
        $this->post(route('security.api.store'), $this->payload(['abilities' => []]))->assertSessionHasErrors('abilities');
    }

    public function test_requests_are_limited_per_credential()
    {
        [$credential, $secret] = $this->credential();

        foreach (range(1, 60) as $_) {
            $this->call_api($credential->key_id, $secret)->assertOk();
        }
        $this->call_api($credential->key_id, $secret)->assertStatus(429);
    }

    public function test_only_the_superadmin_manages_credentials()
    {
        [$credential] = $this->credential();

        $this->actingAs(User::factory()->role(Role::Admin)->create());
        $this->get(route('security.api.index'))->assertInertia(fn (Assert $page) => $page->where('form', null)->has('credentials.data', 1));
        $this->get(route('security.api.show', $credential))->assertInertia(fn (Assert $page) => $page->where('canControl', false));
        $this->post(route('security.api.store'), $this->payload())->assertForbidden();
        $this->post(route('security.api.rotate', $credential), [])->assertForbidden();
        $this->post(route('security.api.revoke', $credential), [])->assertForbidden();

        foreach ([Role::Support, Role::Billing] as $role) {
            $this->actingAs(User::factory()->role($role)->create());
            $this->get(route('security.api.index'))->assertForbidden();
            $this->get(route('security.api.show', $credential))->assertForbidden();
        }
    }

    public function test_statuses_and_search()
    {
        $this->credential();
        $this->credential(['name' => 'Pronto', 'expires_on' => '2026-03-20']);

        $this->get(route('security.api.index', ['estado' => 'por_vencer']))->assertInertia(fn (Assert $page) => $page
            ->has('credentials.data', 1)->where('credentials.data.0.name', 'Pronto')->where('statusCounts', ['activa' => 1, 'por_vencer' => 1, 'vencida' => 0, 'revocada' => 0]));
        $this->get(route('security.api.index', ['q' => $this->installation->code]))->assertInertia(fn (Assert $page) => $page->has('credentials.data', 2));
    }
}
