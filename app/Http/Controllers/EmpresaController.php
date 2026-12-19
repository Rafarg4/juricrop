<?php

namespace App\Http\Controllers;

use App\Support\Empresa;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EmpresaController extends Controller
{
    public function cambiar(Request $request): RedirectResponse
    {
        // Solo puede pasar a una de las empresas que tiene asignadas (el administrador, a cualquiera).
        $data = $request->validate(
            ['empresa' => ['required', Rule::in(Empresa::permitidas())]],
            ['empresa.in' => 'No tenés acceso a esa empresa.'],
        );

        Empresa::cambiar($data['empresa']);

        // Clientes existe en todas las empresas: si estaba ahí, sigue ahí.
        $destino = str_contains((string) url()->previous(), '/panel/clientes') ? route('clientes.index') : route('dashboard');

        return redirect($destino)->with('success', 'Ahora estás trabajando en '.Empresa::nombre().'.');
    }
}
