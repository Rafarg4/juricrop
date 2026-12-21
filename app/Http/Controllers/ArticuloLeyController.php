<?php

namespace App\Http\Controllers;

use App\Models\ArticuloLey;
use App\Models\Comentario;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Artículos jurídicos (empresa Jurídico): alta, edición, baja y moderación de comentarios. */
class ArticuloLeyController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));
        $estado = (string) $request->query('estado');

        $articulos = ArticuloLey::query()
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('nombre', 'like', "%{$search}%")
                ->orWhere('abogado', 'like', "%{$search}%")
                ->orWhere('descripcion', 'like', "%{$search}%")))
            ->when(isset(ArticuloLey::ESTADOS[$estado]), fn ($q) => $q->where('estado', $estado))
            ->withCount('comentarios')
            ->withAvg('comentarios', 'calificacion')
            ->orderByDesc('fecha_creacion')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('articulos.index', [
            'articulos' => $articulos,
            'search' => $search,
            'estado' => $estado,
            'total' => ArticuloLey::count(),
            'activos' => ArticuloLey::where('estado', 'ACTIVO')->count(),
            'totalComentarios' => Comentario::count(),
        ]);
    }

    public function create(): View
    {
        return view('articulos.form', ['articulo' => new ArticuloLey([
            'estado' => 'ACTIVO',
            'abogado' => auth()->user()->name,
            'fecha_creacion' => now(),
        ])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $articulo = ArticuloLey::create($this->validated($request));

        return redirect()->route('articulos.show', $articulo)->with('success', 'Artículo creado correctamente.');
    }

    public function show(ArticuloLey $articulo): View
    {
        $comentarios = $articulo->comentarios()->orderByDesc('fecha_creacion')->orderByDesc('id')->get();

        return view('articulos.show', [
            'articulo' => $articulo,
            'comentarios' => $comentarios,
            'promedio' => $comentarios->isEmpty() ? 0 : round($comentarios->avg('calificacion'), 1),
            // Cuántos comentarios hay de cada calificación (5 a 1).
            'distribucion' => collect([5, 4, 3, 2, 1])->mapWithKeys(fn ($n) => [$n => $comentarios->where('calificacion', $n)->count()]),
        ]);
    }

    public function edit(ArticuloLey $articulo): View
    {
        return view('articulos.form', ['articulo' => $articulo]);
    }

    public function update(Request $request, ArticuloLey $articulo): RedirectResponse
    {
        $articulo->update($this->validated($request, $articulo));

        return redirect()->route('articulos.show', $articulo)->with('success', 'Artículo actualizado correctamente.');
    }

    public function destroy(ArticuloLey $articulo): RedirectResponse
    {
        $documento = $articulo->documento;
        $articulo->delete(); // los comentarios se borran en cascada
        $this->borrarDocumento($documento);

        return redirect()->route('articulos.index')->with('success', 'Artículo, sus comentarios y su documento eliminados.');
    }

    /** Moderación: quitar un comentario. */
    public function destroyComentario(Comentario $comentario): RedirectResponse
    {
        $articulo = $comentario->articulo;
        $comentario->delete();

        return redirect()->route('articulos.show', $articulo)->with('success', "Comentario de {$comentario->autor} eliminado.");
    }

    // ------------------------------------------------------------------

    private function validated(Request $request, ?ArticuloLey $articulo = null): array
    {
        $data = $request->validate([
            'nombre' => ['required', 'string', 'max:1000'],
            'descripcion' => ['required', 'string', 'max:50000'],
            'abogado' => ['required', 'string', 'max:255'],
            'estado' => ['required', Rule::in(array_keys(ArticuloLey::ESTADOS))],
            'fecha_creacion' => ['required', 'date'],
            'documento' => ['nullable', 'file', 'mimes:pdf,doc,docx,odt,rtf,txt,png,jpg,jpeg,webp', 'max:20480'],
            'quitar_documento' => ['nullable', 'boolean'],
        ], [
            'documento.mimes' => 'El documento debe ser PDF, Word (doc/docx), ODT, RTF, TXT o una imagen.',
            'documento.max' => 'El documento no puede superar los 20 MB.',
        ], [
            'nombre' => 'título',
            'descripcion' => 'descripción',
            'fecha_creacion' => 'fecha',
        ]);

        $actual = $articulo?->documento;
        $subido = $request->file('documento');

        if ($subido instanceof UploadedFile) {
            // Mismo criterio que el sistema anterior: timestamp + nombre original (sin caracteres raros).
            $nombre = time().'_'.Str::slug(pathinfo($subido->getClientOriginalName(), PATHINFO_FILENAME), '_').'.'.strtolower($subido->getClientOriginalExtension());
            $subido->move(public_path(ArticuloLey::CARPETA), $nombre);
            $this->borrarDocumento($actual, $articulo?->id);
            $data['documento'] = $nombre;
        } elseif ($request->boolean('quitar_documento')) {
            $this->borrarDocumento($actual, $articulo?->id);
            $data['documento'] = null;
        } else {
            $data['documento'] = $actual;
        }

        unset($data['quitar_documento']);

        return $data;
    }

    private function borrarDocumento(?string $nombre, ?int $excepto = null): void
    {
        // Solo un nombre de archivo dentro de la carpeta de documentos, y si ningún otro artículo lo usa.
        if ($nombre && basename($nombre) === $nombre && ! ArticuloLey::where('documento', $nombre)->when($excepto, fn ($q) => $q->whereKeyNot($excepto))->exists()) {
            File::delete(public_path(ArticuloLey::CARPETA.'/'.$nombre));
        }
    }
}
