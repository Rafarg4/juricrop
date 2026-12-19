<?php

namespace App\Http\Middleware;

use App\Support\Empresa;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Restringe un módulo a una empresa: empresa:la-reserva */
class EnsureEmpresa
{
    public function handle(Request $request, Closure $next, string ...$empresas): Response
    {
        if (! in_array(Empresa::actual(), $empresas, true)) {
            $nombres = implode(' / ', array_map(fn ($e) => Empresa::nombre($e), $empresas));
            $tieneAcceso = array_intersect($empresas, Empresa::permitidas()) !== [];

            return redirect()->route('dashboard')->with('error', $tieneAcceso
                ? "Esa sección pertenece a {$nombres}. Cambiá de empresa en el selector para verla."
                : "Esa sección pertenece a {$nombres} y no tenés acceso a esa empresa.");
        }

        return $next($request);
    }
}
