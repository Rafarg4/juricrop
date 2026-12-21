<?php

namespace Tests\Feature;

use App\Models\ArticuloLey;
use App\Models\Comentario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ArticuloApiTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'token-de-prueba';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.web_publica.token' => self::TOKEN]);
    }

    public function test_listado_solo_activos_con_promedio(): void
    {
        $r = $this->getJson('/api/articulos')->assertOk()->assertJsonPath('total', 3); // el 1 está INACTIVO

        $porId = collect($r->json('data'))->keyBy('id');
        $this->assertFalse($porId->has(1));
        $this->assertSame(4.3, $porId[2]['promedio_calificacion']);
        $this->assertSame(3, $porId[2]['total_comentarios']);
        $this->assertSame(0, $porId[4]['total_comentarios']);
        $this->assertSame(4, $r->json('data.0.id')); // el más reciente primero
        $this->assertStringContainsString('/documento_articulos/', $porId[4]['documento_url']);
    }

    public function test_detalle_con_comentarios_y_stats(): void
    {
        $this->getJson('/api/articulos/2')->assertOk()
            ->assertJsonPath('articulo.nombre', 'Derecho Comercial: Nuevos Criterios')
            ->assertJsonCount(3, 'comentarios')
            ->assertJsonPath('comentarios.0.autor', 'Rodrigo Bogado') // el más reciente primero
            ->assertJsonPath('stats.total', 3)
            ->assertJsonPath('stats.promedio', 4.3);

        $this->getJson('/api/articulos/1')->assertNotFound(); // inactivo
        $this->getJson('/api/articulos/999')->assertNotFound();
    }

    public function test_cargar_comentario_con_token(): void
    {
        $this->postJson('/api/articulos/4/comentarios', ['autor' => 'Ana', 'comentario' => '<b>Excelente</b> artículo', 'calificacion' => 5], ['X-Api-Token' => self::TOKEN])
            ->assertCreated()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('comentario.autor', 'Ana')
            ->assertJsonPath('comentario.comentario', 'Excelente artículo') // sin HTML
            ->assertJsonPath('comentario.id_articulos_ley', 4);

        $this->assertSame(1, ArticuloLey::findOrFail(4)->comentarios()->count());
        $this->getJson('/api/articulos/4')->assertJsonPath('stats.promedio', 5);
    }

    public function test_comentario_rechazado_sin_token_o_invalido(): void
    {
        $datos = ['autor' => 'Ana', 'comentario' => 'Hola', 'calificacion' => 5];

        $this->postJson('/api/articulos/4/comentarios', $datos)->assertUnauthorized();
        $this->postJson('/api/articulos/4/comentarios', $datos, ['X-Api-Token' => 'otro'])->assertUnauthorized();
        $this->postJson('/api/articulos/1/comentarios', $datos, ['X-Api-Token' => self::TOKEN])->assertNotFound(); // inactivo
        $this->postJson('/api/articulos/4/comentarios', ['autor' => '', 'comentario' => 'x', 'calificacion' => 9], ['X-Api-Token' => self::TOKEN])
            ->assertStatus(422)->assertJsonPath('status', 'error');

        config(['services.web_publica.token' => null]); // sin clave configurada en el panel: nadie puede comentar
        $this->postJson('/api/articulos/4/comentarios', $datos, ['X-Api-Token' => ''])->assertUnauthorized();

        $this->assertSame(9, Comentario::count());
    }
}
