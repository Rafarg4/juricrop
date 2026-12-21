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
        return User::factory()->conEmpresas()->create(['role_id' => Role::where('slug', Role::DEVELOPER)->value('id')]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/panel')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertSee('Todas tus empresas, un solo acceso.')->assertSee('Tembiu')
            ->assertSee('https://sistema.juricorpvillanueva.com/login')
            ->assertSee('https://www.reservadelybytyruzu.com/admin/login');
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
        // El administrador gestiona usuarios de otros roles (el de desarrollador queda reservado).
        $devRole = Role::where('slug', Role::CARGA)->first();

        $this->actingAs($admin)->get('/panel/usuarios')->assertOk()->assertSee($admin->email);
        $this->get('/panel/usuarios/create')->assertOk()->assertSee('Crear usuario');
        $this->get('/panel/roles/create')->assertOk()->assertSee('Crear rol');

        $this->post('/panel/usuarios', [
            'name' => 'Dev Uno', 'email' => 'dev@juricorp.com', 'password' => 'password1',
            'password_confirmation' => 'password1', 'role_id' => $devRole->id, 'active' => '1',
            'empresas' => ['la-reserva'],
        ])->assertRedirect('/panel/usuarios');

        $dev = User::where('email', 'dev@juricorp.com')->firstOrFail();
        $this->assertTrue($dev->hasRole(Role::CARGA));
        $this->get("/panel/usuarios/{$dev->id}/edit")->assertOk();

        $this->put("/panel/usuarios/{$dev->id}", [
            'name' => 'Dev Editado', 'email' => 'dev@juricorp.com', 'password' => '',
            'password_confirmation' => '', 'role_id' => $devRole->id, 'active' => '0',
            'empresas' => ['la-reserva'],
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

    public function test_developer_can_do_everything_an_admin_can(): void
    {
        $dev = $this->developer();
        $this->assertTrue($dev->isAdmin());
        $this->assertTrue($dev->isDeveloper());

        $this->actingAs($dev)->get('/panel')->assertOk()->assertSee('/panel/usuarios')->assertSee('Configuraciones');
        $this->get('/panel/usuarios')->assertOk();
        $this->get('/panel/roles')->assertOk();
        $this->get('/panel/configuracion/mora')->assertOk();
        $this->get('/panel/configuracion/sistema/migraciones')->assertOk();
    }

    public function test_admin_cannot_touch_developers(): void
    {
        $admin = $this->admin();
        $dev = $this->developer();
        $devRole = Role::where('slug', Role::DEVELOPER)->first();

        $this->actingAs($admin)->get('/panel')->assertOk()->assertDontSee('Configuraciones');
        $this->get('/panel/configuracion/sistema/migraciones')->assertForbidden();

        // No ve el rol para asignarlo, ni puede asignarlo por POST.
        $this->get('/panel/usuarios/create')->assertOk()->assertDontSee('value="'.$devRole->id.'"', false);
        $this->post('/panel/usuarios', [
            'name' => 'Nuevo', 'email' => 'nuevo@juricorp.com', 'password' => 'password1',
            'password_confirmation' => 'password1', 'role_id' => $devRole->id, 'active' => '1',
        ])->assertSessionHasErrors('role_id');

        // Ni editar o eliminar a un desarrollador.
        $this->get(route('users.edit', $dev))->assertForbidden();
        $this->put(route('users.update', $dev), ['name' => 'X', 'email' => $dev->email, 'role_id' => $devRole->id])->assertForbidden();
        $this->delete(route('users.destroy', $dev))->assertForbidden();
        $this->assertModelExists($dev);
        $this->get('/panel/usuarios')->assertOk()->assertSee('Protegido');
    }

    public function test_admin_se_hace_desarrollador_si_no_hay_ninguno(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get('/panel/usuarios')->assertOk()->assertSee('Convertirme en desarrollador');
        $this->post(route('users.hacerme-desarrollador'))->assertRedirect(route('sistema.migraciones'));
        $this->assertTrue($admin->fresh()->isDeveloper());
        $this->get('/panel/configuracion/sistema/migraciones')->assertOk();

        // Con un desarrollador ya existente, otro administrador no puede hacerlo.
        $otro = User::factory()->create(['role_id' => Role::where('slug', Role::ADMIN)->value('id')]);
        $this->actingAs($otro)->get('/panel/usuarios')->assertOk()->assertDontSee('Convertirme en desarrollador');
        $this->post(route('users.hacerme-desarrollador'))->assertSessionHas('error');
        $this->assertFalse($otro->fresh()->isDeveloper());
    }

    public function test_solo_un_administrador_puede_hacerse_desarrollador(): void
    {
        $carga = User::factory()->conEmpresas()->create(['role_id' => Role::where('slug', Role::CARGA)->value('id')]);

        $this->actingAs($carga)->post(route('users.hacerme-desarrollador'))->assertForbidden();
        $this->assertFalse($carga->fresh()->isDeveloper());
    }

    public function test_developer_assigns_developer_role(): void
    {
        $devRole = Role::where('slug', Role::DEVELOPER)->first();

        $this->actingAs($this->developer())->post('/panel/usuarios', [
            'name' => 'Otro dev', 'email' => 'otro@juricorp.com', 'password' => 'password1',
            'password_confirmation' => 'password1', 'role_id' => $devRole->id, 'active' => '1',
        ])->assertSessionHasNoErrors();
        $this->assertTrue(User::where('email', 'otro@juricorp.com')->first()->isDeveloper());
    }
}
