<?php

namespace Tests\Feature;

use App\Models\Loteamiento;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoteamientoApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_listado_publico_sin_login(): void
    {
        $this->getJson('/api/loteamientos')->assertOk()
            ->assertJsonPath('total', 70)
            ->assertJsonCount(70, 'data')
            ->assertJsonPath('data.0.id', 7)
            ->assertJsonPath('data.0.imagen_principal', Loteamiento::find(7)->imagen_principal)
            ->assertJsonStructure(['data' => [['id', 'titulo', 'descripcion', 'tipo_moneda', 'precio', 'precio_formateado', 'ubicacion',
                'latitud', 'longitud', 'disponibilidad', 'imagen_principal', 'imagen_url', 'video', 'video_url', 'amenities', 'imagenes_count']]]);
    }

    public function test_filtros_y_lotes_no_disponibles_ocultos(): void
    {
        Loteamiento::whereKey(8)->update(['disponibilidad' => 'no_disponible']);

        $this->getJson('/api/loteamientos')->assertJsonPath('total', 69);
        $this->getJson('/api/loteamientos?disponibilidad=vendida')->assertJsonPath('total', Loteamiento::where('disponibilidad', 'vendida')->count());
        $this->getJson('/api/loteamientos?q=YBYTYRUZU')->assertJsonPath('total', 1)->assertJsonPath('data.0.id', 76);

        $this->getJson('/api/loteamientos/8')->assertNotFound();
    }

    public function test_detalle_con_galeria(): void
    {
        $lote = Loteamiento::with('imagenes')->findOrFail(7);

        $this->getJson('/api/loteamientos/7')->assertOk()
            ->assertJsonPath('inmueble.titulo', $lote->titulo)
            ->assertJsonCount($lote->imagenes->count(), 'imagenes')
            ->assertJsonPath('imagenes.0.imagen_detalle', $lote->imagenes->first()->imagen_detalle)
            ->assertJsonPath('imagenes.0.inmueble_id', 7);

        $this->getJson('/api/loteamientos/999999')->assertNotFound();
    }

    public function test_no_expone_datos_internos(): void
    {
        $json = $this->getJson('/api/loteamientos')->json('data.0');
        $this->assertArrayNotHasKey('password', $json);
        $this->assertSame([], array_diff(array_keys($json), [
            'id', 'titulo', 'descripcion', 'tipo_moneda', 'precio', 'precio_formateado', 'ubicacion', 'latitud', 'longitud',
            'disponibilidad', 'disponibilidad_nombre', 'imagen_principal', 'imagen_url', 'video', 'video_url', 'amenities',
            'created_at', 'updated_at', 'imagenes_count',
        ]));
    }
}
