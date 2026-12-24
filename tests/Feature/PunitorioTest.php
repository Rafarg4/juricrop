<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Pago;
use App\Models\User;
use App\Models\Venta;
use App\Services\Mora;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PunitorioTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private Venta $venta;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-01-30 10:00');
        $this->actingAs(User::first());

        // Mora fija 3% del saldo de la cuota, 5 días de gracia, punitorio 30% del moratorio.
        $this->put('/panel/configuracion/mora', ['activa' => '1', 'tasa' => 3, 'gracia' => 5, 'tope' => '', 'punitorio' => 30])
            ->assertRedirect('/panel/configuracion/mora');

        $cliente = Cliente::create(['documento' => '777', 'nombre' => 'Ana', 'apellido' => 'Vera']);
        // 12 cuotas de ₲ 1.500.000; la primera vence el 10/01/2026 (20 días de atraso).
        $this->post('/panel/ventas', [
            'cliente_id' => $cliente->id, 'lote' => '8', 'manzana' => '3', 'fecha_venta' => '2025-12-10',
            'moneda' => 'PYG', 'precio_total' => 18000000, 'entrega_inicial' => 0, 'tasa_interes' => 0,
            'cantidad_cuotas' => 12, 'fecha_primer_vencimiento' => '2026-01-10',
            'mora_tasa' => 3, 'mora_dias_gracia' => 5, 'mora_tope' => '', 'mora_punitorio' => 30,
        ])->assertRedirect();
        $this->venta = Venta::firstOrFail();
    }

    private function pagar(float $monto)
    {
        return $this->post("/panel/ventas/{$this->venta->id}/pagos", ['fecha' => today()->toDateString(), 'monto' => $monto, 'medio' => 'efectivo']);
    }

    public function test_configuracion_y_condiciones(): void
    {
        $this->get('/panel/configuracion/mora')->assertOk()->assertSee('Interés punitorio')->assertSee('name="punitorio" value="30"', false);
        $this->get('/panel/ventas/create')->assertOk()->assertSee('name="mora_punitorio" value="30"', false);

        $this->assertEquals(30, $this->venta->mora_punitorio);
        $this->assertSame('3% del saldo de la cuota · 5 días de gracia · punitorio 30% del moratorio', $this->venta->condicionesMora());
    }

    public function test_el_recargo_suma_el_30_por_ciento_del_moratorio(): void
    {
        // Moratorio: 3% × 1.500.000 = 45.000; punitorio 30% = 13.500.
        $moras = app(Mora::class)->deVenta($this->venta->fresh());
        $cuota1 = $moras->first();

        $this->assertEquals(58500, $cuota1['mora']);
        $this->assertEquals(13500, $cuota1['punitorio']);
    }

    public function test_la_ficha_y_el_cobro_muestran_el_punitorio(): void
    {
        $this->get(route('ventas.show', $this->venta))->assertOk()
            ->assertSee('+ mora ₲ 58.500 (incl. punitorio ₲ 13.500)', false)
            ->assertSee('incl. punitorio ₲ 13.500', false)
            ->assertSee('punitorio 30% del moratorio');

        $this->get(route('pagos.create', $this->venta))->assertOk()
            ->assertSee('interés moratorio ₲ 45.000 + interés punitorio ₲ 13.500', false)
            ->assertSee('"pun":13500', false)
            ->assertSee('incl. interés punitorio');
    }

    public function test_el_pago_guarda_moratorio_y_punitorio_y_el_recibo_los_separa(): void
    {
        $this->pagar(1558500)->assertSessionHasNoErrors();

        $pago = Pago::sole();
        $this->assertEquals(1500000, $pago->monto);
        $this->assertEquals(58500, $pago->mora);
        $this->assertEquals(13500, $pago->punitorio);
        $this->assertEquals(45000, $pago->moratorio());
        $this->assertEquals(0, app(Mora::class)->totalDeVenta($this->venta->fresh()));

        $this->get(route('pagos.recibo', $pago))->assertOk()
            ->assertSee('Int. moratorio cuota 1')->assertSee('45.000')
            ->assertSee('Int. punitorio cuota 1')->assertSee('13.500')
            ->assertSee('1.558.500');
    }

    public function test_pago_que_no_cubre_todo_el_recargo_reparte_proporcional(): void
    {
        // 13.000 de 58.500: 30/130 es punitorio → 3.000.
        $this->pagar(13000)->assertSessionHasNoErrors();

        $pago = Pago::sole();
        $this->assertEquals(0, $pago->monto);
        $this->assertEquals(13000, $pago->mora);
        $this->assertEquals(3000, $pago->punitorio);
        $this->assertEquals(45500, app(Mora::class)->totalDeVenta($this->venta->fresh()));
    }

    public function test_aplicar_a_ventas_existentes_y_cero_sin_punitorio(): void
    {
        $this->put('/panel/configuracion/mora', ['activa' => '1', 'tasa' => 3, 'gracia' => 5, 'tope' => '', 'punitorio' => 0, 'aplicar_existentes' => '1']);

        $this->assertEquals(0, $this->venta->fresh()->mora_punitorio);
        $this->assertEquals(45000, app(Mora::class)->totalDeVenta($this->venta->fresh()));
    }
}
