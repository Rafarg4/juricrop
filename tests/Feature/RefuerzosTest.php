<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Cuota;
use App\Models\Pago;
use App\Models\User;
use App\Models\Venta;
use App\Services\PlanDePagos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RefuerzosTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private Cliente $cliente;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-01-05 10:00');
        $this->actingAs(User::first());
        $this->put('/panel/configuracion/mora', ['tasa' => 0, 'gracia' => 0]); // sin mora
        $this->cliente = Cliente::create(['documento' => '888', 'nombre' => 'Alan', 'apellido' => 'Novais']);
    }

    private function crearVenta(array $extra = [])
    {
        return $this->post('/panel/ventas', [
            'cliente_id' => $this->cliente->id, 'lote' => '1, 2 y 3', 'manzana' => '17', 'fecha_venta' => '2026-01-01',
            'moneda' => 'USD', 'precio_total' => 135000, 'entrega_inicial' => 3000, 'tasa_interes' => 0,
            'cantidad_cuotas' => 48, 'fecha_primer_vencimiento' => '2026-02-09',
            'cuota_pactada' => 2979,
            'refuerzos_cantidad' => 4, 'refuerzo_monto' => 5000, 'fecha_primer_refuerzo' => '2026-08-09', 'refuerzo_cada_meses' => 12,
            'mora_tasa' => 0, 'mora_dias_gracia' => 0, 'mora_tope' => '', 'mora_punitorio' => 0,
            ...$extra,
        ]);
    }

    public function test_plan_con_cuota_pactada_y_refuerzos(): void
    {
        $plan = PlanDePagos::generar(132000, 0, 48, '2024-10-09', 2, ['cantidad' => 4, 'monto' => 5000, 'primera' => '2025-08-09', 'cada_meses' => 12], 2979);

        $this->assertCount(52, $plan);
        $this->assertSame(range(1, 52), array_column($plan, 'numero'));
        $this->assertEquals(2979, PlanDePagos::montoCuota($plan));
        $this->assertEquals(165992 - 3000, array_sum(array_column($plan, 'monto')));
        $this->assertEquals(132000, round(array_sum(array_column($plan, 'capital')), 2));
        $this->assertEquals(30992, round(array_sum(array_column($plan, 'interes')), 2));
        $this->assertEquals(0, end($plan)['saldo_capital']);

        // El 1° refuerzo (09/08/2025) va justo después de la cuota 11, que vence el mismo día.
        $this->assertSame(['cuota', 11, '2025-08-09'], [$plan[10]['tipo'], $plan[10]['orden'], $plan[10]['fecha_vencimiento']]);
        $this->assertSame(['refuerzo', 1, '2025-08-09'], [$plan[11]['tipo'], $plan[11]['orden'], $plan[11]['fecha_vencimiento']]);
        $this->assertSame(['refuerzo', 4, '2028-08-09'], [$plan[50]['tipo'], $plan[50]['orden'], $plan[50]['fecha_vencimiento']]);
    }

    public function test_refuerzos_con_tasa_descuentan_capital_de_las_cuotas(): void
    {
        $plan = PlanDePagos::generar(12000, 12, 12, '2026-02-01', 2, ['cantidad' => 1, 'monto' => 2000, 'primera' => '2026-07-15']);

        $this->assertCount(13, $plan);
        $this->assertEquals(12000, round(array_sum(array_column($plan, 'capital')), 2));
        // Cuota francesa sobre 10.000 (12% anual, 12 meses) = 888,49
        $this->assertEquals(888.49, PlanDePagos::montoCuota($plan));
        $this->assertSame('refuerzo', $plan[6]['tipo']); // 15/07 va entre la cuota 6 (01/07) y la 7 (01/08)
        $this->assertEquals(0, end($plan)['saldo_capital']);

        // Sin refuerzos el plan es el de siempre.
        $sin = PlanDePagos::generar(12000, 0, 12, '2026-02-01');
        $this->assertCount(12, $sin);
        $this->assertEquals(1000, $sin[0]['monto']);
        $this->assertSame('cuota', $sin[0]['tipo']);
    }

    public function test_formulario_guarda_refuerzos_y_cuota_pactada(): void
    {
        $this->get('/panel/ventas/create')->assertOk()
            ->assertSee('name="cuota_pactada"', false)->assertSee('name="refuerzos_cantidad"', false);

        $this->crearVenta()->assertSessionHasNoErrors()->assertSessionHas('success', 'Venta registrada: se generaron 48 cuotas y 4 refuerzos.');

        $venta = Venta::sole();
        $this->assertEquals(2979, $venta->monto_cuota);
        $this->assertEquals(2979, $venta->cuota_pactada);
        $this->assertEquals(30992, $venta->total_intereses);
        $this->assertSame(52, $venta->cuotas()->count());
        $this->assertSame(4, $venta->cuotas()->where('tipo', Cuota::REFUERZO)->count());

        $this->get(route('ventas.show', $venta))->assertOk()
            ->assertSee('4 refuerzos de US$ 5.000,00 · anual desde el 09/08/2026')
            ->assertSee('Cuota pactada (intereses US$ 30.992,00)')
            ->assertSee('1° ref.');
        $this->get(route('ventas.extracto', $venta))->assertOk()->assertSee('1° ref.');

        // Al editar (sin pagos) se regenera igual, sin perder los refuerzos.
        $this->put(route('ventas.update', $venta), [
            'cliente_id' => $this->cliente->id, 'lote' => '1, 2 y 3', 'manzana' => '17', 'fecha_venta' => '2026-01-01',
            'moneda' => 'USD', 'precio_total' => 135000, 'entrega_inicial' => 3000, 'tasa_interes' => 0,
            'cantidad_cuotas' => 48, 'fecha_primer_vencimiento' => '2026-02-09', 'cuota_pactada' => 2979,
            'refuerzos_cantidad' => 4, 'refuerzo_monto' => 5000, 'fecha_primer_refuerzo' => '2026-08-09', 'refuerzo_cada_meses' => 12,
        ])->assertSessionHasNoErrors();
        $this->assertSame(52, $venta->cuotas()->count());
    }

    public function test_validaciones(): void
    {
        $this->crearVenta(['refuerzo_monto' => 40000])->assertSessionHasErrors('refuerzo_monto'); // 4 × 40.000 ≥ 132.000
        $this->crearVenta(['cuota_pactada' => 1000])->assertSessionHasErrors('cuota_pactada');   // 48 × 1.000 + 20.000 < 132.000
        $this->crearVenta(['refuerzo_monto' => '', 'fecha_primer_refuerzo' => ''])->assertSessionHasErrors(['refuerzo_monto', 'fecha_primer_refuerzo']);
        $this->assertSame(0, Venta::count());

        // Sin refuerzos ni cuota pactada: como siempre.
        $this->crearVenta(['cuota_pactada' => '', 'refuerzos_cantidad' => 0, 'refuerzo_monto' => '', 'fecha_primer_refuerzo' => ''])
            ->assertSessionHasNoErrors();
        $this->assertEquals(2750, Venta::sole()->monto_cuota);
        $this->assertSame(48, Venta::sole()->cuotas()->count());
    }

    public function test_el_pago_se_aplica_en_orden_de_vencimiento_y_el_recibo_nombra_el_refuerzo(): void
    {
        // 2 cuotas de 1.000 (09/02 y 09/03) y un refuerzo de 2.000 el 20/02.
        $this->crearVenta([
            'precio_total' => 4000, 'entrega_inicial' => 0, 'cantidad_cuotas' => 2, 'cuota_pactada' => '',
            'refuerzos_cantidad' => 1, 'refuerzo_monto' => 2000, 'fecha_primer_refuerzo' => '2026-02-20',
        ])->assertSessionHasNoErrors();
        $venta = Venta::sole();
        $this->assertSame(['1', '1° ref.', '2'], $venta->cuotas->map->etiquetaCorta()->all());

        $this->post("/panel/ventas/{$venta->id}/pagos", ['fecha' => today()->toDateString(), 'monto' => 3000, 'medio' => 'efectivo'])
            ->assertSessionHasNoErrors();

        $pago = Pago::with('cuotas')->sole();
        $this->assertSame('N° 1, 1° refuerzo', $pago->detalleCuotas());
        $this->get(route('pagos.recibo', $pago))->assertOk()->assertSee('1° refuerzo');
        $this->get(route('pagos.create', $venta))->assertOk()->assertSee('"etq":"N\u00b0 2"', false);
    }
}
