<?php

namespace App\Http\Controllers;

use Illuminate\Database\Migrations\Migrator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Throwable;

/**
 * Configuraciones del sistema (solo desarrollador). Cada módulo es una tarjeta en el inicio
 * de Configuraciones. Migraciones: aplica los cambios de la base desde el panel, sin terminal.
 */
class SistemaController extends Controller
{
    public function __construct(private Migrator $migrator) {}

    /** Configuraciones: inicio con los módulos disponibles. */
    public function index(): View
    {
        return view('sistema.index', [
            'pendientes' => $this->estadoMigraciones()->where('aplicada', false)->count(),
        ]);
    }

    public function migraciones(Request $request): View
    {
        $migraciones = $this->estadoMigraciones();
        $porPagina = 10;
        $pagina = max(1, $request->integer('page', 1));

        return view('sistema.migraciones', [
            'migraciones' => new LengthAwarePaginator(
                $migraciones->forPage($pagina, $porPagina)->values(),
                $migraciones->count(),
                $porPagina,
                $pagina,
                ['path' => $request->url(), 'pageName' => 'page'],
            ),
            'aplicadas' => $migraciones->where('aplicada', true)->count(),
            'pendientes' => $migraciones->where('aplicada', false)->count(),
        ]);
    }

    /** @return \Illuminate\Support\Collection<int, object{nombre: string, aplicada: bool, lote: ?int}> */
    private function estadoMigraciones()
    {
        $archivos = $this->migrator->getMigrationFiles(
            array_merge([database_path('migrations')], $this->migrator->paths())
        );

        $repo = $this->migrator->getRepository();
        $lotes = $repo->repositoryExists() ? $repo->getMigrationBatches() : [];

        return collect(array_keys($archivos))
            ->map(fn (string $nombre) => (object) [
                'nombre' => $nombre,
                'aplicada' => isset($lotes[$nombre]),
                'lote' => $lotes[$nombre] ?? null,
            ])
            ->sortByDesc(fn ($m) => [! $m->aplicada, $m->nombre]) // pendientes primero, luego las más nuevas
            ->values();
    }

    /** Muestra el SQL que ejecutarían las migraciones pendientes, sin aplicarlo. */
    public function sql(Request $request): RedirectResponse
    {
        if ($this->pendientes() === 0) {
            return redirect()->route('sistema.migraciones')
                ->with('success', 'No hay migraciones pendientes: no hay SQL para mostrar. La base de datos está al día.');
        }

        return $this->artisan($request, ['--pretend' => true], 'Vista previa del SQL (no se aplicó nada).');
    }

    /** Aplica las migraciones pendientes (php artisan migrate --force). */
    public function migrar(Request $request): RedirectResponse
    {
        return $this->artisan($request, [], 'Migraciones ejecutadas.');
    }

    private function artisan(Request $request, array $opciones, string $titulo): RedirectResponse
    {
        $simulacion = isset($opciones['--pretend']);
        $antes = $simulacion ? 0 : $this->pendientes();

        try {
            $codigo = Artisan::call('migrate', ['--force' => true] + $opciones);
            $salida = trim(Artisan::output()) ?: 'Sin cambios.';
        } catch (Throwable $e) {
            $codigo = 1;
            $salida = $e->getMessage();
        }

        $redirect = redirect()->route('sistema.migraciones')
            ->with($codigo === 0 ? 'success' : 'error', $codigo === 0 ? $titulo : 'La migración falló. Revisá el detalle.')
            ->with('salida', $salida);

        if ($simulacion) {
            return $redirect;
        }

        // Resumen para el aviso: cuántas se aplicaron y si quedó algo pendiente.
        $restantes = $this->pendientes();
        Log::info('Migraciones ejecutadas desde el panel', [
            'usuario' => $request->user()->email,
            'resultado' => $codigo === 0 ? 'ok' : 'error',
            'aplicadas' => $antes - $restantes,
            'restantes' => $restantes,
            'salida' => $salida,
        ]);

        return $redirect->with('resumen', [
            'ok' => $codigo === 0 && $restantes === 0,
            'aplicadas' => max($antes - $restantes, 0),
            'restantes' => $restantes,
        ]);
    }

    private function pendientes(): int
    {
        return $this->estadoMigraciones()->where('aplicada', false)->count();
    }
}
