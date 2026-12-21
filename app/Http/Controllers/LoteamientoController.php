<?php

namespace App\Http\Controllers;

use App\Models\Loteamiento;
use App\Models\LoteamientoImagen;
use App\Support\Moneda;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Loteamiento de Los Olivos: alta, edición y baja de lotes / viviendas. */
class LoteamientoController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));
        $disponibilidad = (string) $request->query('disponibilidad');

        $lotes = Loteamiento::query()
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('titulo', 'like', "%{$search}%")
                ->orWhere('ubicacion', 'like', "%{$search}%")
                ->orWhere('descripcion', 'like', "%{$search}%")))
            ->when(isset(Loteamiento::DISPONIBILIDADES[$disponibilidad]), fn ($q) => $q->where('disponibilidad', $disponibilidad))
            ->withCount('imagenes')
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();

        return view('loteamientos.index', [
            'lotes' => $lotes,
            'search' => $search,
            'disponibilidad' => $disponibilidad,
            'total' => Loteamiento::count(),
            'conteo' => Loteamiento::selectRaw('disponibilidad, COUNT(*) as n')->groupBy('disponibilidad')->pluck('n', 'disponibilidad'),
        ]);
    }

    public function create(): View
    {
        return view('loteamientos.form', ['lote' => new Loteamiento([
            'tipo_moneda' => 'PYG',
            'disponibilidad' => 'disponible',
            'ubicacion' => 'cambyreta',
        ])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $lote = Loteamiento::create($this->validated($request));
        $fotos = $this->guardarGaleria($request, $lote);

        return redirect()->route('loteamientos.index')->with('success', "Lote «{$lote->titulo}» registrado correctamente".($fotos ? " con {$fotos} ".($fotos === 1 ? 'imagen' : 'imágenes').' en la galería' : '').'.');
    }

    public function show(Loteamiento $loteamiento): View
    {
        return view('loteamientos.show', ['lote' => $loteamiento->load('imagenes')]);
    }

    /** Cambio rápido de estado (Disponible, Reservada, Vendida, No disponible) desde el listado o la ficha. */
    public function estado(Request $request, Loteamiento $loteamiento): RedirectResponse
    {
        $data = $request->validate([
            'disponibilidad' => ['required', Rule::in(array_keys(Loteamiento::DISPONIBILIDADES))],
        ], ['disponibilidad.in' => 'Estado no válido.'], ['disponibilidad' => 'estado']);

        $loteamiento->update($data);

        return back()->with('success', "«{$loteamiento->titulo}» ahora está {$loteamiento->disponibilidad_nombre}.");
    }

    public function edit(Loteamiento $loteamiento): View
    {
        return view('loteamientos.form', ['lote' => $loteamiento->load('imagenes')]);
    }

    public function update(Request $request, Loteamiento $loteamiento): RedirectResponse
    {
        $loteamiento->update($this->validated($request, $loteamiento));
        $this->guardarGaleria($request, $loteamiento);

        return redirect()->route('loteamientos.index')->with('success', "Lote «{$loteamiento->titulo}» actualizado correctamente.");
    }

    public function destroy(Loteamiento $loteamiento): RedirectResponse
    {
        $galeria = $loteamiento->imagenes()->pluck('imagen_detalle');
        $loteamiento->delete(); // la galería se borra en cascada
        $galeria->each(fn ($ruta) => $this->borrarArchivo($ruta));
        $this->borrarArchivo($loteamiento->imagen_principal);
        $this->borrarArchivo($loteamiento->video);

        return redirect()->route('loteamientos.index')->with('success', "Lote «{$loteamiento->titulo}» eliminado.");
    }

    // ------------------------------------------------------------------

    private function validated(Request $request, ?Loteamiento $lote = null): array
    {
        $data = $request->validate([
            'titulo' => ['required', 'string', 'max:255'],
            'descripcion' => ['required', 'string', 'max:20000'],
            'tipo_moneda' => ['required', Rule::in(Moneda::codigos())],
            'precio' => ['required', 'string', 'max:50', 'regex:/^[0-9]+([.,][0-9]+)*$/'],
            'ubicacion' => ['required', 'string', 'max:255'],
            'latitud' => ['required', 'numeric', 'between:-90,90'],
            'longitud' => ['required', 'numeric', 'between:-180,180'],
            'disponibilidad' => ['required', Rule::in(array_keys(Loteamiento::DISPONIBILIDADES))],
            'amenities' => ['nullable', 'array'],
            'amenities.*' => ['string', 'max:100'],
            'imagen' => ['nullable', 'image', 'max:8192'],
            'quitar_imagen' => ['nullable', 'boolean'],
            'video_archivo' => ['nullable', 'file', 'mimetypes:video/mp4,video/quicktime,video/webm', 'max:61440'],
            'quitar_video' => ['nullable', 'boolean'],
            'galeria' => ['nullable', 'array', 'max:60'],
            'galeria.*' => ['image', 'max:8192'],
            'quitar_galeria' => ['nullable', 'array'],
            'quitar_galeria.*' => ['integer'],
        ], [
            'precio.regex' => 'El precio solo puede contener números (con punto o coma).',
            'imagen.image' => 'La imagen debe ser un archivo de imagen (jpg, png, webp...).',
            'imagen.max' => 'La imagen no puede superar los 8 MB.',
            'video_archivo.mimetypes' => 'El video debe ser mp4, mov o webm.',
            'video_archivo.max' => 'El video no puede superar los 60 MB.',
            'galeria.max' => 'Podés subir hasta 60 imágenes por vez.',
            'galeria.*.image' => 'Cada archivo de la galería debe ser una imagen (jpg, png, webp...).',
            'galeria.*.max' => 'Cada imagen de la galería puede pesar hasta 8 MB.',
        ], [
            'titulo' => 'título',
            'descripcion' => 'descripción',
            'tipo_moneda' => 'moneda',
            'ubicacion' => 'ubicación',
            'video_archivo' => 'video',
        ]);

        // Comodidades marcadas: lista JSON en la tabla, en el orden del formulario.
        $marcadas = collect($data['amenities'] ?? [])->map(fn ($a) => trim($a))->filter()->unique();
        $data['amenities'] = collect(Loteamiento::COMODIDADES)->intersect($marcadas)
            ->merge($marcadas->diff(Loteamiento::COMODIDADES))->values()->all() ?: null;

        $data['imagen_principal'] = $this->archivo($request, 'imagen', 'quitar_imagen', Loteamiento::CARPETA_IMAGENES, $lote?->imagen_principal, $lote?->id);
        $data['video'] = $this->archivo($request, 'video_archivo', 'quitar_video', Loteamiento::CARPETA_VIDEOS, $lote?->video, $lote?->id);

        unset($data['imagen'], $data['quitar_imagen'], $data['video_archivo'], $data['quitar_video'], $data['galeria'], $data['quitar_galeria']);

        return $data;
    }

    /** Quita las imágenes marcadas y agrega las nuevas a la galería. Devuelve cuántas se agregaron. */
    private function guardarGaleria(Request $request, Loteamiento $lote): int
    {
        $quitar = $lote->imagenes()->whereIn('id', (array) $request->input('quitar_galeria', []))->get();
        foreach ($quitar as $imagen) {
            $imagen->delete();
            $this->borrarArchivo($imagen->imagen_detalle);
        }

        $agregadas = 0;
        foreach ((array) $request->file('galeria', []) as $subido) {
            if ($subido instanceof UploadedFile) {
                $lote->imagenes()->create(['imagen_detalle' => $this->mover($subido, Loteamiento::CARPETA_GALERIA)]);
                $agregadas++;
            }
        }

        return $agregadas;
    }

    private function mover(UploadedFile $subido, string $carpeta): string
    {
        $nombre = time().'_'.Str::random(6).'_'.Str::slug(pathinfo($subido->getClientOriginalName(), PATHINFO_FILENAME)).'.'.$subido->guessExtension();
        $subido->move(public_path($carpeta), $nombre);

        return $carpeta.'/'.$nombre;
    }

    /** Guarda el archivo subido en public/{carpeta} (no requiere storage:link) y devuelve la ruta a guardar. */
    private function archivo(Request $request, string $campo, string $quitar, string $carpeta, ?string $actual, ?int $loteId): ?string
    {
        $subido = $request->file($campo);

        if ($subido instanceof UploadedFile) {
            $ruta = $this->mover($subido, $carpeta);
            $this->borrarArchivo($actual, $loteId);

            return $ruta;
        }

        if ($request->boolean($quitar)) {
            $this->borrarArchivo($actual, $loteId);

            return null;
        }

        return $actual;
    }

    private function borrarArchivo(?string $ruta, ?int $excepto = null): void
    {
        // Solo dentro de las carpetas del módulo, y si ningún otro lote usa el mismo archivo.
        $enUso = fn () => Loteamiento::when($excepto, fn ($q) => $q->whereKeyNot($excepto))
            ->where(fn ($q) => $q->where('imagen_principal', $ruta)->orWhere('video', $ruta))->exists()
            || LoteamientoImagen::where('imagen_detalle', $ruta)->exists();

        if ($ruta && Str::startsWith($ruta, [Loteamiento::CARPETA_IMAGENES.'/', Loteamiento::CARPETA_VIDEOS.'/', Loteamiento::CARPETA_GALERIA.'/']) && ! str_contains($ruta, '..') && ! $enUso()) {
            File::delete(public_path($ruta));
        }
    }
}
