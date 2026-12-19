<?php

namespace Tests\Feature\Infrastructure;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route as RouteDefinition;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Revisión integral de permisos (Paso 10, entrega 10): recorre todas las
 * rutas, así que una nueva sin proteger hace fallar la prueba.
 */
class AccessTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return Collection<int, RouteDefinition>
     */
    private function routes(): Collection
    {
        return collect(Route::getRoutes()->getRoutes())->filter(fn (RouteDefinition $route) => str_starts_with((string) $route->getName(), 'infrastructure.'));
    }

    public function test_every_route_requires_the_panel_session_and_two_factor()
    {
        $this->assertGreaterThan(60, $this->routes()->count());

        foreach ($this->routes() as $route) {
            $middleware = $route->gatherMiddleware();
            foreach (['auth', 'verified', 'can:panel.ver', 'two-factor.required'] as $required) {
                $this->assertContains($required, $middleware, "{$route->getName()} sin {$required}");
            }
        }

        $this->get(route('infrastructure.index'))->assertRedirect(route('login'));
    }

    public function test_each_role_opens_only_its_sections()
    {
        $lists = $this->routes()->filter(fn (RouteDefinition $route) => in_array('GET', $route->methods(), true) && $route->parameterNames() === [])->map->getName();
        $forbidden = [
            Role::SuperAdmin->value => [],
            Role::Admin->value => [],
            Role::Support->value => ['infrastructure.costs.index'],
            Role::Billing->value => $lists->diff(['infrastructure.index', 'infrastructure.providers.index', 'infrastructure.costs.index'])->all(),
        ];

        foreach (Role::cases() as $role) {
            $this->actingAs(User::factory()->role($role)->create());

            foreach ($lists as $name) {
                $status = $this->get(route($name))->getStatusCode();
                $this->assertSame(in_array($name, $forbidden[$role->value], true), $status === 403, "{$role->value} en {$name}: {$status}");
            }
        }

        $this->actingAs(User::factory()->withoutRole()->create())->get(route('infrastructure.index'))->assertForbidden();
    }
}
