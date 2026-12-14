<?php

namespace Tests\Feature\Auth;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * 2FA obligatorio para todas las cuentas del panel (Paso 2.4).
 */
class MandatoryTwoFactorTest extends TestCase
{
    use RefreshDatabase;

    public function test_accounts_without_two_factor_are_redirected_to_setup()
    {
        $user = User::factory()->withoutTwoFactor()->create();

        foreach (['dashboard', 'profile.edit', 'appearance.edit'] as $route) {
            $this->actingAs($user)->get(route($route))
                ->assertRedirect(route('two-factor.setup'));
        }
    }

    public function test_it_applies_to_every_role_including_superadmin()
    {
        foreach (Role::cases() as $role) {
            $user = User::factory()->role($role)->withoutTwoFactor()->create();

            $this->actingAs($user)->get(route('dashboard'))
                ->assertRedirect(route('two-factor.setup'));
        }
    }

    public function test_unconfirmed_two_factor_is_not_enough()
    {
        $user = User::factory()->withoutTwoFactor()->create([
            'two_factor_secret' => encrypt('secret'),
            'two_factor_recovery_codes' => encrypt(json_encode(['code'])),
        ]);

        $this->actingAs($user)->get(route('dashboard'))
            ->assertRedirect(route('two-factor.setup'));
    }

    public function test_setup_page_requires_password_confirmation()
    {
        $user = User::factory()->withoutTwoFactor()->create();

        $this->actingAs($user)->get(route('two-factor.setup'))
            ->assertRedirect(route('password.confirm'));
    }

    public function test_setup_page_is_shown_after_password_confirmation()
    {
        $user = User::factory()->withoutTwoFactor()->create();

        $this->actingAs($user)
            ->withSession(['auth.password_confirmed_at' => time()])
            ->get(route('two-factor.setup'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('auth/two-factor-setup')
                ->where('twoFactorEnabled', false)
                ->where('hasPendingSetup', false)
            );
    }

    public function test_accounts_with_confirmed_two_factor_reach_the_panel()
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('dashboard'))->assertOk();
    }

    public function test_two_factor_cannot_be_disabled()
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->withSession(['auth.password_confirmed_at' => time()])
            ->delete(route('two-factor.disable'))
            ->assertForbidden();

        $this->assertTrue($user->fresh()->hasEnabledTwoFactorAuthentication());
    }

    public function test_users_without_a_role_cannot_open_the_setup_page()
    {
        $user = User::factory()->withoutRole()->withoutTwoFactor()->create();

        $this->actingAs($user)
            ->withSession(['auth.password_confirmed_at' => time()])
            ->get(route('two-factor.setup'))
            ->assertForbidden();
    }
}
