<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\User;
use App\Models\Venta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReporteTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private Cliente $ana;

    private Cliente $jorge;

    private Cliente $sofia;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-06-20 10:00');
        $this->actingAs(User::first());

        $this->ana = Cliente::create(['documento' => '111', 'nombre' => 'Ana', 'apellido' => 'López', 'telefono' => '0981 111']);
        $this->jorge = Cliente::create(['documento' => '222', 'nombre' => 'Jorge', 'apellido' => 'Benítez']);
        $this->sofia = Cliente::create(['documento' => '333', 'nombre' => 'Sofía', 'apellido' => 'Martínez']);

        // Ana: dos lotes. USD con cuotas desde enero (muy atrasada) y PYG al día.
        $usd = $this->venta($this->ana, '10', ['moneda' => 'USD', 'precio_total' => 12000, 'cantidad_cuotas' => 24, 'fecha_primer_vencimiento' => '2026-01-10']);
        $this->venta($this->ana, '11', ['moneda' => 'PYG', 'precio_total' => 12000000, 'cantidad_cuotas' => 12, 'fecha_primer_vencimiento' => '2026-07-01']);
        $this->pagar($usd, '2026-01-15', 500, ['comprobante' => 'DEP-1']);   // paga enero
        $this->pagar($usd, '2026-03-02', 500, ['comprobante' => 'DEP-2']);   // paga febrero

        // Jorge: una cuota vencida hace 5 días.
        $this->venta($this->jorge, '20', ['moneda' => 'USD', 'precio_total' => 6000, 'cantidad_cuotas' => 12, 'fecha_primer_vencimiento' => '2026-06-15']);

        // Sofía: al día.
        $this->venta($this->sofia, '30', ['moneda' => 'USD', 'precio_total' => 6000, 'cantidad_cuotas' => 12, 'fecha_primer_vencimiento' => '2026-07-15']);
    }

    private function venta(Cliente $c, string $lote, array $d): Venta
    {
        $this->post('/panel/ventas', ['cliente_id' => $c->id, 'lote' => $lote, 'manzana' => '1',
            'fecha_venta' => '2025-12-01', 'entrega_inicial' => 0, 'tasa_interes' => 0, ...$d])->assertSessionHasNoErrors();

        return Venta::latest('id')->first();
    }

    private function pagar(Venta $v, string $fecha, float $monto, array $extra = []): void
    {
        $this->post("/panel/ventas/{$v->id}/pagos", ['fecha' => $fecha, 'monto' => $monto, 'medio' => 'deposito', ...$extra])
            ->assertSessionHasNoErrors();
    }

    public function test_indice_de_reportes(): void
    {
        $this->get('/panel/reportes')->assertOk()
            ->assertSee('Clientes morosos')->assertSee('2 clientes con atraso')
            ->assertSee('Estado de cuenta por cliente');
    }

    public function test_morosos(): void
    {
        // Ana debe mar, abr, may, jun (10/06) = 4 cuotas de 500; atraso desde 10/03 = 102 días.
        $this->get('/panel/reportes/morosos')->assertOk()
            ->assertSee('López, Ana')->assertSee('4 vencidas')->assertSee('102 días')->assertSee('US$ 2.000,00')
            ->assertSee('Benítez, Jorge')->assertSee('5 días')
            ->assertDontSee('Martínez, Sofía')
            ->assertSee('02/03/2026')                // último pago de Ana
            ->assertSeeInOrder(['López, Ana', 'Benítez, Jorge']); // el más atrasado primero

        $this->get('/panel/reportes/morosos?atraso=90')->assertSee('López, Ana')->assertDontSee('Benítez, Jorge');
        $this->get('/panel/reportes/morosos?q=222')->assertSee('Benítez, Jorge')->assertDontSee('López, Ana');
        $this->get('/panel/reportes/morosos?moneda=PYG')->assertSee('Sin morosos');
    }

    public function test_morosos_excel(): void
    {
        $filas = $this->filasExcel($this->get('/panel/reportes/morosos?exportar=excel'));

        $this->assertStringContainsString('Clientes morosos', $filas[0]);
        $this->assertStringStartsWith('Cliente|Documento|Teléfono', $filas[2]);
        $this->assertFilaExcel('López, Ana|111|0981 111|Lote 10 Mz 1|4|10/03/2026|102|USD|2000|0|2000|02/03/2026', $filas);
    }

    public function test_estado_de_cuenta_del_cliente(): void
    {
        $this->get('/panel/reportes/clientes?q=lóp')->assertOk()->assertSee('López, Ana')->assertDontSee('Benítez, Jorge');

        $this->get("/panel/reportes/clientes/{$this->ana->id}")->assertOk()
            ->assertSee('Lote 10 · Mz 1')->assertSee('Lote 11 · Mz 1')     // sus dos ventas
            ->assertSee('US$ 12.000,00')->assertSee('₲ 12.000.000')       // total por moneda
            ->assertSee('Cuotas vencidas')->assertSee('N° 3/24')
            ->assertSee('DEP-1')->assertSee('DEP-2')
            ->assertSee(route('reportes.cliente.extracto', $this->ana));

        // Filtro de pagos por fecha.
        $this->get("/panel/reportes/clientes/{$this->ana->id}?desde=2026-03-01")->assertSee('DEP-2')->assertDontSee('DEP-1');
    }

    public function test_extracto_y_csv_del_cliente(): void
    {
        $this->get("/panel/reportes/clientes/{$this->ana->id}/extracto")->assertOk()
            ->assertSee('Estado de cuenta del cliente')->assertSee('Doc. 111')
            ->assertSee('Ventas del cliente')->assertSee('Cuotas vencidas')->assertSee('Detalle de pagos recibidos')
            ->assertSee('DEP-1')->assertSee('Con atraso');

        $this->get("/panel/reportes/clientes/{$this->sofia->id}/extracto")->assertOk()
            ->assertSee('Al día')->assertSee('No se registraron pagos');

        $filas = $this->filasExcel($this->get("/panel/reportes/clientes/{$this->ana->id}?exportar=excel"));
        $this->assertStringContainsString('Pagos de López, Ana', $filas[0]);
        $this->assertFilaExcel('15/01/2026|10|1|N° 1|USD|500|0|500|Depósito bancario||DEP-1', $filas);
    }

    public function test_cliente_sin_ventas(): void
    {
        $nuevo = Cliente::create(['documento' => '999', 'nombre' => 'Sin', 'apellido' => 'Compras']);

        $this->get("/panel/reportes/clientes/{$nuevo->id}")->assertOk()->assertSee('Este cliente no tiene ventas');
        $this->get("/panel/reportes/clientes/{$nuevo->id}/extracto")->assertOk()->assertSee('El cliente no tiene ventas registradas');
    }
}
