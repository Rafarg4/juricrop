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
}
