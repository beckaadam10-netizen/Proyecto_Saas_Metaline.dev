<?php

namespace Tests\Feature\Auth;

use App\Enums\Permission;
use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Roles y permisos administrativos (Paso 2.2).
 */
class RolesAndPermissionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_without_a_role_cannot_access_the_panel()
    {
        $user = User::factory()->withoutRole()->create();

        $this->actingAs($user)->get(route('dashboard'))->assertForbidden();
        $this->actingAs($user)->get(route('profile.edit'))->assertForbidden();
    }

    public function test_every_role_can_access_the_panel()
    {
        foreach (Role::cases() as $role) {
            $user = User::factory()->role($role)->create();

            $this->actingAs($user)->get(route('dashboard'))->assertOk();
        }
    }

    public function test_superadmin_has_every_permission()
    {
        $user = User::factory()->superAdmin()->create();

        foreach (Permission::cases() as $permission) {
            $this->assertTrue($user->can($permission->value), $permission->value);
        }
    }

    public function test_admin_consults_security_without_managing_users()
    {
        $user = User::factory()->role(Role::Admin)->create();

        $this->assertTrue($user->can(Permission::ClientsManage->value));
        $this->assertTrue($user->can(Permission::InfrastructureManage->value));
        $this->assertFalse($user->can(Permission::UsersManage->value));
        $this->assertTrue($user->can(Permission::SecurityView->value));
    }

    public function test_support_and_billing_have_scoped_permissions()
    {
        $support = User::factory()->role(Role::Support)->create();
        $billing = User::factory()->role(Role::Billing)->create();

        $this->assertTrue($support->can(Permission::InfrastructureManage->value));
        $this->assertFalse($support->can(Permission::ClientsManage->value));
        $this->assertFalse($support->can(Permission::BillingView->value));

        $this->assertTrue($billing->can(Permission::BillingManage->value));
        $this->assertTrue($billing->can(Permission::ClientsManage->value));
        $this->assertFalse($billing->can(Permission::InfrastructureView->value));
        $this->assertFalse($billing->can(Permission::UsersManage->value));
    }

    public function test_role_cannot_be_changed_through_the_profile_form()
    {
        $user = User::factory()->role(Role::Support)->create();

        $this->actingAs($user)->patch(route('profile.update'), [
            'name' => 'Nombre',
            'email' => $user->email,
            'role' => Role::SuperAdmin->value,
        ]);

        $this->assertSame(Role::Support, $user->fresh()->role);
    }

    public function test_role_and_permissions_are_shared_with_the_interface()
    {
        $user = User::factory()->role(Role::Billing)->create();

        $this->actingAs($user)->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('auth.role.value', 'facturacion')
                ->where('auth.role.label', 'Facturación')
                ->where('auth.permissions', $user->permissionNames())
            );
    }

    public function test_user_policy_rules()
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $otherSuperAdmin = User::factory()->superAdmin()->create();
        $admin = User::factory()->role(Role::Admin)->create();
        $support = User::factory()->role(Role::Support)->create();

        // Solo quien tiene "usuarios.gestionar" administra cuentas.
        $this->assertTrue($superAdmin->can('viewAny', User::class));
        $this->assertTrue($admin->can('viewAny', User::class));
        $this->assertFalse($admin->can('create', User::class));
        $this->assertFalse($support->can('viewAny', User::class));
        $this->assertFalse($support->can('update', $admin));

        // Un superadministrador puede gestionar a otro, pero no a sí mismo.
        $this->assertTrue($superAdmin->can('update', $otherSuperAdmin));
        $this->assertFalse($superAdmin->can('delete', $superAdmin));
        $this->assertFalse($superAdmin->can('assignRole', [$superAdmin, Role::Admin]));
        $this->assertTrue($superAdmin->can('assignRole', [$support, Role::SuperAdmin]));

        // Cada usuario puede ver su propia cuenta.
        $this->assertTrue($support->can('view', $support));
        $this->assertFalse($support->can('view', $admin));
    }
}
