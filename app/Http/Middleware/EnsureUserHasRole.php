<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * Uso en rutas: ->middleware('role:administrador') o 'role:administrador,desarrollador'
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        // El desarrollador pasa cualquier restricción por rol.
        if (! $user || (! $user->isDeveloper() && ! $user->hasRole(...$roles))) {
            abort(403, 'No tienes permiso para acceder a esta sección.');
        }

        return $next($request);
    }
}
