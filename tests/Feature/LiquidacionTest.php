<?php

namespace Tests\Feature;

use App\Models\Cuota;
use App\Models\Liquidacion;
use App\Models\User;
use App\Models\Venta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LiquidacionTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private Venta $venta;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-20 10:00');
        $this->actingAs(User::first());
        // Venta de Nowicka: 60 cuotas de USD 721,30; pagó hasta la 17 y USD 384,80 de la 18 (vence 15/12/2025).
        $this->artisan('ventas:importar', ['archivo' => base_path('database/migraciones/malgorzata-krystyna-nowicka-mz7-lote28.json')])->assertSuccessful();
        $this->venta = Venta::sole();
    }

    private function liquidar(array $extra = [])
    {
        return $this->post('/panel/liquidaciones', [
            'venta_id' => $this->venta->id,
            'tipo' => 'cancelacion',
            'fecha' => '2026-12-15',
            'fecha_desde' => '2025-12-15',
            'tasa_moratorio' => 11.29,
            'tasa_punitorio' => 30,
            'pagos' => [
                ['concepto' => 'Pago en dólares', 'moneda' => 'USD', 'importe' => 1450, 'tipo_cambio' => ''],
                ['concepto' => 'Transferencia en guaraníes', 'moneda' => 'PYG', 'importe' => 8600000, 'tipo_cambio' => 6000],
                ['concepto' => '', 'moneda' => 'USD', 'importe' => '', 'tipo_cambio' => ''], // fila vacía: se ignora
            ],
            ...$extra,
        ]);
    }

    public function test_la_venta_se_busca_sin_listar_todas(): void
    {
        $this->get('/panel/liquidaciones/create')->assertOk()->assertSee('Buscá la venta a liquidar')->assertDontSee('Nowicka');
        $this->get('/panel/liquidaciones/create?q=nowic')->assertOk()->assertSee('Nowicka')->assertSee('venta='.$this->venta->id, false);
        $this->get('/panel/liquidaciones/create?q=zzz')->assertOk()->assertSee('Sin resultados');

        // Búsqueda en vivo: solo la lista de resultados, y por varias palabras (nombre + apellido).
        $this->get('/panel/liquidaciones/buscar-ventas?q=malgorzata+nowicka')->assertOk()->assertSee('Nowicka')->assertDontSee('<html', false);
        $this->get('/panel/liquidaciones/buscar-ventas?q=nowicka+zzz')->assertOk()->assertSee('Sin resultados');
        $this->get('/panel/liquidaciones/buscar-ventas')->assertOk()->assertSee('Buscá la venta a liquidar');
    }

    public function test_la_pantalla_muestra_cliente_y_capital_agrupado(): void
    {
        $this->get('/panel/liquidaciones/create?venta='.$this->venta->id)
            ->assertOk()
            ->assertSee('Nowicka')
            ->assertSee('TOTAL CAPITAL – CUOTAS N.º 1 A 60')
            ->assertSee('Capital – cuotas N.º')
            ->assertSee('Pago del ') // los pagos registrados de la venta se listan
            ->assertDontSee('días)')
            ->assertSee('2025-12-15'); // interés desde: vencimiento de la primera cuota impaga
    }

    public function test_calcula_como_la_planilla_y_da_de_baja_la_venta(): void
    {
        $this->liquidar()->assertRedirect();

        $l = Liquidacion::sole();
        // Capital = todas las cuotas por su valor nominal; pagos = los registrados en el sistema + los cargados a mano.
        $cuotas = $this->venta->cuotas;
        $this->assertEquals(round($cuotas->sum('monto'), 2), $l->capital_total);
        $this->assertEquals(round($cuotas->sum('monto_pagado') + 2883.33, 2), $l->pagos_total);
        $sistema = collect($l->pagos)->where('origen', 'sistema');
        $this->assertCount($this->venta->pagos()->activos()->count(), $sistema);
        $this->assertEquals(round($cuotas->sum('monto_pagado'), 2), round($sistema->sum('equivalente'), 2));
        $this->assertEquals(27747.77, $l->capital_pendiente);
        $this->assertSame(365, $l->dias);
        $this->assertEquals(3132.72, $l->interes_moratorio);
        $this->assertEquals(939.82, $l->interes_punitorio);
        $this->assertEquals(4072.54, $l->totalIntereses());
        $this->assertEquals(31820.31, $l->saldo_total);
        $manual = collect($l->pagos)->where('origen', 'manual')->values();
        $this->assertCount(2, $manual);
        $this->assertEquals(1433.33, $manual[1]['equivalente']);

        $this->venta->refresh();
        $this->assertSame('liquidada', $this->venta->estado);
        $this->assertSame('liquidada', $this->venta->situacion());
        // Ya no figura como morosa ni admite pagos.
        $this->assertSame(0, Cuota::vencidas()->count());
        $this->get('/panel/ventas/'.$this->venta->id.'/pagos/create')->assertRedirect('/panel/ventas/'.$this->venta->id);

        $this->get('/panel/liquidaciones/'.$l->id)->assertOk()->assertSee('31.820,31');
        $this->get('/panel/liquidaciones/'.$l->id.'/imprimir')->assertOk()->assertSee('SALDO TOTAL PENDIENTE AL 15/12/2026');
        $this->get('/panel/liquidaciones')->assertOk()->assertSee('Nowicka');
        $this->get('/panel/ventas/'.$this->venta->id)->assertOk()->assertSee('liquidada');
    }

    public function test_refinanciar_precarga_la_venta_nueva(): void
    {
        $this->liquidar();

        $this->get('/panel/ventas/create?refinancia='.Liquidacion::sole()->id)
            ->assertOk()
            ->assertSee('value="31820.31"', false)
            ->assertSee('Refinanciación de la liquidación N° 000001');
    }

    public function test_anular_devuelve_la_venta_a_activa(): void
    {
        $this->liquidar();
        $this->delete('/panel/liquidaciones/'.Liquidacion::sole()->id)->assertRedirect();

        $this->assertSame(0, Liquidacion::count());
        $this->assertSame('activa', $this->venta->refresh()->estado);
        $this->assertGreaterThan(0, Cuota::vencidas()->count());
    }

    public function test_validaciones(): void
    {
        $this->liquidar(['pagos' => [['moneda' => 'PYG', 'importe' => 1000, 'tipo_cambio' => '']]])->assertSessionHasErrors('pagos.0.tipo_cambio');
        $this->liquidar(['fecha_desde' => '2027-01-01'])->assertSessionHasErrors('fecha_desde');
        $this->assertSame(0, Liquidacion::count());

        $this->liquidar();
        $this->liquidar()->assertSessionHas('error'); // ya está liquidada
        $this->assertSame(1, Liquidacion::count());
    }
}
