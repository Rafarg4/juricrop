<?php

namespace App\Http\Middleware;

use App\Support\Empresa;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Un usuario (no administrador) sin empresas asignadas no puede usar el panel. */
class EnsureTieneEmpresa
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() && Empresa::permitidas($request->user()) === []) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'Tu usuario no tiene ninguna empresa asignada. Pedile acceso a un administrador.',
            ]);
        }

        return $next($request);
    }
}
