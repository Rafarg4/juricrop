<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Pago;
use App\Models\User;
use App\Models\Venta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VentaCanceladaTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private Venta $venta;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-01-05 10:00');
        $this->actingAs(User::first());
        $this->put('/panel/configuracion/mora', ['tasa' => 0, 'gracia' => 0]); // sin mora

        $cliente = Cliente::create(['documento' => '999', 'nombre' => 'Luis', 'apellido' => 'Benítez']);
        // 2 cuotas de ₲ 1.000.000
        $this->post('/panel/ventas', [
            'cliente_id' => $cliente->id, 'lote' => '1', 'manzana' => '1', 'fecha_venta' => '2026-01-01',
            'moneda' => 'PYG', 'precio_total' => 2000000, 'entrega_inicial' => 0, 'tasa_interes' => 0,
            'cantidad_cuotas' => 2, 'fecha_primer_vencimiento' => '2026-02-01',
            'mora_tasa' => 0, 'mora_dias_gracia' => 0, 'mora_tope' => '', 'mora_punitorio' => 0,
        ])->assertRedirect();
        $this->venta = Venta::firstOrFail();
    }

    private function pagar(float $monto)
    {
        return $this->post("/panel/ventas/{$this->venta->id}/pagos", ['fecha' => today()->toDateString(), 'monto' => $monto, 'medio' => 'efectivo']);
    }

    public function test_al_pagar_la_ultima_cuota_la_venta_queda_cancelada(): void
    {
        $this->pagar(1000000)->assertSessionHasNoErrors();
        $this->assertSame('activa', $this->venta->fresh()->estado);

        $this->pagar(1000000)->assertSessionHasNoErrors();
        $venta = $this->venta->fresh();
        $this->assertSame('cancelada', $venta->estado);
        $this->assertSame('finalizada', $venta->situacion());

        $this->get(route('ventas.show', $venta))->assertOk()->assertSee('Cancelada');
        $this->get(route('ventas.index'))->assertOk()->assertSee('Cancelada');
    }

    public function test_si_se_anula_el_ultimo_pago_vuelve_a_activa(): void
    {
        $this->pagar(2000000)->assertSessionHasNoErrors();
        $this->assertSame('cancelada', $this->venta->fresh()->estado);

        $this->post('/panel/pagos/'.Pago::sole()->id.'/anular', ['motivo' => 'Error'])->assertRedirect();
        $this->assertSame('activa', $this->venta->fresh()->estado);
    }

    public function test_la_migracion_cancela_las_ventas_ya_pagadas(): void
    {
        $this->venta->cuotas()->update(['estado' => 'pagada', 'monto_pagado' => 1000000]);
        $this->venta->update(['estado' => 'activa']);

        (require database_path('migrations/2026_12_24_000002_ventas_pagadas_quedan_canceladas.php'))->up();

        $this->assertSame('cancelada', $this->venta->fresh()->estado);
    }
}
