<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * La plataforma opera en español: mensajes de autenticación y validación.
 */
class LocalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_application_locale_is_spanish()
    {
        $this->assertSame('es', app()->getLocale());
    }

    public function test_failed_login_message_is_in_spanish()
    {
        $user = User::factory()->create();

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'contraseña-incorrecta',
        ])->assertSessionHasErrors([
            'email' => 'Estas credenciales no coinciden con nuestros registros.',
        ]);
    }

    public function test_validation_messages_use_spanish_attribute_names()
    {
        $this->post(route('login.store'), [
            'email' => '',
            'password' => '',
        ])->assertSessionHasErrors([
            'email' => 'El campo correo electrónico es obligatorio.',
        ]);
    }
}
