<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\CobroJuridico;
use App\Models\Presupuesto;
use App\Models\Role;
use App\Models\User;
use App\Support\Empresa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PresupuestoTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private Cliente $cliente;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::first());
        $this->post(route('empresa.cambiar'), ['empresa' => Empresa::JURIDICO]);
        $this->cliente = Cliente::create(['grupo' => 'general', 'documento' => '3214567', 'nombre' => 'Lucía', 'apellido' => 'Ortiz']);
    }

    private function datos(array $extra = []): array
    {
        return [
            'cliente_id' => $this->cliente->id,
            'fecha' => '2026-12-21',
            'validez_dias' => 30,
            'asunto' => 'Sucesión intestada',
            'moneda' => 'PYG',
            'estado' => 'pendiente',
            'observaciones' => 'Forma de pago: 50% al inicio.',
            'items' => [
                ['descripcion' => 'Honorarios profesionales', 'cantidad' => 1, 'precio' => 5000000],
                ['descripcion' => 'Gastos de inscripción', 'cantidad' => 2, 'precio' => 250000],
            ],
            ...$extra,
        ];
    }

    private function crear(array $extra = []): Presupuesto
    {
        $this->post(route('presupuestos.store'), $this->datos($extra))->assertRedirect();

        return Presupuesto::latest('id')->firstOrFail();
    }

    public function test_paginas(): void
    {
        $this->get(route('presupuestos.index'))->assertOk()->assertSee('Aún no hay presupuestos');
        $this->get(route('presupuestos.create'))->assertOk()->assertSee('Ortiz, Lucía');
        $this->get(route('cobros.index'))->assertOk()->assertSee('Pagos de clientes');
        $this->get(route('cobros.create'))->assertOk()->assertSee('Registrar pago de cliente');
    }

    public function test_crea_presupuesto_con_items_y_total(): void
    {
        $p = $this->crear();

        $this->assertEquals(5500000, $p->total);
        $this->assertSame(2, $p->items()->count());
        $this->assertTrue($this->cliente->perteneceA(Empresa::JURIDICO));
        $this->assertSame('2027-01-20', $p->validoHasta()->toDateString());

        $this->get(route('presupuestos.show', $p))->assertOk()->assertSee('Sucesión intestada')->assertSee('5.500.000');
    }

    public function test_requiere_items_y_cliente(): void
    {
        $this->post(route('presupuestos.store'), $this->datos(['items' => [], 'cliente_id' => null]))
            ->assertSessionHasErrors(['items', 'cliente_id']);
        $this->assertSame(0, Presupuesto::count());
    }

    public function test_vista_para_imprimir_en_pdf(): void
    {
        $p = $this->crear();

        $this->get(route('presupuestos.imprimir', $p))->assertOk()
            ->assertSee('PRESUPUESTO')->assertSee('N° '.$p->numero())
            ->assertSee('Lucía Ortiz')->assertSee('Gastos de inscripción')->assertSee('Forma de pago: 50% al inicio.')
            ->assertSee('Cinco millones quinientos mil guaraníes');
    }

    public function test_editar_reemplaza_items_y_cambiar_estado(): void
    {
        $p = $this->crear();

        $this->put(route('presupuestos.update', $p), $this->datos(['items' => [['descripcion' => 'Consulta', 'cantidad' => 1, 'precio' => 300000]]]))
            ->assertRedirect(route('presupuestos.show', $p));
        $this->assertEquals(300000, $p->refresh()->total);
        $this->assertSame(1, $p->items()->count());

        $this->patch(route('presupuestos.estado', $p), ['estado' => 'aceptado'])->assertSessionHas('success');
        $this->assertSame('aceptado', $p->refresh()->estado);
    }

    public function test_pago_de_cliente_vinculado_al_presupuesto(): void
    {
        $p = $this->crear();

        $this->post(route('cobros.store'), [
            'cliente_id' => $this->cliente->id, 'presupuesto_id' => $p->id, 'fecha' => today()->toDateString(),
            'moneda' => 'PYG', 'monto' => 2750000, 'medio' => 'transferencia', 'comprobante' => '998877', 'concepto' => 'Adelanto 50%',
        ])->assertRedirect(route('presupuestos.show', $p));

        $this->assertEquals(2750000, $p->cobrado());
        $this->get(route('presupuestos.show', $p))->assertSee('Adelanto 50%')->assertSee('2.750.000');
        $this->get(route('cobros.index'))->assertSee('Ortiz, Lucía')->assertSee('998877');
    }

    public function test_pago_sin_presupuesto_y_validaciones(): void
    {
        $otro = Cliente::create(['grupo' => 'general', 'documento' => '111222', 'nombre' => 'Juan', 'apellido' => 'Paz']);
        $p = $this->crear();
        $base = ['fecha' => today()->toDateString(), 'moneda' => 'USD', 'monto' => 150, 'medio' => 'efectivo', 'concepto' => 'Consulta'];

        $this->post(route('cobros.store'), $base + ['cliente_id' => $otro->id])->assertRedirect(route('cobros.index'));
        $this->assertSame(1, CobroJuridico::count());

        // El presupuesto tiene que ser del mismo cliente, y la fecha no puede ser futura.
        $this->post(route('cobros.store'), $base + ['cliente_id' => $otro->id, 'presupuesto_id' => $p->id])->assertSessionHasErrors('presupuesto_id');
        $this->post(route('cobros.store'), ['fecha' => today()->addDay()->toDateString()] + $base + ['cliente_id' => $otro->id])->assertSessionHasErrors('fecha');
        $this->assertSame(1, CobroJuridico::count());
    }

    public function test_rol_carga_crea_pero_no_edita_ni_borra(): void
    {
        $p = $this->crear();
        $carga = User::factory()->conEmpresas()->create(['role_id' => Role::where('slug', Role::CARGA)->value('id')]);
        $this->actingAs($carga)->post(route('empresa.cambiar'), ['empresa' => Empresa::JURIDICO]);

        $this->get(route('presupuestos.imprimir', $p))->assertOk();
        $this->post(route('presupuestos.store'), $this->datos())->assertRedirect();
        $this->get(route('presupuestos.edit', $p))->assertForbidden();
        $this->delete(route('presupuestos.destroy', $p))->assertForbidden();
    }

    public function test_solo_en_juridico(): void
    {
        $this->post(route('empresa.cambiar'), ['empresa' => Empresa::LA_RESERVA]);
        $this->get(route('presupuestos.index'))->assertRedirect();
    }
}
