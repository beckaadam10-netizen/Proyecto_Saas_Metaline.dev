<?php

namespace Tests\Feature\Console;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Procedimiento seguro de creación del superadministrador (Paso 2.3).
 */
class CreateSuperAdminTest extends TestCase
{
    use RefreshDatabase;

    private const STRONG_PASSWORD = 'Metaline#Segura2026';

    public function test_it_creates_a_superadmin_with_a_hashed_password()
    {
        $this->artisan('metaline:crear-superadmin')
            ->expectsQuestion('Nombre completo', 'Dirección General')
            ->expectsQuestion('Correo electrónico', 'Direccion@Metaline.dev')
            ->expectsQuestion('Contraseña', self::STRONG_PASSWORD)
            ->expectsQuestion('Confirma la contraseña', self::STRONG_PASSWORD)
            ->assertSuccessful();

        $user = User::where('email', 'direccion@metaline.dev')->firstOrFail();

        $this->assertSame(Role::SuperAdmin, $user->role);
        $this->assertNotNull($user->email_verified_at);
        $this->assertNotSame(self::STRONG_PASSWORD, $user->getRawOriginal('password'));
        $this->assertTrue(Hash::check(self::STRONG_PASSWORD, $user->password));
    }

    public function test_it_rejects_mismatched_passwords()
    {
        $this->artisan('metaline:crear-superadmin')
            ->expectsQuestion('Nombre completo', 'Dirección General')
            ->expectsQuestion('Correo electrónico', 'direccion@metaline.dev')
            ->expectsQuestion('Contraseña', self::STRONG_PASSWORD)
            ->expectsQuestion('Confirma la contraseña', 'Otra#Contraseña2026')
            ->assertFailed();

        $this->assertDatabaseMissing('users', ['email' => 'direccion@metaline.dev']);
    }

    public function test_it_refuses_to_run_without_interaction()
    {
        $this->artisan('metaline:crear-superadmin', ['--no-interaction' => true])
            ->assertFailed();

        $this->assertDatabaseCount('users', 0);
    }

    public function test_it_promotes_an_existing_account_after_confirmation()
    {
        $user = User::factory()->withoutRole()->create(['email' => 'persona@metaline.dev']);

        $this->artisan('metaline:crear-superadmin', ['--promover' => 'persona@metaline.dev'])
            ->expectsConfirmation("¿Convertir a {$user->name} <persona@metaline.dev> (sin rol) en superadministrador?", 'yes')
            ->assertSuccessful();

        $this->assertSame(Role::SuperAdmin, $user->fresh()->role);
    }

    public function test_promotion_can_be_cancelled()
    {
        $user = User::factory()->role(Role::Support)->create();

        $this->artisan('metaline:crear-superadmin', ['--promover' => $user->email])
            ->expectsConfirmation("¿Convertir a {$user->name} <{$user->email}> (Soporte) en superadministrador?", 'no')
            ->assertFailed();

        $this->assertSame(Role::Support, $user->fresh()->role);
    }

    public function test_promoting_an_unknown_email_fails()
    {
        $this->artisan('metaline:crear-superadmin', ['--promover' => 'nadie@metaline.dev'])
            ->assertFailed();
    }
}
