<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Configuración → Migraciones (solo desarrollador). */
class SistemaTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function developer(): User
    {
        return User::factory()->create(['role_id' => Role::where('slug', Role::DEVELOPER)->value('id')]);
    }

    public function test_configuraciones_muestra_el_modulo_de_migraciones(): void
    {
        $this->actingAs($this->developer())->get(route('sistema.index'))->assertOk()
            ->assertSee('Configuraciones')
            ->assertSee(route('sistema.migraciones'))
            ->assertSee('Base de datos al día');
    }

    public function test_lista_las_migraciones_aplicadas(): void
    {
        $masNueva = basename(collect(glob(database_path('migrations/*.php')))->sort()->last(), '.php'); // va primero

        $this->actingAs($this->developer())->get(route('sistema.migraciones'))->assertOk()
            ->assertSee('Base de datos al día')
            ->assertSee($masNueva)
            ->assertSee('Aplicada');
    }

    public function test_detecta_y_aplica_una_pendiente(): void
    {
        $nombre = '2026_12_19_000002_add_rol_carga';
        DB::table('migrations')->where('migration', $nombre)->delete();
        DB::table('roles')->where('slug', 'carga')->delete();

        $this->actingAs($this->developer());
        $this->get(route('sistema.migraciones'))->assertOk()->assertSee('Migración pendiente')->assertSee('Pendiente');

        // Ver SQL no aplica nada.
        $this->post(route('sistema.migraciones.sql'))->assertRedirect(route('sistema.migraciones'))->assertSessionHas('salida');
        $this->assertFalse(DB::table('migrations')->where('migration', $nombre)->exists());
        $this->get(route('sistema.migraciones'))->assertDontSee('no falta nada');

        $this->post(route('sistema.migraciones.migrar'))->assertRedirect(route('sistema.migraciones'))
            ->assertSessionHas('success')
            ->assertSessionHas('salida', fn ($s) => str_contains($s, $nombre));
        $this->assertTrue(DB::table('migrations')->where('migration', $nombre)->exists());
        $this->assertTrue(DB::table('roles')->where('slug', 'carga')->exists());

        // Aviso de que no falta nada.
        $this->get(route('sistema.migraciones'))->assertOk()
            ->assertSee('Todo listo: no falta nada')
            ->assertSee('Se aplicó 1 migración correctamente.');

        // Ejecutar de nuevo sin pendientes también confirma que está al día.
        $this->post(route('sistema.migraciones.migrar'));
        $this->get(route('sistema.migraciones'))->assertSee('No había migraciones pendientes.');
    }

    public function test_sin_pendientes_los_botones_responden_con_un_aviso(): void
    {
        $this->actingAs($this->developer());

        $this->post(route('sistema.migraciones.sql'))->assertRedirect(route('sistema.migraciones'))
            ->assertSessionHas('success', fn ($m) => str_contains($m, 'No hay migraciones pendientes'));
        $this->post(route('sistema.migraciones.migrar'));
        $this->get(route('sistema.migraciones'))->assertSee('Todo listo: no falta nada');
    }

    public function test_lista_paginada(): void
    {
        $total = count(glob(database_path('migrations/*.php')));
        $this->actingAs($this->developer());

        $this->get(route('sistema.migraciones'))->assertOk()->assertSee('Mostrando 1–10 de '.$total);
        $this->get(route('sistema.migraciones', ['page' => (int) ceil($total / 10)]))->assertOk()
            ->assertSee('0001_01_01_000000_create_users_table'); // la más vieja queda al final
    }

    public function test_solo_el_desarrollador_accede(): void
    {
        $this->actingAs(User::first()) // administrador
            ->get(route('sistema.migraciones'))->assertForbidden();
        $this->get(route('sistema.index'))->assertForbidden();
        $this->post(route('sistema.migraciones.migrar'))->assertForbidden();
    }
}
