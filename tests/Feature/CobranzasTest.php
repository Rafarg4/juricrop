<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Pago;
use App\Models\User;
use App\Models\Venta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CobranzasTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private Venta $usd;

    private Venta $pyg;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-03-20 10:00');
        $this->actingAs(User::first());

        $ana = Cliente::create(['documento' => '111', 'nombre' => 'Ana', 'apellido' => 'López']);
        $jorge = Cliente::create(['documento' => '222', 'nombre' => 'Jorge', 'apellido' => 'Benítez']);

        // USD: cuotas de 500 desde enero → ene, feb y mar(15) vencidas al 20/03
        $this->usd = $this->venta($ana, ['moneda' => 'USD', 'precio_total' => 6000, 'cantidad_cuotas' => 12, 'fecha_primer_vencimiento' => '2026-01-15']);
        // PYG: cuotas de 1.000.000 desde el 25/03 → ninguna vencida, una por vencer este mes
        $this->pyg = $this->venta($jorge, ['moneda' => 'PYG', 'precio_total' => 10000000, 'cantidad_cuotas' => 10, 'fecha_primer_vencimiento' => '2026-03-25']);

        $this->pagar($this->usd, '2026-02-10', 500, ['comprobante' => 'DEP-77']);        // cubre enero (mes anterior)
        $this->pagar($this->usd, '2026-03-05', 200, ['medio' => 'efectivo']);            // parcial de febrero
        $this->pagar($this->pyg, '2026-03-18', 1000000, ['banco' => 'Banco Zeta']);       // adelanta la de marzo
    }

    private function venta(Cliente $c, array $d): Venta
    {
        $this->post('/panel/ventas', ['cliente_id' => $c->id, 'lote' => (string) $c->id, 'manzana' => '1',
            'fecha_venta' => '2025-12-01', 'entrega_inicial' => 0, 'tasa_interes' => 0, ...$d]);

        return Venta::latest('id')->first();
    }

    private function pagar(Venta $v, string $fecha, float $monto, array $extra = []): void
    {
        $this->post("/panel/ventas/{$v->id}/pagos", ['fecha' => $fecha, 'monto' => $monto, 'medio' => 'deposito', ...$extra])
            ->assertSessionHasNoErrors();
    }

    public function test_inicio_muestra_vencidas_y_cobros_del_mes(): void
    {
        $this->get('/panel')->assertOk()
            ->assertSee('Resumen de cobranzas de Marzo 2026')
            ->assertSee('Cuotas vencidas')
            ->assertSee('López, Ana')
            ->assertSee('2 cuotas')                 // feb (parcial) + mar
            ->assertSee('US$ 800,00')               // 300 de feb + 500 de mar
            ->assertSee('desde 15/02/2026')
            ->assertSee('<span class="money-line">US$ 200,00</span><span class="money-line">₲ 1.000.000</span>', false) // cobrado en marzo, por moneda
            ->assertSee('Benítez, Jorge')           // aparece en cobros del mes
            ->assertDontSee('DEP-77');
    }

    public function test_inicio_sin_datos(): void
    {
        Pago::query()->delete();
        \App\Models\Cuota::query()->delete();

        $this->get('/panel')->assertOk()->assertSee('Todo al día')->assertSee('Sin cobros todavía');
    }

    public function test_listado_de_pagos_por_defecto_el_mes_actual(): void
    {
        $this->get('/panel/pagos')->assertOk()->assertSee('title="Anular pago"', false)
            ->assertSee('del 01/03/2026 al 20/03/2026')
            ->assertSee('López, Ana')->assertSee('Benítez, Jorge')
            ->assertDontSee('DEP-77')               // es de febrero
            ->assertSee('US$ 200,00')->assertSee('₲ 1.000.000');
    }

    public function test_filtros_del_listado(): void
    {
        $this->get('/panel/pagos?desde=2026-02-01&hasta=2026-02-28')->assertSee('DEP-77')->assertDontSee('Benítez, Jorge');
        $this->get('/panel/pagos?desde=2026-01-01&q=Benítez')->assertSee('Benítez, Jorge')->assertDontSee('López, Ana');
        $this->get('/panel/pagos?desde=2026-01-01&q=DEP-77')->assertSee('López, Ana')->assertDontSee('Benítez, Jorge');
        $this->get('/panel/pagos?desde=2026-01-01&medio=efectivo')->assertSee('López, Ana')->assertDontSee('Benítez, Jorge');
        $this->get('/panel/pagos?desde=2026-01-01&moneda=PYG')->assertSee('Benítez, Jorge')->assertDontSee('López, Ana');

        $id = Pago::where('monto', 200)->value('id');
        $this->get('/panel/pagos?desde=2026-01-01&q='.$id)->assertSee('López, Ana');

        $this->post("/panel/pagos/{$id}/anular", ['motivo' => 'Error de carga']);
        $this->get('/panel/pagos?desde=2026-03-01&moneda=USD')->assertSee('No hay pagos');
        $this->get('/panel/pagos?desde=2026-03-01&estado=anulados')->assertSee('López, Ana')->assertSee('Anulado');
        $this->get('/panel/pagos?desde=fecha-invalida')->assertOk();
    }

    public function test_nuevo_pago_desde_el_listado(): void
    {
        $this->get('/panel/pagos')->assertSee('Nuevo pago')->assertSee(route('pagos.nuevo'));

        $this->get('/panel/pagos/nuevo')->assertOk()
            ->assertSee('López, Ana')->assertSee('Benítez, Jorge')
            ->assertSee(route('pagos.create', $this->usd))
            ->assertSee('2 vencidas');
        $this->get('/panel/pagos/nuevo?q=Benítez')->assertSee('Benítez, Jorge')->assertDontSee('López, Ana');

        // Una venta totalmente pagada ya no aparece.
        $this->pagar($this->pyg, '2026-03-19', 9000000);
        $this->get('/panel/pagos/nuevo')->assertDontSee('Benítez, Jorge');
    }

    public function test_sin_cobros_no_muestra_tarjeta_vacia(): void
    {
        $this->get('/panel/pagos?desde=2020-01-01&hasta=2020-01-31')->assertOk()
            ->assertSee('No hay pagos')->assertDontSee('Sin cobros en el período');
    }

    public function test_exportar_excel(): void
    {
        $filas = $this->filasExcel($this->get('/panel/pagos?desde=2026-01-01&exportar=excel'));

        $this->assertStringContainsString('Pagos recibidos', $filas[0]);                 // título
        $this->assertStringStartsWith('Recibo|Fecha|Cliente|Documento', $filas[2]);      // encabezados (la fila 3 queda en blanco)
        $this->assertFilaExcel('10/02/2026|López, Ana|111|1|1|N° 1|USD|500|0|0|500|Depósito bancario', $filas);
        $this->assertFilaExcel('|PYG|1000000|', $filas);
        $this->assertFilaExcel('Total USD||2 pagos|||||USD|700|0|0|700', $filas);       // totales por moneda
    }
}
