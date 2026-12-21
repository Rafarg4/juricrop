<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Loteamiento;
use App\Models\LoteamientoImagen;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * API pública de solo lectura para la web de Ruvicha (proyecto aparte).
 *
 *   GET /api/loteamientos            → { "data": [ lote, ... ], "total": n }
 *        ?q=texto                       busca en título, ubicación y descripción
 *        ?disponibilidad=disponible     disponible | reservada | vendida
 *   GET /api/loteamientos/{id}       → { "inmueble": lote, "imagenes": [ imagen, ... ] }
 *
 * Mismo formato que los endpoints viejos (/ver_desarrollos y /desarrollos/{id}), más las URLs
 * absolutas de cada archivo (imagen_url, video_url, url) para no depender del dominio.
 * Los lotes "No disponible" no se publican.
 */
class LoteamientoPublicoController extends Controller
{
    /** Estados que se muestran en la web. */
    private const PUBLICOS = ['disponible', 'reservada', 'vendida'];

    public function index(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q'));
        $disponibilidad = (string) $request->query('disponibilidad');

        $lotes = Loteamiento::query()
            ->whereIn('disponibilidad', self::PUBLICOS)
            ->when(in_array($disponibilidad, self::PUBLICOS, true), fn ($query) => $query->where('disponibilidad', $disponibilidad))
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w
                ->where('titulo', 'like', "%{$q}%")
                ->orWhere('ubicacion', 'like', "%{$q}%")
                ->orWhere('descripcion', 'like', "%{$q}%")))
            ->withCount('imagenes')
            ->orderBy('id')
            ->get();

        return $this->json([
            'data' => $lotes->map(fn (Loteamiento $l) => $this->lote($l) + ['imagenes_count' => $l->imagenes_count])->values(),
            'total' => $lotes->count(),
        ]);
    }

    public function show(int $id): JsonResponse
    {
        $lote = Loteamiento::with('imagenes')->whereIn('disponibilidad', self::PUBLICOS)->find($id);

        if (! $lote) {
            return $this->json(['message' => 'Inmueble no encontrado.'], 404);
        }

        return $this->json([
            'inmueble' => $this->lote($lote),
            'imagenes' => $lote->imagenes->map(fn (LoteamientoImagen $img) => [
                'id' => $img->id,
                'inmueble_id' => $lote->id,
                'imagen_detalle' => $img->imagen_detalle,
                'url' => $img->url,
            ])->values(),
        ]);
    }

    // ------------------------------------------------------------------

    /** Campos públicos del lote (los mismos nombres que la tabla vieja "inmuebles"). */
    private function lote(Loteamiento $l): array
    {
        return [
            'id' => $l->id,
            'titulo' => $l->titulo,
            'descripcion' => $l->descripcion,
            'tipo_moneda' => $l->tipo_moneda,
            'precio' => $l->precio,
            'precio_formateado' => $l->precio_formateado,
            'ubicacion' => $l->ubicacion,
            'latitud' => $l->latitud,
            'longitud' => $l->longitud,
            'disponibilidad' => $l->disponibilidad,
            'disponibilidad_nombre' => $l->disponibilidad_nombre,
            'imagen_principal' => $l->imagen_principal,
            'imagen_url' => $l->urlArchivo($l->imagen_principal),
            'video' => $l->video,
            'video_url' => $l->urlArchivo($l->video),
            'amenities' => $l->amenities ?? [],
            'created_at' => $l->created_at?->toIso8601String(),
            'updated_at' => $l->updated_at?->toIso8601String(),
        ];
    }

    private function json(array $datos, int $estado = 200): JsonResponse
    {
        // Caché corto en el navegador/proxy; los cambios del panel se ven en 1 minuto como máximo.
        return response()->json($datos, $estado, [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            ->header('Cache-Control', 'public, max-age=60');
    }
}
