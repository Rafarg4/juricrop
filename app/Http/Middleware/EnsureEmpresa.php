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

            return redirect()->route('dashboard')
                ->with('error', "Esa sección pertenece a {$nombres}. Cambiá de empresa en el selector para verla.");
        }

        return $next($request);
    }
}
