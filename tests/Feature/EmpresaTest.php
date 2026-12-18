<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\User;
use App\Support\Empresa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmpresaTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::first());
    }

    private function en(string $empresa): static
    {
        $this->post(route('empresa.cambiar'), ['empresa' => $empresa])->assertRedirect();

        return $this;
    }

    private function datos(array $extra = []): array
    {
        return ['_empresas' => 1, 'documento' => '4000111', 'nombre' => 'Ana', 'apellido' => 'López', ...$extra];
    }

    public function test_por_defecto_la_reserva_y_el_selector_cambia_los_modulos(): void
    {
        $this->get(route('dashboard'))->assertOk()->assertSee('Ventas de lotes')->assertSee('Los Olivos');

        $this->en(Empresa::LOS_OLIVOS);
        $this->get(route('dashboard'))->assertOk()
            ->assertSee('Los Olivos')
            ->assertSee('módulos propios', false)
            ->assertDontSee('Ventas de lotes');

        $this->get(route('ventas.index'))->assertRedirect(route('dashboard'))->assertSessionHas('error');
        $this->get(route('clientes.index'))->assertOk();
    }

    public function test_clientes_compartidos_segun_empresa_marcada(): void
    {
        $this->post(route('clientes.store'), $this->datos(['empresas' => [Empresa::LA_RESERVA, Empresa::JURIDICO]]))->assertRedirect(route('clientes.index'));
        $ana = Cliente::firstOrFail();
        $this->assertSame([Empresa::LA_RESERVA, Empresa::JURIDICO], $ana->empresas());

        $this->get(route('clientes.index'))->assertSee('López, Ana');
        $this->en(Empresa::JURIDICO)->get(route('clientes.index'))->assertSee('López, Ana');
        $this->en(Empresa::LOS_OLIVOS)->get(route('clientes.index'))->assertDontSee('López, Ana');
        $this->get(route('clientes.edit', $ana))->assertNotFound();

        // Desde Los Olivos se lo encuentra y se lo suma sin duplicarlo.
        $this->get(route('clientes.index', ['q' => '4000111']))->assertSee('También en otras empresas')->assertSee('Agregar a Los Olivos');
        $this->post(route('clientes.store'), $this->datos(['empresas' => [Empresa::LOS_OLIVOS]]))
            ->assertRedirect(route('clientes.index', ['q' => '4000111']))->assertSessionHas('error');
        $this->post(route('clientes.vincular', $ana))->assertRedirect();
        $this->assertTrue($ana->fresh()->perteneceA(Empresa::LOS_OLIVOS));
        $this->assertSame(1, Cliente::count());

        // Eliminar desde una empresa solo lo quita de ella si está en varias.
        $this->delete(route('clientes.destroy', $ana))->assertRedirect(route('clientes.index'));
        $this->assertSame([Empresa::LA_RESERVA, Empresa::JURIDICO], $ana->fresh()->empresas());
    }

    public function test_tembiu_tiene_clientes_aparte(): void
    {
        $this->post(route('clientes.store'), $this->datos(['empresas' => [Empresa::LA_RESERVA]]));

        $this->en(Empresa::TEMBIU);
        $this->get(route('clientes.index'))->assertDontSee('López, Ana');
        $this->get(route('clientes.index', ['q' => '4000111']))->assertDontSee('También en otras empresas');

        // Mismo documento permitido: es otra cartera.
        $this->post(route('clientes.store'), $this->datos(['nombre' => 'Ana T.', 'empresas' => [Empresa::LA_RESERVA]]))->assertRedirect(route('clientes.index'));
        $t = Cliente::where('grupo', Empresa::GRUPO_TEMBIU)->firstOrFail();
        $this->assertSame([Empresa::TEMBIU], $t->empresas());
        $this->get(route('clientes.index'))->assertSee('López, Ana T.');

        $this->en(Empresa::LA_RESERVA)->get(route('clientes.index'))->assertDontSee('Ana T.');
    }

    public function test_requiere_al_menos_una_empresa(): void
    {
        $this->post(route('clientes.store'), $this->datos(['empresas' => []]))->assertSessionHasErrors('empresas');
        $this->post(route('clientes.store'), $this->datos(['empresas' => [Empresa::TEMBIU]]))->assertSessionHasErrors('empresas.0');
        $this->assertSame(0, Cliente::count());
    }

    public function test_ventas_solo_ofrecen_clientes_de_la_reserva(): void
    {
        $this->en(Empresa::LOS_OLIVOS)->post(route('clientes.store'), $this->datos(['documento' => '777', 'nombre' => 'Zarzalejo', 'empresas' => [Empresa::LOS_OLIVOS]]));

        $this->en(Empresa::LA_RESERVA)->get(route('ventas.create'))->assertOk()->assertDontSee('Zarzalejo');
    }
}
