<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Cuota;
use App\Models\Pago;
use App\Models\User;
use App\Models\Venta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ImportarVentaTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private const ARCHIVO = 'database/migraciones/lider-truck-mz1-lote21.json';

    public function test_importa_la_venta_con_sus_pagos_sin_mora(): void
    {
        $this->artisan('ventas:importar', ['archivo' => base_path(self::ARCHIVO)])->assertSuccessful();

        $venta = Venta::with('cuotas')->sole();
        $this->assertSame('Englert - Lider Truck', $venta->cliente->apellido);
        $this->assertTrue($venta->cliente->perteneceA('la-reserva'));
        $this->assertSame(12, $venta->cuotas->count());
        $this->assertEquals(6250, $venta->monto_cuota);

        $this->assertSame(10, $venta->cuotas->where('estado', Cuota::PAGADA)->count());
        $this->assertSame('2026-07-30', $venta->cuotas->firstWhere('numero', 5)->fecha_pago->toDateString());
        $this->assertSame(Cuota::PENDIENTE, $venta->cuotas->firstWhere('numero', 11)->estado);
        $this->assertEquals(12500, $venta->saldoPendiente());

        $this->assertSame(10, Pago::count());
        $this->assertEquals(0, Pago::sum('mora'));

        // Se muestra "Migrado" en lugar del usuario que cargó.
        $this->assertSame('Migrado', $venta->cargadaPor());
        $this->assertSame(10, Pago::where('migrado', true)->count());
        $this->actingAs(User::first());
        $this->get("/panel/ventas/{$venta->id}")->assertOk()->assertSee('por Migrado');
        $this->get(route('pagos.recibo', Pago::first()))->assertOk()->assertSee('Atendido por: Migrado');
    }

    public function test_dry_run_no_guarda_y_no_duplica_un_lote(): void
    {
        $this->artisan('ventas:importar', ['archivo' => base_path(self::ARCHIVO), '--dry-run' => true])->assertSuccessful();
        $this->assertSame(0, Venta::count());
        $this->assertSame(0, Cliente::where('documento', '1')->count());

        $this->artisan('ventas:importar', ['archivo' => base_path(self::ARCHIVO)])->assertSuccessful();
        $this->artisan('ventas:importar', ['archivo' => base_path(self::ARCHIVO)])->assertFailed();
        $this->assertSame(1, Venta::count());
        $this->assertSame(10, Pago::count());
    }

    public function test_pagos_de_varias_cuotas_con_mora_cobrada(): void
    {
        $this->artisan('ventas:importar', ['archivo' => base_path('database/migraciones/jacek-josefowicz-mz18-lote4.json')])->assertSuccessful();

        $venta = Venta::with('cuotas')->sole();
        $cuota = fn (int $n) => $venta->cuotas->firstWhere('numero', $n);

        $this->assertEquals(15000, $venta->entrega_inicial);
        $this->assertSame(14, $venta->cuotas->where('estado', Cuota::PAGADA)->count());
        $this->assertSame('2026-11-27', $cuota(10)->fecha_pago->toDateString()); // terminó de pagarse con la transferencia
        $this->assertSame(Cuota::PARCIAL, $cuota(15)->estado);
        $this->assertEquals(1301.63, $cuota(15)->saldo());
        $this->assertEquals(16061.63, $venta->saldoPendiente());

        // 5 pagos; el de la transferencia cubre 6 cuotas y trae los intereses como mora.
        $this->assertSame(5, Pago::count());
        $transferencia = Pago::whereDate('fecha', '2026-11-27')->sole();
        $this->assertEquals(6942.99, $transferencia->monto);
        $this->assertEquals(668.03, $transferencia->mora);
        $this->assertSame(6, $transferencia->cuotas()->count());
        $this->assertEquals(1.143, $venta->mora_tasa);
        $this->assertSame(0, $venta->mora_dias_gracia);
    }

    public function test_cuotas_pagadas_en_partes_entre_varios_pagos(): void
    {
        $this->artisan('ventas:importar', ['archivo' => base_path('database/migraciones/tomasz-maciej-lukasiak-mz9-lote22.json')])->assertSuccessful();

        $venta = Venta::with('cuotas')->sole();
        $cuota = fn (int $n) => $venta->cuotas->firstWhere('numero', $n);

        $this->assertSame(60, $venta->cuotas->count());
        $this->assertSame(25, $venta->cuotas->where('estado', Cuota::PAGADA)->count());
        // La cuota 3 se pagó entre el 12/08 y el 01/10/2024; la 14 entre el 17/02 y el 19/09/2025.
        $this->assertSame('2024-10-01', $cuota(3)->fecha_pago->toDateString());
        $this->assertSame('2025-09-19', $cuota(14)->fecha_pago->toDateString());
        $this->assertSame(2, \Illuminate\Support\Facades\DB::table('pago_cuota')->where('cuota_id', $cuota(14)->id)->count());
        $this->assertEquals(448.17, $cuota(26)->saldo());
        $this->assertEquals(19828.17, $venta->saldoPendiente());
        $this->assertSame(8, Pago::count());
        $this->assertEquals(222.41, Pago::sum('mora'));
    }

    public function test_cuota_con_decimales_y_pago_parcial_sin_mora(): void
    {
        $this->artisan('ventas:importar', ['archivo' => base_path('database/migraciones/malgorzata-krystyna-nowicka-mz7-lote28.json')])->assertSuccessful();

        $venta = Venta::with('cuotas')->sole();

        $this->assertEquals(721.30, $venta->monto_cuota);
        $this->assertSame(17, $venta->cuotas->where('estado', Cuota::PAGADA)->count());
        $this->assertEquals(336.50, round($venta->cuotas->firstWhere('numero', 18)->saldo(), 2));
        $this->assertEquals(30631.10, $venta->saldoPendiente());
        $this->assertSame(12, Pago::count());
        $this->assertEquals(0, Pago::sum('mora'));
    }
}
