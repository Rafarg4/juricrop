<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClienteTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private array $datos = [
        'documento' => '30111222', 'nombre' => 'Ana', 'apellido' => 'López',
        'telefono' => '+54 11 4444-5555', 'direccion' => 'Av. Siempre Viva 742',
    ];

    public function test_guest_cannot_access(): void
    {
        $this->get('/panel/clientes')->assertRedirect('/login');
    }

    public function test_crud_de_clientes(): void
    {
        $this->actingAs(User::first());

        $this->get('/panel/clientes')->assertOk()->assertSee('Aún no hay clientes');
        $this->get('/panel/clientes/create')->assertOk()->assertSee('Registrar cliente');

        $this->post('/panel/clientes', $this->datos)->assertRedirect('/panel/clientes');
        $cliente = Cliente::where('documento', '30111222')->firstOrFail();

        $this->get('/panel/clientes')->assertSee('López, Ana')->assertSee('30111222');
        $this->get('/panel/clientes?q=lóp')->assertSee('30111222');
        $this->get('/panel/clientes?q=zzz')->assertSee('Sin resultados');
        $this->get("/panel/clientes/{$cliente->id}/edit")->assertOk()->assertSee('Av. Siempre Viva 742');

        $this->put("/panel/clientes/{$cliente->id}", [...$this->datos, 'telefono' => '', 'direccion' => ''])
            ->assertRedirect('/panel/clientes');
        $this->assertNull($cliente->fresh()->telefono);

        $this->delete("/panel/clientes/{$cliente->id}")->assertRedirect('/panel/clientes');
        $this->assertModelMissing($cliente);
    }

    public function test_validaciones(): void
    {
        $this->actingAs(User::first());
        Cliente::create($this->datos);

        $this->post('/panel/clientes', $this->datos)->assertSessionHasErrors('documento');
        $this->post('/panel/clientes', ['documento' => '', 'nombre' => '', 'apellido' => ''])
            ->assertSessionHasErrors(['documento', 'nombre', 'apellido']);
        $this->post('/panel/clientes', [...$this->datos, 'documento' => '999', 'telefono' => 'abc'])
            ->assertSessionHasErrors('telefono');
        $this->assertSame(1, Cliente::count());
    }

    public function test_desarrollador_tambien_gestiona_clientes(): void
    {
        $dev = User::factory()->conEmpresas()->create(['role_id' => Role::where('slug', Role::DEVELOPER)->value('id')]);

        $this->actingAs($dev)->get('/panel/clientes')->assertOk();
        $this->post('/panel/clientes', $this->datos)->assertRedirect('/panel/clientes');
        $this->assertSame(1, Cliente::count());
    }
}
