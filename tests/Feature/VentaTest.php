<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Cuota;
use App\Models\User;
use App\Models\Venta;
use App\Services\PlanDePagos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VentaTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private Cliente $cliente;

    protected function setUp(): void
    {
        parent::setUp();
        $this->cliente = Cliente::create(['documento' => '123', 'nombre' => 'Tomasz', 'apellido' => 'Lukasiak']);
        $this->actingAs(User::first());
    }

    /** El caso de la planilla: 36.200 USD, entrega 2.000, 60 cuotas sin interés = 570. */
    private function datos(array $extra = []): array
    {
        return [
            'cliente_id' => $this->cliente->id, 'lote' => '22', 'manzana' => '9', 'superficie' => 1000,
            'fecha_venta' => '2024-06-05', 'moneda' => 'USD', 'precio_total' => 36200,
            'entrega_inicial' => 2000, 'fecha_entrega' => '2024-06-05', 'tasa_interes' => 0,
            'cantidad_cuotas' => 60, 'fecha_primer_vencimiento' => '2024-07-15', ...$extra,
        ];
    }

    public function test_plan_sin_interes(): void
    {
        $plan = PlanDePagos::generar(34200, 0, 60, '2024-07-15');

        $this->assertCount(60, $plan);
        $this->assertSame(570.0, $plan[0]['monto']);
        $this->assertSame(570.0, $plan[59]['monto']);
        $this->assertSame('2029-06-15', $plan[59]['fecha_vencimiento']);
        $this->assertEquals(0, $plan[59]['saldo_capital']);
    }

    public function test_plan_con_interes_sistema_frances(): void
    {
        $plan = PlanDePagos::generar(10000, 12, 12, '2025-01-31');

        $this->assertSame(888.49, $plan[0]['monto']);         // cuota fija 1% mensual
        $this->assertSame(100.0, $plan[0]['interes']);        // 1% de 10.000
        $this->assertEqualsWithDelta(10000, array_sum(array_column($plan, 'capital')), 0.001);
        $this->assertSame('2025-02-28', $plan[1]['fecha_vencimiento']); // sin desbordar el mes
    }

    public function test_guaranies_sin_decimales(): void
    {
        $plan = PlanDePagos::generar(1000000, 0, 3, '2025-01-10', 0);

        $this->assertSame(333333.0, $plan[0]['monto']);
        $this->assertSame(333334.0, $plan[2]['monto']); // la última absorbe el redondeo
    }

    public function test_crear_venta_genera_cuotas_y_muestra_ficha(): void
    {
        $this->get('/panel/ventas')->assertOk()->assertSee('Aún no hay ventas');
        $this->get('/panel/ventas/create')->assertOk()->assertSee('Lukasiak, Tomasz');

        $res = $this->post('/panel/ventas', $this->datos());
        $venta = Venta::firstOrFail();
        $res->assertRedirect("/panel/ventas/{$venta->id}");

        $this->assertSame(60, $venta->cuotas()->count());
        $this->assertEquals(570, $venta->monto_cuota);
        $this->assertEquals(34200, $venta->monto_financiado);
        $this->assertSame(User::first()->id, $venta->user_id);

        $this->get("/panel/ventas/{$venta->id}")->assertOk()
            ->assertSee('Lote 22 · Manzana 9')->assertSee('US$ 36.200,00')->assertSee('60 × US$ 570,00');
        $this->get('/panel/ventas?q=lukas')->assertOk()->assertSee('Lote 22 · Mz 9');
    }

    public function test_listado_muestra_porcentaje_pagado_y_lo_que_falta(): void
    {
        $this->post('/panel/ventas', $this->datos());
        $venta = Venta::first();
        // Pagadas las dos primeras cuotas de 570: cobrado 2.000 + 1.140 = 3.140 de 36.200 (8%).
        $venta->cuotas()->whereIn('numero', [1, 2])->update(['monto_pagado' => 570, 'estado' => Cuota::PAGADA]);

        $this->get('/panel/ventas')->assertOk()
            ->assertSee('Falta pagar')
            ->assertSee('8%')
            ->assertSee('92% restante')
            ->assertSee($venta->dinero(33060))
            ->assertSee('2 de 60 cuotas');

        // Ficha: la tarjeta de porcentaje reemplaza a "Próximo vencimiento"
        $this->get("/panel/ventas/{$venta->id}")->assertOk()
            ->assertSee('8% <span class="stat-avance-falta">pagado</span>', false)
            ->assertSee('falta 92%')
            ->assertSee('2 de 60 cuotas')
            ->assertDontSee('Próximo vencimiento');
    }

    public function test_validaciones(): void
    {
        $this->post('/panel/ventas', $this->datos(['entrega_inicial' => 36200]))->assertSessionHasErrors('entrega_inicial');
        $this->post('/panel/ventas', $this->datos(['moneda' => 'EUR', 'cantidad_cuotas' => 0]))
            ->assertSessionHasErrors(['moneda', 'cantidad_cuotas']);
        $this->post('/panel/ventas', ['cliente_id' => 999])->assertSessionHasErrors(['cliente_id', 'lote', 'precio_total']);
        $this->assertSame(0, Venta::count());
    }

    public function test_editar_regenera_cuotas_si_no_hay_pagos(): void
    {
        $this->post('/panel/ventas', $this->datos());
        $venta = Venta::first();
        $this->get("/panel/ventas/{$venta->id}/edit")->assertOk();

        $this->put("/panel/ventas/{$venta->id}", $this->datos(['cantidad_cuotas' => 36, 'tasa_interes' => 10]));

        $venta->refresh();
        $this->assertSame(36, $venta->cuotas()->count());
        $this->assertGreaterThan(0, (float) $venta->total_intereses);
    }

    public function test_con_pagos_no_cambia_condiciones_ni_se_elimina(): void
    {
        $this->post('/panel/ventas', $this->datos());
        $venta = Venta::first();
        $venta->cuotas()->first()->update(['monto_pagado' => 570, 'estado' => Cuota::PAGADA, 'fecha_pago' => '2024-08-12']);

        $this->put("/panel/ventas/{$venta->id}", $this->datos(['cantidad_cuotas' => 10, 'lote' => '23']));
        $this->assertSame(60, $venta->cuotas()->count());
        $this->assertSame('23', $venta->fresh()->lote);

        $this->delete("/panel/ventas/{$venta->id}");
        $this->assertModelExists($venta);

        $this->delete("/panel/clientes/{$this->cliente->id}");
        $this->assertModelExists($this->cliente);
    }

    public function test_situacion_atrasada_y_eliminar_sin_pagos(): void
    {
        $this->post('/panel/ventas', $this->datos()); // vencimientos 2024-2029: hay cuotas vencidas
        $venta = Venta::first();
        $this->assertSame('atrasada', $venta->situacion());
        $this->get("/panel/ventas/{$venta->id}")->assertSee('cuotas vencidas');

        $this->delete("/panel/ventas/{$venta->id}")->assertRedirect('/panel/ventas');
        $this->assertModelMissing($venta);
        $this->assertSame(0, Cuota::count());
    }
}
