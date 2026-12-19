<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Bloquea editar y eliminar al rol "Carga de datos" (solo puede agregar registros). */
class EnsurePuedeEditar
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() && ! $request->user()->puedeEditar()) {
            abort(403, 'Tu rol solo permite cargar datos nuevos: no podés editar ni eliminar.');
        }

        return $next($request);
    }
}
