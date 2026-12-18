<?php

namespace Tests\Feature\Infrastructure;

use App\Enums\DomainStatus;
use App\Enums\Role;
use App\Models\Client;
use App\Models\DnsRecord;
use App\Models\Domain;
use App\Models\DomainRenewal;
use App\Models\InfrastructureProvider;
use App\Models\Installation;
use App\Models\SaasProduct;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use LogicException;
use Tests\TestCase;

/**
 * Dominios, renovaciones y DNS anotado (Paso 10, entrega 4).
 */
class DomainTest extends TestCase
{
    use RefreshDatabase;

    private User $support;

    private Client $client;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-03-10 10:00:00');
        $this->support = User::factory()->role(Role::Support)->create();
        $this->client = Client::factory()->create();
        $this->actingAs($this->support);
    }

    private function domain(array $overrides = []): Domain
    {
        $this->post(route('infrastructure.domains.store'), [
            'kind' => 'dominio', 'name' => 'metaline.dev', 'registered_on' => '2025-04-01', 'expires_on' => '2027-04-01', ...$overrides,
        ])->assertSessionHasNoErrors();

        return Domain::query()->latest('id')->firstOrFail();
    }

    private function installation(?Client $client = null): Installation
    {
        $this->post(route('infrastructure.installations.store'), [
            'kind' => 'saas', 'client_id' => ($client ?? $this->client)->id, 'product_id' => SaasProduct::factory()->create()->id, 'environment' => 'produccion', 'status' => 'pendiente',
        ])->assertSessionHasNoErrors();

        return Installation::query()->latest('id')->firstOrFail();
    }

    public function test_only_the_technical_team_works_with_domains()
    {
        $domain = $this->domain();
        $this->get(route('infrastructure.domains.index'))->assertOk();

        $this->actingAs(User::factory()->role(Role::Billing)->create());
        $this->get(route('infrastructure.domains.index'))->assertForbidden();
        $this->get(route('infrastructure.domains.show', $domain))->assertForbidden();
        $this->post(route('infrastructure.domains.store'), [])->assertForbidden();
        $this->put(route('infrastructure.domains.update', $domain), [])->assertForbidden();
        foreach (['status', 'renew', 'dns.store'] as $action) {
            $this->post(route("infrastructure.domains.{$action}", $domain), [])->assertForbidden();
        }
        $this->delete(route('infrastructure.domains.destroy', $domain))->assertForbidden();
    }

    public function test_a_subdomain_hangs_from_its_domain_and_inherits_its_expiry()
    {
        $domain = $this->domain(['name' => ' Metaline.DEV. ']);
        $this->assertSame('metaline.dev', $domain->name);

        $subdomain = $this->domain(['kind' => 'subdominio', 'name' => 'vidal.metaline.dev', 'parent_id' => $domain->id, 'expires_on' => '2030-01-01', 'auto_renew' => '1']);
        $this->assertSame([null, false], [$subdomain->expires_on, $subdomain->auto_renew]);
        $this->get(route('infrastructure.domains.show', $subdomain))->assertInertia(fn (Assert $page) => $page
            ->component('infrastructure/domains/show')->where('domain.expiresOn', '2027-04-01')->where('can.renew', false));
        $this->get(route('infrastructure.domains.show', $domain))->assertInertia(fn (Assert $page) => $page->has('subdomains', 1)->where('can.delete', false));

        foreach ([
            [['name' => 'vidal.otro.com', 'parent_id' => $domain->id], 'name'],
            [['name' => 'falsometaline.dev', 'parent_id' => $domain->id], 'name'],
            [['name' => 'a.metaline.dev'], 'parent_id'],
            [['name' => 'b.vidal.metaline.dev', 'parent_id' => $subdomain->id], 'parent_id'],
        ] as [$data, $error]) {
            $this->post(route('infrastructure.domains.store'), ['kind' => 'subdominio', ...$data])->assertSessionHasErrors($error);
        }

        foreach (['https://metaline.dev', 'metaline', 'a b.com', '-x.com', 'METALINE.dev'] as $name) {
            $this->post(route('infrastructure.domains.store'), ['kind' => 'dominio', 'name' => $name])->assertSessionHasErrors('name');
        }
        $this->post(route('infrastructure.domains.store'), ['kind' => 'dominio', 'name' => 'x.com', 'registered_on' => '2026-01-01', 'expires_on' => '2025-01-01', 'notes' => 'Clave: abc123'])
            ->assertSessionHasErrors(['expires_on', 'notes']);
        // Solo con el vencimiento también se puede registrar.
        $this->domain(['name' => 'sin-fecha.com', 'registered_on' => null]);

        // Al editar no cambian el nombre ni el dominio principal.
        $this->put(route('infrastructure.domains.update', $subdomain), ['kind' => 'dominio', 'name' => 'otro.com', 'notes' => 'Portal'])->assertSessionHasNoErrors();
        $this->assertSame(['vidal.metaline.dev', $domain->id, 'Portal'], [$subdomain->refresh()->name, $subdomain->parent_id, $subdomain->notes]);
    }

    public function test_the_installation_decides_the_client()
    {
        $installation = $this->installation();

        $domain = $this->domain(['name' => 'estudiovidal.com', 'installation_id' => $installation->id]);
        $this->assertSame($this->client->id, $domain->client_id);
        $this->get(route('infrastructure.installations.show', $installation))->assertInertia(fn (Assert $page) => $page->has('domains', 1)->where('domains.0.name', 'estudiovidal.com'));

        $other = Client::factory()->create();
        $this->post(route('infrastructure.domains.store'), ['kind' => 'dominio', 'name' => 'otro.com', 'client_id' => $other->id, 'installation_id' => $installation->id])->assertSessionHasErrors('installation_id');
        $this->post(route('infrastructure.domains.store'), ['kind' => 'dominio', 'name' => 'otro.com', 'installation_id' => 'x'])->assertSessionHasErrors('installation_id');
    }

    public function test_a_renewal_only_extends_the_expiry_and_stays_in_the_history()
    {
        $domain = $this->domain(['expires_on' => '2026-03-20']);
        $renew = fn (array $data) => $this->post(route('infrastructure.domains.renew', $domain), ['renewed_on' => '2026-03-10', 'expires_on' => '2027-03-20', ...$data]);

        $renew(['expires_on' => '2026-03-20'])->assertSessionHasErrors('expires_on');
        $renew(['renewed_on' => '2026-03-11'])->assertSessionHasErrors('renewed_on');
        $renew([])->assertSessionHasNoErrors();

        $renewal = DomainRenewal::sole();
        $this->assertSame(['2027-03-20', '2026-03-20'], [$domain->refresh()->expires_on->toDateString(), $renewal->previous_expires_on->toDateString()]);
        $this->assertThrows(fn () => $renewal->update(['notes' => 'x']), LogicException::class);
        $this->delete(route('infrastructure.domains.destroy', $domain))->assertForbidden();

        $subdomain = $this->domain(['kind' => 'subdominio', 'name' => 'a.metaline.dev', 'parent_id' => $domain->id]);
        $this->post(route('infrastructure.domains.renew', $subdomain), ['renewed_on' => '2026-03-10', 'expires_on' => '2028-01-01'])->assertSessionHasErrors('record');

        $this->post(route('infrastructure.domains.status', $domain), ['status' => 'transferido', 'note' => 'Pasó al cliente'])->assertSessionHasNoErrors();
        $this->assertSame(DomainStatus::Transferred, $domain->refresh()->status);
        $renew(['expires_on' => '2029-01-01'])->assertSessionHasErrors('record');
    }

    public function test_domains_and_certificates_about_to_expire_are_flagged()
    {
        $this->domain(['name' => 'lejano.com']);
        $this->domain(['name' => 'limite.com', 'expires_on' => '2026-04-09']);
        $this->domain(['name' => 'fuera.com', 'expires_on' => '2026-04-10']);
        $this->domain(['name' => 'vencido.com', 'expires_on' => '2026-03-09']);
        $this->domain(['name' => 'ssl.com', 'ssl_issuer' => "Let's Encrypt", 'ssl_expires_on' => '2026-03-15']);
        $cancelled = $this->domain(['name' => 'cancelado.com', 'expires_on' => '2026-03-01']);
        $this->post(route('infrastructure.domains.status', $cancelled), ['status' => 'cancelado']);

        $this->get(route('infrastructure.domains.index'))->assertInertia(fn (Assert $page) => $page
            ->where('attention', 3)->has('domains.data', 6)->where('statusCounts.cancelado', 1));
        $this->get(route('infrastructure.domains.index', ['atencion' => '1']))->assertInertia(fn (Assert $page) => $page
            ->has('domains.data', 3)
            ->where('domains.data.0.name', 'limite.com')->where('domains.data.0.daysLeft', 30)->where('domains.data.0.expiryState', 'por_vencer')
            ->where('domains.data.1.sslState', 'por_vencer')->where('domains.data.1.sslDaysLeft', 5)
            ->where('domains.data.2.daysLeft', -1)->where('domains.data.2.expiryState', 'vencido'));
    }

    public function test_dns_records_are_only_notes()
    {
        $domain = $this->domain();
        $store = fn (array $data) => $this->post(route('infrastructure.domains.dns.store', $domain), ['type' => 'A', 'host' => '@', 'value' => '203.0.113.10', ...$data]);

        $store(['ttl' => 3600, 'priority' => 5])->assertSessionHasNoErrors();
        $record = DnsRecord::sole();
        $this->assertNull($record->priority);

        $store(['value' => 'no-es-ip'])->assertSessionHasErrors('value');
        $store(['type' => 'AAAA'])->assertSessionHasErrors('value');
        $store(['type' => 'MX', 'value' => 'mail.metaline.dev'])->assertSessionHasErrors('priority');
        $store(['type' => 'XX'])->assertSessionHasErrors('type');
        $store(['type' => 'TXT', 'value' => 'password: abc'])->assertSessionHasErrors('value');
        $store(['type' => 'TXT', 'value' => 'v=spf1 include:_spf.google.com ~all'])->assertSessionHasNoErrors();

        $other = $this->domain(['name' => 'otro.com']);
        $this->put(route('infrastructure.domains.dns.update', [$other, $record]), ['type' => 'A', 'host' => '@', 'value' => '203.0.113.11'])->assertNotFound();
        $this->put(route('infrastructure.domains.dns.update', [$domain, $record]), ['type' => 'A', 'host' => 'www', 'value' => '203.0.113.11'])->assertSessionHasNoErrors();
        $this->delete(route('infrastructure.domains.dns.destroy', [$domain, $record]))->assertSessionHasNoErrors();

        $this->get(route('infrastructure.domains.show', $domain))->assertInertia(fn (Assert $page) => $page
            ->has('domain.dnsRecords', 1)->where('history.0.description', 'Registro quitado: A www → 203.0.113.11'));
    }

    public function test_what_is_in_use_is_not_deleted()
    {
        $this->post(route('infrastructure.providers.store'), ['name' => 'Namecheap', 'type' => 'dominios', 'currency' => 'USD']);
        $registrar = InfrastructureProvider::sole();
        $domain = $this->domain(['registrar_id' => $registrar->id]);
        $this->delete(route('infrastructure.providers.destroy', $registrar))->assertForbidden();

        $this->delete(route('infrastructure.domains.destroy', $domain))->assertRedirect(route('infrastructure.domains.index'));
        $this->assertModelMissing($domain);
        $this->delete(route('infrastructure.providers.destroy', $registrar))->assertRedirect();

        // Un cliente con infraestructura tampoco, aunque no tenga contratos.
        $this->assertFalse($this->client->hasContractedServices());
        $this->installation();
        $this->assertTrue($this->client->hasContractedServices());
    }

    public function test_the_list_does_not_repeat_queries()
    {
        $count = function (): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->get(route('infrastructure.domains.index'))->assertOk();

            return count(DB::getQueryLog());
        };
        $add = function (string $name) {
            $domain = $this->domain(['name' => $name, 'installation_id' => $this->installation()->id]);
            $this->domain(['kind' => 'subdominio', 'name' => "app.{$name}", 'parent_id' => $domain->id]);
        };

        $add('uno.com');
        $count();
        $before = $count();
        $add('dos.com');
        $add('tres.com');
        $this->assertSame($before, $count());
    }
}
