<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Role;
use App\Models\Seguimiento;
use App\Models\User;
use App\Models\Venta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Rol "Carga de datos": agrega clientes, ventas, pagos y seguimientos, pero no edita ni elimina. */
class RolCargaTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private User $carga;

    protected function setUp(): void
    {
        parent::setUp();
        $this->carga = User::factory()->conEmpresas()->create(['role_id' => Role::where('slug', Role::CARGA)->value('id')]);
    }

    private function venta(): Venta
    {
        $cliente = Cliente::create(['documento' => '123', 'nombre' => 'Ana', 'apellido' => 'López']);
        $this->post(route('ventas.store'), [
            'cliente_id' => $cliente->id, 'lote' => '10', 'manzana' => '1', 'fecha_venta' => '2026-01-05',
            'moneda' => 'USD', 'precio_total' => 6000, 'entrega_inicial' => 0, 'tasa_interes' => 0,
            'cantidad_cuotas' => 12, 'fecha_primer_vencimiento' => '2026-02-10',
        ])->assertSessionHasNoErrors();

        return Venta::firstOrFail();
    }

    public function test_el_rol_existe_y_es_del_sistema(): void
    {
        $rol = Role::where('slug', Role::CARGA)->firstOrFail();
        $this->assertSame('Carga de datos', $rol->name);
        $this->assertTrue($rol->isSystem());
        $this->assertFalse($this->carga->puedeEditar());
        $this->assertTrue(User::first()->puedeEditar());
    }

    public function test_puede_cargar_clientes_ventas_pagos_y_seguimientos(): void
    {
        $this->actingAs($this->carga);

        $this->post(route('clientes.store'), ['documento' => '999', 'nombre' => 'Juan', 'apellido' => 'Pérez'])
            ->assertSessionHasNoErrors()->assertRedirect(route('clientes.index'));
        $this->assertDatabaseHas('clientes', ['documento' => '999']);

        $venta = $this->venta();
        $this->assertSame($this->carga->id, $venta->user_id);

        $this->post(route('pagos.store', $venta), ['fecha' => '2026-02-10', 'monto' => 500, 'medio' => 'efectivo'])
            ->assertSessionHasNoErrors();
        $this->assertSame(1, $venta->pagos()->count());

        $this->post(route('seguimientos.store', $venta), ['fecha' => now()->toDateString(), 'descripcion' => 'Llamado al cliente.'])
            ->assertSessionHasNoErrors();
        $this->assertSame(1, Seguimiento::count());
    }

    public function test_no_puede_editar_ni_eliminar(): void
    {
        $venta = $this->actingAs($this->carga)->venta();
        $cliente = $venta->cliente;
        $propio = $venta->seguimientos()->create(['fecha' => '2026-03-01', 'descripcion' => 'Nota propia', 'user_id' => $this->carga->id]);

        $this->get(route('clientes.edit', $cliente))->assertForbidden();
        $this->put(route('clientes.update', $cliente), ['documento' => '123', 'nombre' => 'X', 'apellido' => 'Y'])->assertForbidden();
        $this->delete(route('clientes.destroy', $cliente))->assertForbidden();

        $this->get(route('ventas.edit', $venta))->assertForbidden();
        $this->put(route('ventas.update', $venta), [])->assertForbidden();
        $this->delete(route('ventas.destroy', $venta))->assertForbidden();

        // Ni siquiera lo que cargó él mismo.
        $this->delete(route('seguimientos.destroy', $propio))->assertForbidden();

        $this->assertModelExists($cliente);
        $this->assertModelExists($venta);
        $this->assertModelExists($propio);
        $this->assertSame('Ana', $cliente->fresh()->nombre);
    }

    public function test_no_ve_botones_de_editar_ni_eliminar(): void
    {
        $venta = $this->actingAs($this->carga)->venta();

        $this->get(route('ventas.show', $venta))->assertOk()
            ->assertSee('Registrar pago')
            ->assertDontSee(route('ventas.edit', $venta))
            ->assertDontSee(route('ventas.destroy', $venta).'"', false);
        $this->get(route('ventas.index'))->assertOk()->assertDontSee(route('ventas.edit', $venta));
        $this->get(route('clientes.index'))->assertOk()
            ->assertSee('López')
            ->assertDontSee(route('clientes.edit', $venta->cliente))
            ->assertDontSee(route('clientes.destroy', $venta->cliente).'"', false);

        // Y no administra usuarios.
        $this->get(route('users.index'))->assertForbidden();
    }
}
