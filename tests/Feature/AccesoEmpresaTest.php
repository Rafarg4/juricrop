<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Role;
use App\Models\User;
use App\Support\Empresa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccesoEmpresaTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function usuario(array $empresas): User
    {
        $user = User::create([
            'name' => 'Operador', 'email' => 'op'.uniqid().'@juricorp.com', 'password' => 'secreto123',
            'role_id' => Role::firstOrCreate(['slug' => 'operador'], ['name' => 'Operador'])->id, 'active' => true,
        ]);
        $user->sincronizarEmpresas($empresas);

        return $user;
    }

    public function test_el_administrador_ve_todas_las_empresas(): void
    {
        $admin = User::first();
        $this->assertSame(array_keys(Empresa::LISTA), Empresa::permitidas($admin));

        $this->actingAs($admin)->post(route('empresa.cambiar'), ['empresa' => Empresa::TEMBIU])->assertSessionHasNoErrors();
        $this->get(route('dashboard'))->assertOk()->assertSee('La Reserva')->assertSee('Los Olivos')->assertSee('Jurídico');
    }

    public function test_usuario_solo_ve_y_entra_a_sus_empresas(): void
    {
        $this->actingAs($this->usuario([Empresa::LOS_OLIVOS, Empresa::TEMBIU]));

        // Arranca en la primera que tiene, no en La Reserva.
        $this->get(route('dashboard'))->assertOk()
            ->assertSee('Los Olivos')->assertSee('Tembiu')
            ->assertDontSee('La Reserva')->assertDontSee('Jurídico');

        // No puede pasar a una empresa que no tiene.
        $this->post(route('empresa.cambiar'), ['empresa' => Empresa::LA_RESERVA])->assertSessionHasErrors('empresa');
        $this->post(route('empresa.cambiar'), ['empresa' => Empresa::TEMBIU])->assertSessionHasNoErrors();
        $this->assertSame(Empresa::TEMBIU, session('empresa'));

        // Ni a los módulos de La Reserva por URL.
        $this->get(route('ventas.index'))->assertRedirect(route('dashboard'))
            ->assertSessionHas('error', fn ($m) => str_contains($m, 'no tenés acceso'));
    }

    public function test_sesion_con_empresa_quitada_vuelve_a_una_permitida(): void
    {
        $user = $this->usuario([Empresa::JURIDICO]);

        $this->actingAs($user)->withSession(['empresa' => Empresa::LA_RESERVA])
            ->get(route('ventas.index'))->assertRedirect(route('dashboard'));
        $this->get(route('dashboard'))->assertOk()->assertSee('Jurídico');
    }

    public function test_usuario_sin_empresas_no_puede_usar_el_panel(): void
    {
        $this->actingAs($this->usuario([]))
            ->get(route('dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_clientes_de_otra_empresa_no_se_pueden_abrir(): void
    {
        $cliente = Cliente::create(['documento' => '555', 'nombre' => 'Ana', 'apellido' => 'Paz']); // La Reserva (sin usuario)

        $this->actingAs($this->usuario([Empresa::LOS_OLIVOS]));
        $this->get(route('clientes.edit', $cliente))->assertNotFound();
    }

    public function test_al_editar_un_cliente_se_conservan_las_empresas_sin_acceso(): void
    {
        $cliente = Cliente::create(['documento' => '777', 'nombre' => 'Luis', 'apellido' => 'Gómez']);
        $cliente->sincronizarEmpresas([Empresa::LA_RESERVA, Empresa::LOS_OLIVOS]);

        $this->actingAs($this->usuario([Empresa::LOS_OLIVOS, Empresa::JURIDICO]));
        $this->get(route('clientes.edit', $cliente))->assertOk()->assertSee('Sin acceso');

        // Intentar asignar una empresa sin acceso se rechaza.
        $this->put(route('clientes.update', $cliente), [
            'documento' => '777', 'nombre' => 'Luis', 'apellido' => 'Gómez',
            '_empresas' => 1, 'empresas' => [Empresa::TEMBIU],
        ])->assertSessionHasErrors('empresas.0');

        // Marca Jurídico y desmarca Los Olivos; La Reserva (sin acceso) queda como estaba.
        $this->put(route('clientes.update', $cliente), [
            'documento' => '777', 'nombre' => 'Luis', 'apellido' => 'Gómez',
            '_empresas' => 1, 'empresas' => [Empresa::JURIDICO],
        ])->assertSessionHasNoErrors();
        $this->assertSame([Empresa::LA_RESERVA, Empresa::JURIDICO], Cliente::find($cliente->id)->empresas());
    }

    public function test_admin_asigna_empresas_al_crear_y_editar_usuarios(): void
    {
        $this->actingAs(User::first());
        $devRole = Role::firstOrCreate(['slug' => 'operador'], ['name' => 'Operador'])->id;
        $adminRole = Role::where('slug', Role::ADMIN)->value('id');
        $base = ['name' => 'Cajero', 'email' => 'cajero@juricorp.com', 'role_id' => $devRole, 'active' => 1];

        // Sin empresas no se puede (salvo administrador).
        $this->post(route('users.store'), $base + ['password' => 'secreto123', 'password_confirmation' => 'secreto123'])
            ->assertSessionHasErrors('empresas');

        $this->post(route('users.store'), $base + [
            'password' => 'secreto123', 'password_confirmation' => 'secreto123', 'empresas' => [Empresa::TEMBIU],
        ])->assertRedirect(route('users.index'));
        $cajero = User::where('email', 'cajero@juricorp.com')->first();
        $this->assertSame([Empresa::TEMBIU], $cajero->empresas());

        $this->get(route('users.index'))->assertOk()->assertSee('Tembiu');
        $this->get(route('users.edit', $cajero))->assertOk()->assertSee('Empresas');

        $this->put(route('users.update', $cajero), $base + ['empresas' => [Empresa::LA_RESERVA, Empresa::JURIDICO]])
            ->assertRedirect(route('users.index'));
        $this->assertSame([Empresa::LA_RESERVA, Empresa::JURIDICO], User::find($cajero->id)->empresas());

        // Un administrador puede quedar sin empresas marcadas: ve todas igual.
        $this->post(route('users.store'), ['name' => 'Jefe', 'email' => 'jefe@juricorp.com', 'role_id' => $adminRole, 'active' => 1,
            'password' => 'secreto123', 'password_confirmation' => 'secreto123'])->assertSessionHasNoErrors();
        $this->assertCount(4, Empresa::permitidas(User::where('email', 'jefe@juricorp.com')->first()));
    }
}
