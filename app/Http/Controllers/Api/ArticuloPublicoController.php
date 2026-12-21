<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ArticuloLey;
use App\Models\Comentario;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * API para la web pública: artículos jurídicos ACTIVOS y sus comentarios.
 *
 *   GET  /api/articulos                 → { "data": [ articulo + promedio_calificacion + total_comentarios ], "total": n }
 *   GET  /api/articulos/{id}            → { "articulo": {...}, "comentarios": [...], "stats": { "total", "promedio" } }
 *   POST /api/articulos/{id}/comentarios  (cabecera X-Api-Token, campos autor, comentario, calificacion 1-5)
 *                                       → { "status": "success", "comentario": {...} }   (201)
 *
 * Mismos nombres de campos que las tablas del sistema anterior (articulos_leyes / comentarios).
 */
class ArticuloPublicoController extends Controller
{
    public function index(): JsonResponse
    {
        $articulos = ArticuloLey::where('estado', 'ACTIVO')
            ->withCount('comentarios')
            ->withAvg('comentarios', 'calificacion')
            ->orderByDesc('fecha_creacion')
            ->orderByDesc('id')
            ->get();

        return $this->json([
            'data' => $articulos->map(fn (ArticuloLey $a) => $this->articulo($a) + [
                'promedio_calificacion' => round((float) $a->comentarios_avg_calificacion, 1),
                'total_comentarios' => (int) $a->comentarios_count,
            ])->values(),
            'total' => $articulos->count(),
        ]);
    }

    public function show(int $id): JsonResponse
    {
        $articulo = ArticuloLey::where('estado', 'ACTIVO')->find($id);

        if (! $articulo) {
            return $this->json(['message' => 'Artículo no encontrado.'], 404);
        }

        $comentarios = $articulo->comentarios()->orderByDesc('fecha_creacion')->orderByDesc('id')->get();

        return $this->json([
            'articulo' => $this->articulo($articulo),
            'comentarios' => $comentarios->map(fn (Comentario $c) => $this->comentario($c))->values(),
            'stats' => [
                'total' => $comentarios->count(),
                'promedio' => round((float) $comentarios->avg('calificacion'), 1),
            ],
        ]);
    }

    public function comentar(Request $request, int $id): JsonResponse
    {
        // Solo la web pública puede cargar comentarios: comparte una clave con el panel (WEB_PUBLICA_TOKEN en el .env).
        $token = (string) config('services.web_publica.token');
        if ($token === '' || ! hash_equals($token, (string) $request->header('X-Api-Token'))) {
            return response()->json(['status' => 'error', 'message' => 'No autorizado.'], 401);
        }

        $articulo = ArticuloLey::where('estado', 'ACTIVO')->find($id);
        if (! $articulo) {
            return response()->json(['status' => 'error', 'message' => 'Artículo no encontrado.'], 404);
        }

        $validator = Validator::make($request->all(), [
            'autor' => ['required', 'string', 'max:255'],
            'comentario' => ['required', 'string', 'max:5000'],
            'calificacion' => ['required', 'integer', 'min:1', 'max:5'],
        ], [], ['calificacion' => 'calificación']);

        if ($validator->fails()) {
            return response()->json(['status' => 'error', 'message' => $validator->errors()->first(), 'errors' => $validator->errors()], 422);
        }

        $datos = $validator->validated();
        $comentario = $articulo->comentarios()->create([
            'autor' => trim(strip_tags($datos['autor'])),
            'comentario' => trim(strip_tags($datos['comentario'])),
            'calificacion' => (int) $datos['calificacion'],
            'fecha_creacion' => now(),
        ]);

        return response()->json(['status' => 'success', 'comentario' => $this->comentario($comentario)], 201, [], JSON_UNESCAPED_UNICODE);
    }

    // ------------------------------------------------------------------

    private function articulo(ArticuloLey $a): array
    {
        return [
            'id' => $a->id,
            'nombre' => $a->nombre,
            'descripcion' => $a->descripcion,
            'documento' => $a->documento,
            'documento_url' => $a->documento_url,
            'estado' => $a->estado,
            'abogado' => $a->abogado,
            'fecha_creacion' => $a->fecha_creacion?->format('Y-m-d H:i:s'),
        ];
    }

    private function comentario(Comentario $c): array
    {
        return [
            'id' => $c->id,
            'autor' => $c->autor,
            'comentario' => $c->comentario,
            'calificacion' => $c->calificacion,
            'fecha_creacion' => $c->fecha_creacion?->format('Y-m-d H:i:s'),
            'id_articulos_ley' => $c->id_articulos_ley,
        ];
    }

    private function json(array $datos, int $estado = 200): JsonResponse
    {
        return response()->json($datos, $estado, [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            ->header('Cache-Control', 'public, max-age=60');
    }
}
