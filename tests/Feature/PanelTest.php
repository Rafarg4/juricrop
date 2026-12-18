<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PanelTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function admin(): User
    {
        return User::where('email', 'admin@juricorp.com')->first();
    }

    private function developer(): User
    {
        return User::factory()->create(['role_id' => Role::where('slug', Role::DEVELOPER)->value('id')]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/panel')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertSee('Bienvenido de nuevo');
    }

    public function test_admin_can_log_in_and_out(): void
    {
        $this->post('/login', ['email' => 'admin@juricorp.com', 'password' => 'admin123'])->assertRedirect('/panel');
        $this->assertAuthenticated();
        $this->get('/panel')->assertOk()->assertSee('Usuarios')->assertSee('Roles');
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_wrong_password_and_inactive_user_cannot_log_in(): void
    {
        $this->post('/login', ['email' => 'admin@juricorp.com', 'password' => 'mala'])->assertSessionHasErrors('email');
        $u = User::factory()->create(['active' => false, 'password' => 'secreto123']);
        $this->post('/login', ['email' => $u->email, 'password' => 'secreto123'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_admin_manages_users(): void
    {
        $admin = $this->admin();
        $devRole = Role::where('slug', Role::DEVELOPER)->first();

        $this->actingAs($admin)->get('/panel/usuarios')->assertOk()->assertSee($admin->email);
        $this->get('/panel/usuarios/create')->assertOk()->assertSee('Crear usuario');
        $this->get('/panel/roles/create')->assertOk()->assertSee('Crear rol');

        $this->post('/panel/usuarios', [
            'name' => 'Dev Uno', 'email' => 'dev@juricorp.com', 'password' => 'password1',
            'password_confirmation' => 'password1', 'role_id' => $devRole->id, 'active' => '1',
        ])->assertRedirect('/panel/usuarios');

        $dev = User::where('email', 'dev@juricorp.com')->firstOrFail();
        $this->assertTrue($dev->hasRole(Role::DEVELOPER));
        $this->get("/panel/usuarios/{$dev->id}/edit")->assertOk();

        $this->put("/panel/usuarios/{$dev->id}", [
            'name' => 'Dev Editado', 'email' => 'dev@juricorp.com', 'password' => '',
            'password_confirmation' => '', 'role_id' => $devRole->id, 'active' => '0',
        ])->assertRedirect('/panel/usuarios');
        $this->assertFalse($dev->fresh()->active);
        $this->assertSame('Dev Editado', $dev->fresh()->name);

        $this->delete("/panel/usuarios/{$dev->id}")->assertRedirect('/panel/usuarios');
        $this->assertModelMissing($dev);

        $this->delete("/panel/usuarios/{$admin->id}");
        $this->assertModelExists($admin);
    }

    public function test_admin_cannot_demote_or_deactivate_self(): void
    {
        $admin = $this->admin();
        $devRole = Role::where('slug', Role::DEVELOPER)->first();

        $this->actingAs($admin)->put("/panel/usuarios/{$admin->id}", [
            'name' => 'Admin', 'email' => $admin->email, 'role_id' => $devRole->id, 'active' => '0',
        ]);
        $this->assertTrue($admin->fresh()->isAdmin());
        $this->assertTrue($admin->fresh()->active);
    }

    public function test_admin_manages_roles(): void
    {
        $this->actingAs($this->admin())->get('/panel/roles')->assertOk()
            ->assertSee('Administrador')->assertSee('Desarrollador');

        $this->post('/panel/roles', ['name' => 'Soporte', 'description' => 'Mesa de ayuda'])->assertRedirect('/panel/roles');
        $role = Role::where('slug', 'soporte')->firstOrFail();

        $this->put("/panel/roles/{$role->id}", ['name' => 'Soporte TI'])->assertRedirect('/panel/roles');
        $this->assertSame('soporte', $role->fresh()->slug);

        $this->delete("/panel/roles/{$role->id}");
        $this->assertModelMissing($role);

        $adminRole = Role::where('slug', Role::ADMIN)->first();
        $this->delete("/panel/roles/{$adminRole->id}");
        $this->assertModelExists($adminRole);
    }

    public function test_developer_sees_dashboard_but_not_admin_modules(): void
    {
        $this->actingAs($this->developer())->get('/panel')->assertOk()->assertDontSee('/panel/usuarios');
        $this->get('/panel/usuarios')->assertForbidden();
        $this->get('/panel/roles')->assertForbidden();
    }
}
