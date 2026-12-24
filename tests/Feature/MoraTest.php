<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Cuota;
use App\Models\Pago;
use App\Models\Role;
use App\Models\User;
use App\Models\Venta;
use App\Services\Mora;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MoraTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private Venta $venta;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-01-30 10:00');
        $this->actingAs(User::first());

        // Mora fija del 3% del saldo de la cuota, 5 días de gracia, sin tope.
        $this->put('/panel/configuracion/mora', ['activa' => '1', 'tasa' => 3, 'gracia' => 5, 'tope' => ''])
            ->assertRedirect('/panel/configuracion/mora');

        $cliente = Cliente::create(['documento' => '555', 'nombre' => 'Rosa', 'apellido' => 'Gómez', 'telefono' => '0981 555']);
        // 12 cuotas de ₲ 1.500.000, la primera vence el 10/01/2026.
        $this->post('/panel/ventas', [
            'cliente_id' => $cliente->id, 'lote' => '7', 'manzana' => '3', 'fecha_venta' => '2025-12-10',
            'moneda' => 'PYG', 'precio_total' => 18000000, 'entrega_inicial' => 0, 'tasa_interes' => 0,
            'cantidad_cuotas' => 12, 'fecha_primer_vencimiento' => '2026-01-10',
            'mora_tasa' => 3, 'mora_dias_gracia' => 5, 'mora_tope' => '',
        ])->assertRedirect();
        $this->venta = Venta::firstOrFail();
    }

    private function moraPendiente(): float
    {
        return app(Mora::class)->totalDeVenta($this->venta->fresh());
    }

    private function pagar(float $monto, array $extra = [])
    {
        return $this->post("/panel/ventas/{$this->venta->id}/pagos", [
            'fecha' => today()->toDateString(), 'monto' => $monto, 'medio' => 'efectivo', ...$extra,
        ]);
    }

    private function cuota(int $n): Cuota
    {
        return $this->venta->cuotas()->where('numero', $n)->first();
    }

    public function test_parametros_y_condiciones_de_la_venta(): void
    {
        $this->get('/panel/configuracion/mora')->assertOk()->assertSee('Parámetros de mora')->assertSee('Cobrar mora por atraso');
        $this->get('/panel/ventas/create')->assertOk()->assertSee('name="mora_tasa" value="3"', false);

        $this->assertEquals(3, $this->venta->mora_tasa);
        $this->assertSame(5, $this->venta->mora_dias_gracia);
        $this->assertSame('3% del saldo de la cuota · 5 días de gracia', $this->venta->condicionesMora());
    }

    public function test_solo_admin_configura_la_mora(): void
    {
        $dev = User::factory()->conEmpresas()->create(['role_id' => Role::firstOrCreate(['slug' => 'operador'], ['name' => 'Operador'])->id]);
        $this->actingAs($dev)->get('/panel/configuracion/mora')->assertForbidden();
    }

    public function test_mora_fija_con_gracia_y_tope(): void
    {
        // 3% × 1.500.000, una sola vez (no importa cuántos días de atraso).
        $this->assertEquals(45000, $this->moraPendiente());

        $this->travelTo('2026-02-14');
        $this->assertEquals(45000, $this->moraPendiente()); // más días, misma mora

        $this->travelTo('2026-02-16');
        $this->assertEquals(90000, $this->moraPendiente()); // venció también la cuota 2

        $this->travelTo('2026-01-15');
        $this->assertEquals(0, $this->moraPendiente()); // todavía dentro de la gracia

        $this->travelTo('2026-01-30');
        $this->venta->update(['mora_tope' => 1]); // máx. 1% de la cuota
        $this->assertEquals(15000, $this->moraPendiente());
    }

    public function test_aplicar_a_ventas_existentes_y_desactivar(): void
    {
        $this->venta->update(['mora_tasa' => 0]);
        $this->assertEquals(0, $this->moraPendiente());

        $this->put('/panel/configuracion/mora', ['activa' => '1', 'tasa' => 6, 'gracia' => 0, 'aplicar_existentes' => '1'])
            ->assertSessionHas('success');
        $this->assertEquals(6, $this->venta->fresh()->mora_tasa);
        $this->assertEquals(90000, $this->moraPendiente()); // 6% × 1.500.000

        // Apagada: no se calcula y no se puede cobrar más que el saldo.
        $this->put('/panel/configuracion/mora', ['tasa' => 6, 'gracia' => 0]);
        $this->assertEquals(0, $this->moraPendiente());
        $this->pagar(18000001)->assertSessionHasErrors('monto');
    }

    public function test_el_pago_cubre_primero_la_mora(): void
    {
        $this->pagar(1545000)->assertSessionHasNoErrors();

        $pago = Pago::first();
        $this->assertEquals(1500000, $pago->monto);
        $this->assertEquals(45000, $pago->mora);
        $this->assertEquals(1545000, $pago->total());
        $this->assertSame(Cuota::PAGADA, $this->cuota(1)->estado);
        $this->assertEquals(0, $this->moraPendiente());

        $this->get("/panel/pagos/{$pago->id}/recibo")->assertOk()
            ->assertSee('Mora cuota 1')->assertSee('45.000')->assertSee('1.545.000');
    }

    public function test_pago_parcial_despues_del_vencimiento(): void
    {
        // Paga la mora y 500.000 de la cuota.
        $this->pagar(545000)->assertSessionHasNoErrors();
        $this->assertSame(Cuota::PARCIAL, $this->cuota(1)->estado);
        $this->assertEquals(0, $this->moraPendiente());

        // La mora ya se cobró: no vuelve a correr por el saldo que falta.
        $this->travelTo('2026-02-09');
        $this->assertEquals(0, $this->moraPendiente());
    }

    public function test_pago_parcial_antes_del_vencimiento_reduce_la_base(): void
    {
        // Pagó 500.000 dentro de los días de gracia: la mora es 3% del 1.000.000 que quedó.
        $this->pagar(500000, ['fecha' => '2026-01-12'])->assertSessionHasNoErrors();
        $this->assertEquals(30000, $this->moraPendiente());
    }

    public function test_si_no_alcanza_para_la_mora_la_cuota_no_se_toca(): void
    {
        $this->pagar(10000)->assertSessionHasNoErrors();

        $pago = Pago::with('cuotas')->first();
        $this->assertEquals(0, $pago->monto);
        $this->assertEquals(10000, $pago->mora);
        $this->assertSame('N° 1 (solo mora)', $pago->detalleCuotas());
        $this->assertSame(Cuota::PENDIENTE, $this->cuota(1)->estado);
        $this->assertEquals(35000, $this->moraPendiente());
    }

    public function test_no_acepta_mas_de_lo_adeudado(): void
    {
        $this->pagar(18045001)->assertSessionHasErrors('monto');
        $this->pagar(18045000)->assertSessionHasNoErrors();
        $this->assertEquals(0, $this->venta->fresh()->saldoPendiente());
    }

    public function test_condonacion(): void
    {
        $this->pagar(1500000, ['condonar' => 50000])->assertSessionHasErrors('condonar');
        // Sin motivo también se acepta (es opcional).
        $this->pagar(1, ['condonar' => 1])->assertSessionHasNoErrors();
        Pago::query()->get()->each(fn ($p) => $this->post("/panel/pagos/{$p->id}/anular", ['motivo' => 'prueba']));

        $this->pagar(1500000, ['condonar' => 45000, 'motivo_condonacion' => 'Acuerdo con el cliente'])->assertSessionHasNoErrors();
        $pago = Pago::activos()->first();
        $this->assertEquals(0, $pago->mora);
        $this->assertEquals(45000, $pago->mora_condonada);
        $this->assertSame(Cuota::PAGADA, $this->cuota(1)->estado);
        $this->assertEquals(0, $this->moraPendiente());
        $this->get("/panel/pagos/{$pago->id}/recibo")->assertSee('Descuento de mora')->assertSee('Acuerdo con el cliente');
    }

    public function test_solo_admin_condona(): void
    {
        $dev = User::factory()->conEmpresas()->create(['role_id' => Role::firstOrCreate(['slug' => 'operador'], ['name' => 'Operador'])->id]);
        $this->actingAs($dev);
        $this->pagar(1500000, ['condonar' => 45000, 'motivo_condonacion' => 'x'])->assertForbidden();
        $this->assertSame(0, Pago::count());
    }

    public function test_anular_el_pago_devuelve_la_mora(): void
    {
        $this->pagar(1545000);
        $this->post('/panel/pagos/'.Pago::first()->id.'/anular', ['motivo' => 'Error'])->assertRedirect();

        $this->assertSame(Cuota::PENDIENTE, $this->cuota(1)->estado);
        $this->assertEquals(45000, $this->moraPendiente());
    }

    public function test_pantallas_muestran_la_mora(): void
    {
        $this->get("/panel/ventas/{$this->venta->id}/pagos/create")->assertOk()
            ->assertSee('de mora por atraso')->assertSee('Descuento de mora')->assertSee('"mora":45000', false);

        $this->getJson("/panel/ventas/{$this->venta->id}/pagos/mora?fecha=2026-01-20")->assertOk()
            ->assertJsonPath('0.mora', 45000)->assertJsonPath('0.dias', 10);

        $this->get("/panel/ventas/{$this->venta->id}")->assertOk()
            ->assertSee('3% del saldo de la cuota · 5 días de gracia')->assertSee('+ mora ₲ 45.000');
        $this->get("/panel/ventas/{$this->venta->id}/extracto")->assertOk()->assertSee('Mora por atraso');
        $this->get('/panel')->assertOk()->assertSee('+ mora ₲ 45.000');
        $this->get('/panel/reportes/morosos')->assertOk()->assertSee('₲ 45.000');
        $this->get("/panel/reportes/clientes/{$this->venta->cliente_id}")->assertOk()->assertSee('+ mora ₲ 45.000');
        $this->get("/panel/reportes/clientes/{$this->venta->cliente_id}/extracto")->assertOk()->assertSee('₲ 45.000');

        $filas = $this->filasExcel($this->get('/panel/reportes/morosos?exportar=excel'));
        $this->assertFilaExcel('|PYG|1500000|45000|1545000|', $filas);
    }
}
