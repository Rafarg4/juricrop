<?php

namespace Tests\Feature;

use App\Models\Ajuste;
use App\Models\Cliente;
use App\Models\User;
use App\Models\Venta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MoraFijaMigracionTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_fija_mora_en_11_29_y_punitorio_30_en_ajustes_y_ventas(): void
    {
        $this->actingAs(User::first());
        $this->put('/panel/configuracion/mora', ['activa' => '1', 'tasa' => 3, 'gracia' => 5, 'tope' => 50, 'punitorio' => 10]);

        $cliente = Cliente::create(['documento' => '777', 'nombre' => 'Ana', 'apellido' => 'Vera']);
        $this->post('/panel/ventas', [
            'cliente_id' => $cliente->id, 'lote' => '8', 'manzana' => '3', 'fecha_venta' => '2025-12-10',
            'moneda' => 'PYG', 'precio_total' => 18000000, 'entrega_inicial' => 0, 'tasa_interes' => 0,
            'cantidad_cuotas' => 12, 'fecha_primer_vencimiento' => '2026-01-10',
            'mora_tasa' => 1.143, 'mora_dias_gracia' => 5, 'mora_tope' => 50, 'mora_punitorio' => 10,
        ])->assertRedirect();
        Venta::firstOrFail()->update(['estado' => 'cancelada']); // también las no activas

        (require database_path('migrations/2026_12_24_000001_mora_fija_11_29_y_punitorio_30.php'))->up();

        $ajustes = Ajuste::todos();
        $this->assertEquals(11.29, $ajustes['mora_tasa_mensual']);
        $this->assertEquals(30, $ajustes['mora_punitorio']);

        $venta = Venta::firstOrFail();
        $this->assertEquals(11.29, $venta->mora_tasa);
        $this->assertEquals(30, $venta->mora_punitorio);
        // Días de gracia y tope no cambian.
        $this->assertEquals(5, $venta->mora_dias_gracia);
        $this->assertEquals(50, $venta->mora_tope);

        // Las ventas nuevas toman los valores generales.
        $this->get('/panel/ventas/create')->assertOk()
            ->assertSee('name="mora_tasa" value="11.29"', false)
            ->assertSee('name="mora_punitorio" value="30"', false);
    }
}
