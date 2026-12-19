<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Cuota;
use App\Models\Pago;
use App\Models\Role;
use App\Models\User;
use App\Models\Venta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PagoTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private Venta $venta;

    protected function setUp(): void
    {
        parent::setUp();
        $cliente = Cliente::create(['documento' => '123', 'nombre' => 'Tomasz', 'apellido' => 'Lukasiak']);
        $this->actingAs(User::first());
        $this->post('/panel/ventas', [
            'cliente_id' => $cliente->id, 'lote' => '22', 'manzana' => '9', 'fecha_venta' => '2024-06-05',
            'moneda' => 'USD', 'precio_total' => 36200, 'entrega_inicial' => 2000, 'tasa_interes' => 0,
            'cantidad_cuotas' => 60, 'fecha_primer_vencimiento' => '2024-07-15',
        ]);
        $this->venta = Venta::firstOrFail();
    }

    private function pagar(float $monto, array $extra = [])
    {
        return $this->post("/panel/ventas/{$this->venta->id}/pagos", [
            'fecha' => '2024-08-12', 'monto' => $monto, 'medio' => 'deposito', 'banco' => 'Zeta', 'comprobante' => '6614', ...$extra,
        ]);
    }

    private function cuota(int $n): Cuota
    {
        return $this->venta->cuotas()->where('numero', $n)->first();
    }

    public function test_formulario_de_pago(): void
    {
        $this->get("/panel/ventas/{$this->venta->id}/pagos/create")->assertOk()
            ->assertSee('Registrar pago')->assertSee('data-fill="vencido"', false)->assertSee('"n":1', false);
    }

    public function test_pago_que_cubre_varias_cuotas_y_una_parcial(): void
    {
        // 570 + 570 + 380 → cuotas 1 y 2 pagadas, la 3 parcial con saldo 190
        $this->pagar(1520)->assertRedirect("/panel/ventas/{$this->venta->id}");

        $this->assertSame(Cuota::PAGADA, $this->cuota(1)->estado);
        $this->assertSame(Cuota::PAGADA, $this->cuota(2)->estado);
        $this->assertSame(Cuota::PARCIAL, $this->cuota(3)->estado);
        $this->assertEquals(190, $this->cuota(3)->saldo());
        $this->assertSame('2024-08-12', $this->cuota(1)->fecha_pago->toDateString());

        $pago = Pago::first();
        $this->assertSame('N° 1, N° 2, N° 3 (parcial)', $pago->load('cuotas')->detalleCuotas());

        // El siguiente pago completa primero la cuota parcial.
        $this->pagar(190, ['fecha' => '2024-09-01']);
        $this->assertSame(Cuota::PAGADA, $this->cuota(3)->estado);
        $this->assertSame(Cuota::PENDIENTE, $this->cuota(4)->estado);
        $this->assertEquals(34200 - 1710, $this->venta->saldoPendiente());
    }

    public function test_no_acepta_mas_que_el_saldo_ni_fechas_futuras(): void
    {
        $this->pagar(34200.01)->assertSessionHasErrors('monto');
        $this->pagar(570, ['fecha' => today()->addDay()->toDateString()])->assertSessionHasErrors('fecha');
        $this->pagar(570, ['medio' => 'bitcoin'])->assertSessionHasErrors('medio');
        $this->assertSame(0, Pago::count());

        $this->pagar(34200)->assertSessionHasNoErrors();
        $this->assertSame('finalizada', $this->venta->fresh()->situacion());
        $this->get("/panel/ventas/{$this->venta->id}/pagos/create")->assertRedirect("/panel/ventas/{$this->venta->id}");
    }

    public function test_anular_pago_recalcula_las_cuotas(): void
    {
        $this->pagar(570);
        $this->pagar(760, ['fecha' => '2024-09-10']); // cuota 2 completa + 190 de la 3
        $segundo = Pago::latest('id')->first();

        $antes = $this->venta->saldoPendiente();
        $recibo = "/panel/pagos/{$segundo->id}/recibo";
        $this->get($recibo)->assertSee('Anular pago'); // el admin puede anular desde el recibo

        // Vuelve a la pantalla desde donde se anuló, e informa el saldo restituido.
        $this->from($recibo)->post("/panel/pagos/{$segundo->id}/anular", ['motivo' => 'Depósito rechazado'])
            ->assertRedirect($recibo)
            ->assertSessionHas('success', fn ($m) => str_contains($m, 'se devolvieron US$ 760,00 al saldo'));
        $this->assertEquals($antes + 760, $this->venta->saldoPendiente());
        $this->get($recibo)->assertSee('PAGO ANULADO')->assertSee('class="marca"', false)->assertDontSee('Anular pago');

        $this->assertNotNull($segundo->fresh()->anulado_at);
        $this->assertSame(Cuota::PAGADA, $this->cuota(1)->estado);
        $this->assertSame(Cuota::PENDIENTE, $this->cuota(2)->estado);
        $this->assertNull($this->cuota(2)->fecha_pago);
        $this->assertSame(Cuota::PENDIENTE, $this->cuota(3)->estado);

        // El recibo anulado sigue visible, con su marca.
        $this->get("/panel/pagos/{$segundo->id}/recibo")->assertOk()->assertSee('ANULADO')->assertSee('Depósito rechazado');
    }

    public function test_anular_requiere_motivo_y_ser_administrador(): void
    {
        $this->pagar(570);
        $pago = Pago::first();

        $this->post("/panel/pagos/{$pago->id}/anular", [])->assertSessionHasErrors('motivo');

        $dev = User::factory()->conEmpresas()->create(['role_id' => Role::firstOrCreate(['slug' => 'operador'], ['name' => 'Operador'])->id]);
        $this->actingAs($dev)->post("/panel/pagos/{$pago->id}/anular", ['motivo' => 'x'])->assertForbidden();
        $this->assertNull($pago->fresh()->anulado_at);
    }

    public function test_recibo_y_ficha(): void
    {
        $this->pagar(1520.5, ['observacion' => 'Recibo manual 113']);
        $pago = Pago::first();

        $this->get("/panel/pagos/{$pago->id}/recibo")->assertOk()
            ->assertSee('N° 000001')
            ->assertSee('RECIBO DE PAGO')
            ->assertSee('1.520,50')
            ->assertSee('Cuota 3/60 (parcial)')
            ->assertSee('Mil quinientos veinte dólares con 50/100')
            ->assertSee('Lote 22 · Manzana 9')
            ->assertSee('US$ 32.679,50'); // saldo tras el pago

        $this->get("/panel/ventas/{$this->venta->id}")->assertOk()
            ->assertSee('Historial de pagos')->assertSee('Recibo manual 113')->assertSee('Registrar pago');
    }

    public function test_extracto_de_la_venta(): void
    {
        $this->pagar(1520, ['observacion' => 'Recibo manual 113']);
        $this->pagar(570, ['fecha' => '2024-09-01']);
        $this->post('/panel/pagos/'.Pago::latest('id')->value('id').'/anular', ['motivo' => 'error']);

        $this->get("/panel/ventas/{$this->venta->id}")->assertSee(route('ventas.extracto', $this->venta));
        $this->get('/panel/ventas')->assertSee(route('ventas.extracto', $this->venta));

        $this->get("/panel/ventas/{$this->venta->id}/extracto")->assertOk()
            ->assertSee('Estado de cuenta')
            ->assertSee('V-'.str_pad((string) $this->venta->id, 6, '0', STR_PAD_LEFT))
            ->assertSee('Lukasiak')
            ->assertSee('60 cuotas de US$ 570,00')
            ->assertSee('Entrega inicial')
            ->assertSee('Recibo manual 113')
            ->assertSee('US$ 3.520,00')          // cobrado: 2.000 entrega + 1.520
            ->assertSee('Cuota N° 1, N° 2, N° 3 (parcial)')
            ->assertDontSee('000002')            // el pago anulado no figura
            ->assertDontSee('Ante cualquier diferencia')
            ->assertDontSee('class="firmas"', false);
    }

    public function test_venta_con_pagos_no_se_puede_eliminar_aunque_esten_anulados(): void
    {
        $this->pagar(570);
        $this->post('/panel/pagos/'.Pago::first()->id.'/anular', ['motivo' => 'error']);

        $this->delete("/panel/ventas/{$this->venta->id}");
        $this->assertModelExists($this->venta);
    }
}
