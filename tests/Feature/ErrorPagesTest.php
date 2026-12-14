<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Páginas de error propias, con salida para el usuario.
 */
class ErrorPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_forbidden_renders_the_branded_error_page()
    {
        $user = User::factory()->withoutRole()->create();

        $this->actingAs($user)->get(route('dashboard'))
            ->assertForbidden()
            ->assertInertia(fn (Assert $page) => $page
                ->component('error')
                ->where('status', 403)
                ->where('auth.role', null)
            );
    }

    public function test_not_found_renders_the_branded_error_page()
    {
        $this->get('/no-existe-esta-ruta')
            ->assertNotFound()
            ->assertInertia(fn (Assert $page) => $page
                ->component('error')
                ->where('status', 404)
            );
    }

    public function test_json_requests_keep_json_errors()
    {
        $user = User::factory()->withoutRole()->create();

        $this->actingAs($user)->getJson(route('dashboard'))
            ->assertForbidden()
            ->assertJsonStructure(['message']);
    }
}
