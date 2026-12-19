<?php

namespace Tests\Feature\Security;

use App\Enums\Role;
use App\Enums\SecurityEventType;
use App\Models\AuditLog;
use App\Models\Client;
use App\Models\SecurityEvent;
use App\Models\User;
use App\Services\AuditLogger;
use App\Support\AuditVocabulary;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Registro de actividades (Paso 11, entrega 4).
 */
class ActivityLogTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-03-10 10:00:00');
        $this->admin = User::factory()->role(Role::Admin)->create(['name' => 'Ana Admin']);
        $this->actingAs($this->admin);
    }

    private function entries(array $query = []): array
    {
        return $this->get(route('security.activity', $query))->assertOk()->inertiaPage()['props']['activity'];
    }

    private function access(SecurityEventType $type, array $attributes = []): void
    {
        SecurityEvent::query()->create(['event' => $type, 'user_id' => $this->admin->id, 'email' => $this->admin->email, 'ip_address' => '203.0.113.9', ...$attributes]);
    }

    public function test_only_who_may_audit_reads_it_and_nobody_changes_it()
    {
        foreach ([Role::Support, Role::Billing] as $role) {
            $this->actingAs(User::factory()->role($role)->create())->get(route('security.activity'))->assertForbidden();
        }

        $methods = collect(Route::getRoutes()->getRoutes())->filter(fn ($route) => str_contains($route->uri(), 'actividades'))->flatMap->methods()->unique()->values()->all();
        $this->assertSame(['GET', 'HEAD'], $methods);
    }

    public function test_changes_and_accesses_share_one_list_in_order()
    {
        $client = Client::factory()->create(['trade_name' => 'Vidal']);
        $this->access(SecurityEventType::Login);
        $this->travel(1)->minutes();
        app(AuditLogger::class)->record($client, 'updated', 'Cambio de rubro', ['trade_name' => 'Antes'], ['trade_name' => 'Vidal']);
        $this->travel(1)->minutes();
        $this->access(SecurityEventType::LoginFailed, ['user_id' => null, 'email' => 'intruso@x.test']);

        $list = $this->entries()['data'];
        $this->assertSame(['Intento de acceso fallido', 'Modificación', 'Inicio de sesión'], array_column($list, 'action'));
        $this->assertNull($list[2]['description']);
        $this->assertSame(['intruso@x.test', true], [$list[0]['user'], $list[0]['rejected']]);
        $this->assertSame(['Ana Admin', 'Clientes y empresas', 'Cliente', route('clients.show', $client, false)], [$list[1]['user'], $list[1]['module'], $list[1]['subject']['type'], $list[1]['subject']['href']]);
        $this->assertSame(['Antes', 'Vidal'], [$list[1]['changes'][0]['old'], $list[1]['changes'][0]['new']]);
    }

    public function test_filters()
    {
        $other = User::factory()->superAdmin()->create(['name' => 'Beto']);
        $client = Client::factory()->create();
        app(AuditLogger::class)->record($client, 'created', 'Cliente nuevo');
        $this->access(SecurityEventType::Login);
        $this->access(SecurityEventType::Lockout, ['user_id' => $other->id, 'email' => $other->email, 'ip_address' => '198.51.100.1']);
        SecurityEvent::query()->create(['event' => SecurityEventType::Logout, 'user_id' => $other->id, 'created_at' => '2026-02-01 23:30:00']);

        foreach ([
            [['modulo' => 'clientes'], 1], [['modulo' => 'accesos'], 3], [['modulo' => 'planes'], 0], [['usuario' => $other->id], 2],
            [['resultado' => 'rechazado'], 1], [['resultado' => 'correcto'], 3], [['q' => 'beto'], 2], [['q' => '198.51'], 1], [['q' => 'cliente nuevo'], 1],
            [['desde' => '2026-02-01', 'hasta' => '2026-02-01'], 1], [['desde' => '2026-03-10'], 3],
        ] as [$query, $total]) {
            $this->assertSame($total, $this->entries($query)['total'], json_encode($query));
        }

        $this->get(route('security.activity', ['desde' => '2026-03-02', 'hasta' => '2026-03-01']))->assertSessionHasErrors('hasta');
    }

    public function test_pages_do_not_repeat_or_lose_entries()
    {
        $client = Client::factory()->create();

        foreach (range(1, 40) as $number) {
            app(AuditLogger::class)->record($client, 'updated', "n{$number}");
            $this->access(SecurityEventType::Login);
        }

        $keys = collect([1, 2, 3])->flatMap(fn (int $page) => array_column($this->entries(['page' => $page])['data'], 'key'));
        $this->assertSame([80, 80], [$keys->count(), $keys->unique()->count()]);
    }

    public function test_an_action_over_an_account_appears_once()
    {
        $boss = User::factory()->superAdmin()->create();
        $target = User::factory()->role(Role::Support)->create();
        $this->actingAs($boss)->post(route('security.users.deactivate', $target), ['reason' => 'Se fue', 'password' => 'password'])->assertSessionHasNoErrors();

        $list = $this->entries()['data'];
        $this->assertSame(['Cuenta desactivada'], array_column($list, 'action'));
        $this->assertSame([$boss->name, 'Usuarios', 'Se fue'], [$list[0]['user'], $list[0]['module'], $list[0]['description']]);
    }

    public function test_secrets_are_hidden_and_deleted_records_are_marked()
    {
        $client = Client::factory()->create(['trade_name' => 'Borrado']);
        app(AuditLogger::class)->record($client, 'updated', null, [], ['api_token' => 'abc123', 'secret_reference' => 'Bitwarden > x', 'website' => 'x.com']);
        $client->delete();

        $response = $this->get(route('security.activity'))->assertInertia(fn (Assert $page) => $page
            ->where('activity.data.0.subject.deleted', true)->where('activity.data.0.subject.href', null)->where('activity.data.0.changes.0.new', 'Oculto')->where('activity.data.0.changes.1.new', 'Bitwarden > x'));
        $this->assertStringNotContainsString('abc123', $response->getContent());
    }

    public function test_every_audited_model_has_a_name_and_a_module()
    {
        $models = collect(glob(app_path('Models/*.php')))->filter(fn (string $file) => str_contains((string) file_get_contents($file), "AuditLog::class, 'auditable'"))
            ->map(fn (string $file) => 'App\\Models\\'.basename($file, '.php'));
        $this->assertGreaterThan(15, $models->count());

        foreach ($models as $model) {
            $subject = AuditVocabulary::subject($model);
            $this->assertNotNull($subject['module'], $model);
            $this->assertTrue($subject['route'] === null || Route::has($subject['route']), $model);
        }

        $this->assertSame(0, AuditLog::query()->count());
    }
}
