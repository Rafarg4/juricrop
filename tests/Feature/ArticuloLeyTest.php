<?php

namespace Tests\Feature;

use App\Models\ArticuloLey;
use App\Models\Comentario;
use App\Models\Role;
use App\Models\User;
use App\Support\Empresa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class ArticuloLeyTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private string $publicTemporal;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::first());

        // Los documentos subidos van a una carpeta temporal: nunca se toca public/ real.
        $this->publicTemporal = sys_get_temp_dir().'/articulos_test_'.uniqid();
        File::ensureDirectoryExists($this->publicTemporal);
        foreach (['css', 'js'] as $carpeta) { // el layout lee su fecha de modificación
            File::copyDirectory(base_path('public/'.$carpeta), $this->publicTemporal.'/'.$carpeta);
        }
        $this->app->usePublicPath($this->publicTemporal);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->publicTemporal);
        parent::tearDown();
    }

    private function enJuridico(): static
    {
        $this->post(route('empresa.cambiar'), ['empresa' => Empresa::JURIDICO])->assertRedirect();

        return $this;
    }

    private function datos(array $extra = []): array
    {
        return [
            'nombre' => 'Derecho Laboral: Novedades',
            'descripcion' => "Primer párrafo.\nSegundo párrafo.",
            'abogado' => 'Abg. Prueba',
            'estado' => 'ACTIVO',
            'fecha_creacion' => '2026-12-21T10:30',
            ...$extra,
        ];
    }

    public function test_la_migracion_importa_articulos_y_comentarios(): void
    {
        $this->assertSame(4, ArticuloLey::count());

        $a = ArticuloLey::findOrFail(4);
        $this->assertStringStartsWith('PROPIEDAD INTELECTUAL', $a->nombre);
        $this->assertSame('César Armando Villanueva López', $a->abogado);
        $this->assertSame('2026-09-17 11:48:44', $a->fecha_creacion->format('Y-m-d H:i:s'));
        $this->assertStringEndsWith('/documento_articulos/1789656524_PROPIEDAD%20INTELECTUAL%20SEMILLITAS%20T%20CONSTITUCION%20NACIONAL.pdf', $a->documento_url);
        $this->assertSame('2025-09-28 00:00:00', ArticuloLey::findOrFail(1)->fecha_creacion->format('Y-m-d H:i:s'));
        $this->assertSame('INACTIVO', ArticuloLey::findOrFail(1)->estado);

        $this->assertSame(9, Comentario::count());
        $this->assertSame(3, ArticuloLey::findOrFail(2)->comentarios()->count());
        $this->assertSame(4, Comentario::findOrFail(10)->calificacion);
        $this->assertSame(1, Comentario::findOrFail(10)->id_articulos_ley);
    }

    public function test_solo_en_juridico(): void
    {
        $this->get(route('articulos.index'))->assertRedirect(route('dashboard'))->assertSessionHas('error');

        $this->enJuridico()->get(route('articulos.index'))->assertOk()
            ->assertSee('Derecho Comercial: Nuevos Criterios')
            ->assertSee('4 comentarios', false);
        $this->get(route('dashboard'))->assertOk()->assertSee(route('articulos.index'));
    }

    public function test_ver_articulo_con_comentarios_y_promedio(): void
    {
        $this->enJuridico()->get(route('articulos.show', 2))->assertOk()
            ->assertSee('Rodrigo Bogado')
            ->assertSee('Muy interesante el articulo')
            ->assertViewHas('promedio', 4.3) // (5 + 5 + 3) / 3
            ->assertSee(route('comentarios.destroy', 3));
    }

    public function test_cargar_editar_y_eliminar_con_documento(): void
    {
        $this->enJuridico();

        $this->post(route('articulos.store'), $this->datos(['documento' => UploadedFile::fake()->create('Mi Escrito Final.pdf', 50, 'application/pdf')]))
            ->assertRedirect();
        $articulo = ArticuloLey::where('nombre', 'Derecho Laboral: Novedades')->firstOrFail();
        $this->assertSame(5, $articulo->id);
        $this->assertMatchesRegularExpression('/^\d+_mi_escrito_final\.pdf$/', $articulo->documento);
        $this->assertFileExists(public_path('documento_articulos/'.$articulo->documento));
        $this->assertSame('2026-12-21 10:30', $articulo->fecha_creacion->format('Y-m-d H:i'));

        // Reemplazar el documento borra el anterior.
        $anterior = $articulo->documento;
        sleep(1); // otro timestamp en el nombre
        $this->put(route('articulos.update', $articulo), $this->datos(['estado' => 'INACTIVO', 'documento' => UploadedFile::fake()->create('nuevo.docx', 20)]))
            ->assertRedirect(route('articulos.show', $articulo));
        $articulo->refresh();
        $this->assertSame('INACTIVO', $articulo->estado);
        $this->assertNotSame($anterior, $articulo->documento);
        $this->assertFileDoesNotExist(public_path('documento_articulos/'.$anterior));

        Comentario::create(['id_articulos_ley' => $articulo->id, 'autor' => 'X', 'comentario' => 'Y', 'calificacion' => 5, 'fecha_creacion' => now()]);
        $documento = $articulo->documento;
        $this->delete(route('articulos.destroy', $articulo))->assertRedirect(route('articulos.index'));
        $this->assertModelMissing($articulo);
        $this->assertSame(0, Comentario::where('id_articulos_ley', $articulo->id)->count());
        $this->assertFileDoesNotExist(public_path('documento_articulos/'.$documento));
    }

    public function test_validacion(): void
    {
        $this->enJuridico()->post(route('articulos.store'), $this->datos([
            'nombre' => '', 'estado' => 'OTRO', 'fecha_creacion' => 'no',
            'documento' => UploadedFile::fake()->create('virus.exe', 10),
        ]))->assertSessionHasErrors(['nombre', 'estado', 'fecha_creacion', 'documento']);
    }

    public function test_moderar_comentario(): void
    {
        $this->enJuridico()->delete(route('comentarios.destroy', 6))->assertRedirect(route('articulos.show', 3));
        $this->assertNull(Comentario::find(6));
        $this->assertSame(8, Comentario::count());
    }

    public function test_rol_carga_no_edita_ni_borra(): void
    {
        $carga = User::factory()->conEmpresas()->create(['role_id' => Role::where('slug', Role::CARGA)->value('id')]);
        $this->actingAs($carga)->enJuridico();

        $this->get(route('articulos.show', 2))->assertOk()->assertDontSee(route('comentarios.destroy', 3));
        $this->get(route('articulos.edit', 2))->assertForbidden();
        $this->delete(route('comentarios.destroy', 3))->assertForbidden();
        $this->delete(route('articulos.destroy', 2))->assertForbidden();
        $this->post(route('articulos.store'), $this->datos())->assertRedirect(); // sí puede cargar
    }
}
