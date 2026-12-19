<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Role;
use App\Models\Seguimiento;
use App\Models\User;
use App\Models\Venta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeguimientoTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private Venta $venta;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::first());
        $cliente = Cliente::create(['documento' => '123', 'nombre' => 'Ana', 'apellido' => 'López']);
        $this->post(route('ventas.store'), [
            'cliente_id' => $cliente->id, 'lote' => '10', 'manzana' => '1', 'fecha_venta' => '2026-01-05',
            'moneda' => 'USD', 'precio_total' => 6000, 'entrega_inicial' => 0, 'tasa_interes' => 0,
            'cantidad_cuotas' => 12, 'fecha_primer_vencimiento' => '2026-02-10',
        ])->assertSessionHasNoErrors();
        $this->venta = Venta::firstOrFail();
    }

    public function test_registra_y_muestra_el_seguimiento(): void
    {
        $this->post(route('seguimientos.store', $this->venta), ['fecha' => now()->toDateString(), 'descripcion' => 'Se comprometió a pagar el viernes.'])
            ->assertRedirect(route('ventas.show', $this->venta).'#seguimiento');

        $s = Seguimiento::firstOrFail();
        $this->assertSame(User::first()->id, $s->user_id);

        $this->get(route('ventas.show', $this->venta))
            ->assertOk()
            ->assertSee('data-tab="seguimiento"', false)
            ->assertSee('Se comprometió a pagar el viernes.');
    }

    public function test_valida_fecha_y_descripcion(): void
    {
        $this->post(route('seguimientos.store', $this->venta), ['fecha' => now()->addDay()->toDateString(), 'descripcion' => ''])
            ->assertSessionHasErrors(['fecha', 'descripcion']);
        $this->assertSame(0, Seguimiento::count());
    }

    public function test_solo_el_autor_o_un_admin_puede_eliminar(): void
    {
        $dev = User::create(['name' => 'Dev', 'email' => 'dev@x.com', 'password' => 'secreto123', 'active' => true,
            'role_id' => Role::firstOrCreate(['slug' => 'operador'], ['name' => 'Operador'])->id]);
        $dev->sincronizarEmpresas([\App\Support\Empresa::LA_RESERVA]);
        $delAdmin = $this->venta->seguimientos()->create(['fecha' => '2026-03-01', 'descripcion' => 'Nota admin', 'user_id' => User::first()->id]);

        $this->actingAs($dev)->delete(route('seguimientos.destroy', $delAdmin))->assertForbidden();

        $propio = $this->venta->seguimientos()->create(['fecha' => '2026-03-02', 'descripcion' => 'Nota dev', 'user_id' => $dev->id]);
        $this->delete(route('seguimientos.destroy', $propio))->assertRedirect();

        $this->actingAs(User::first())->delete(route('seguimientos.destroy', $delAdmin))->assertRedirect();
        $this->assertSame(0, Seguimiento::count());
    }
}
