<?php

namespace Tests\Feature;

use App\Models\Loteamiento;
use App\Models\LoteamientoImagen;
use App\Models\Role;
use App\Models\User;
use App\Support\Empresa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class LoteamientoTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private string $publicTemporal;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::first());

        // Los archivos subidos van a una carpeta temporal: nunca se toca public/ real.
        $this->publicTemporal = sys_get_temp_dir().'/loteamientos_test_'.uniqid();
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

    private function enOlivos(): static
    {
        $this->post(route('empresa.cambiar'), ['empresa' => Empresa::LOS_OLIVOS])->assertRedirect();

        return $this;
    }

    private function datos(array $extra = []): array
    {
        return [
            'titulo' => 'LOTE 99: Casa de prueba',
            'descripcion' => "Linea 1\nLinea 2",
            'tipo_moneda' => 'PYG',
            'precio' => '450000000',
            'ubicacion' => 'cambyreta',
            'latitud' => '-27.33',
            'longitud' => '-55.84',
            'disponibilidad' => 'disponible',
            'amenities' => ['Quincho', 'Piscina', 'Piscina'],
            ...$extra,
        ];
    }

    public function test_la_migracion_importa_los_datos_de_inmuebles(): void
    {
        $this->assertSame(70, Loteamiento::count());

        $lote1 = Loteamiento::findOrFail(7);
        $this->assertStringStartsWith('LOTE 1:', $lote1->titulo);
        $this->assertSame('PYG', $lote1->tipo_moneda);
        $this->assertContains('Piscina', $lote1->amenities);
        $this->assertSame(0, Loteamiento::where('tipo_moneda', 'GS')->count());

        // Galería importada de inmuebles_detalles.
        $this->assertSame(1138, LoteamientoImagen::count());
        $this->assertSame(7, LoteamientoImagen::findOrFail(14)->loteamiento_id);
    }

    public function test_solo_en_los_olivos(): void
    {
        $this->get(route('loteamientos.index'))->assertRedirect(route('dashboard'))->assertSessionHas('error');

        $this->enOlivos()->get(route('loteamientos.index'))->assertOk()->assertSee('LOTE 1:')->assertSee('Loteamiento');
        $this->get(route('dashboard'))->assertOk()->assertSee(route('loteamientos.index'));
    }

    public function test_buscar_y_filtrar(): void
    {
        $this->enOlivos();
        $this->get(route('loteamientos.index', ['q' => 'YBYTYRUZU']))->assertOk()->assertSee('LA RESERVA DEL YBYTYRUZU')->assertDontSee('LOTE 1:');
        $this->get(route('loteamientos.index', ['disponibilidad' => 'vendida']))->assertOk()->assertSee('Vendida');
    }

    public function test_cargar_editar_y_eliminar(): void
    {
        $this->enOlivos();

        $this->post(route('loteamientos.store'), $this->datos())->assertRedirect(route('loteamientos.index'));
        $lote = Loteamiento::where('titulo', 'LOTE 99: Casa de prueba')->firstOrFail();
        $this->assertSame(['Quincho', 'Piscina'], $lote->amenities); // en el orden del formulario, sin repetidos
        $this->assertSame('₲ 450.000.000', $lote->precio_formateado);

        $this->get(route('loteamientos.edit', $lote))->assertOk()->assertSee('Casa de prueba');
        $this->put(route('loteamientos.update', $lote), $this->datos(['disponibilidad' => 'vendida', 'precio' => '500000000']))
            ->assertRedirect(route('loteamientos.index'));
        $this->assertSame('vendida', $lote->fresh()->disponibilidad);

        $this->delete(route('loteamientos.destroy', $lote))->assertRedirect(route('loteamientos.index'));
        $this->assertModelMissing($lote);
    }

    public function test_validacion(): void
    {
        $this->enOlivos();
        $this->post(route('loteamientos.store'), $this->datos(['titulo' => '', 'precio' => 'abc', 'disponibilidad' => 'x', 'latitud' => 'no']))
            ->assertSessionHasErrors(['titulo', 'precio', 'disponibilidad', 'latitud']);
    }

    public function test_precio_con_punto_de_miles(): void
    {
        $this->assertSame('US$ 88.950,00', (new Loteamiento(['tipo_moneda' => 'USD', 'precio' => '88.950']))->precio_formateado);
    }

    public function test_galeria_subir_y_quitar_imagenes(): void
    {
        $this->enOlivos();
        $this->get(route('loteamientos.edit', 7))->assertOk()->assertSee('leaflet')->assertSee('mapa-lote')
            ->assertSee(LoteamientoImagen::findOrFail(14)->imagen_detalle, false);

        // Lote nuevo creado en el test (no se tocan los importados).
        $this->post(route('loteamientos.store'), $this->datos([
            'galeria' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.png'), UploadedFile::fake()->image('c.jpg')],
        ]))->assertRedirect(route('loteamientos.index'));
        $lote = Loteamiento::where('titulo', 'LOTE 99: Casa de prueba')->firstOrFail();
        $this->assertSame(3, $lote->imagenes()->count());
        foreach ($lote->imagenes as $img) {
            $this->assertStringStartsWith('documentos_inmuebles_detalles/', $img->imagen_detalle);
            $this->assertFileExists(public_path($img->imagen_detalle));
        }

        $quitar = $lote->imagenes()->first();
        $this->put(route('loteamientos.update', $lote), $this->datos([
            'galeria' => [UploadedFile::fake()->image('d.jpg')],
            'quitar_galeria' => [$quitar->id, LoteamientoImagen::findOrFail(14)->id], // la de otro lote se ignora
        ]))->assertRedirect(route('loteamientos.index'));
        $this->assertSame(3, $lote->imagenes()->count());
        $this->assertModelMissing($quitar);
        $this->assertFileDoesNotExist(public_path($quitar->imagen_detalle));
        $this->assertModelExists(LoteamientoImagen::findOrFail(14));

        $rutas = $lote->imagenes()->pluck('imagen_detalle');
        $this->delete(route('loteamientos.destroy', $lote))->assertRedirect();
        $this->assertSame(0, LoteamientoImagen::where('loteamiento_id', $lote->id)->count());
        $rutas->each(fn ($r) => $this->assertFileDoesNotExist(public_path($r)));
    }

    public function test_galeria_solo_acepta_imagenes(): void
    {
        $this->enOlivos();
        $this->post(route('loteamientos.store'), $this->datos(['galeria' => [UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')]]))
            ->assertSessionHasErrors('galeria.0');
    }

    public function test_paginacion_de_10(): void
    {
        $this->enOlivos();
        $this->get(route('loteamientos.index'))->assertOk()
            ->assertViewHas('lotes', fn ($p) => $p->perPage() === 10 && $p->count() === 10 && $p->lastPage() === 7);
    }

    public function test_ver_lote(): void
    {
        $this->enOlivos();
        $lote = Loteamiento::findOrFail(7);

        $this->get(route('loteamientos.index'))->assertSee(route('loteamientos.show', $lote));
        $this->get(route('loteamientos.show', $lote))->assertOk()
            ->assertSee($lote->titulo)
            ->assertSee('Piscina')
            ->assertSee('mapa-lote')
            ->assertSee($lote->imagenes->first()->imagen_detalle, false);
    }

    public function test_cambiar_estado(): void
    {
        $this->enOlivos();
        $lote = Loteamiento::findOrFail(7);

        foreach (['reservada', 'vendida', 'no_disponible', 'disponible'] as $estado) {
            $this->from(route('loteamientos.index'))
                ->patch(route('loteamientos.estado', $lote), ['disponibilidad' => $estado])
                ->assertRedirect(route('loteamientos.index'))->assertSessionHas('success');
            $this->assertSame($estado, $lote->fresh()->disponibilidad);
        }

        $this->patch(route('loteamientos.estado', $lote), ['disponibilidad' => 'otra'])->assertSessionHasErrors('disponibilidad');

        $this->patch(route('loteamientos.estado', $lote), ['disponibilidad' => 'no_disponible']);
        $this->get(route('loteamientos.index', ['disponibilidad' => 'no_disponible']))->assertOk()
            ->assertSee($lote->titulo)->assertSee('No disponible');
    }

    public function test_rol_carga_ve_pero_no_cambia_estado(): void
    {
        $carga = User::factory()->conEmpresas()->create(['role_id' => Role::where('slug', Role::CARGA)->value('id')]);
        $this->actingAs($carga)->enOlivos();
        $lote = Loteamiento::findOrFail(7);

        $this->get(route('loteamientos.show', $lote))->assertOk()->assertDontSee(route('loteamientos.estado', $lote));
        $this->patch(route('loteamientos.estado', $lote), ['disponibilidad' => 'vendida'])->assertForbidden();
        $this->assertSame('disponible', $lote->fresh()->disponibilidad);
    }
}
