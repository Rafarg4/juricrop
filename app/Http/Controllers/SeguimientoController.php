<?php

namespace App\Http\Controllers;

use App\Models\Seguimiento;
use App\Models\Venta;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SeguimientoController extends Controller
{
    public function store(Request $request, Venta $venta): RedirectResponse
    {
        $data = $request->validate([
            'fecha' => ['required', 'date', 'before_or_equal:today'],
            'descripcion' => ['required', 'string', 'max:2000'],
        ], [], [
            'fecha' => 'fecha',
            'descripcion' => 'descripción',
        ]);

        $venta->seguimientos()->create($data + ['user_id' => $request->user()->id]);

        return $this->volver($venta)->with('success', 'Seguimiento registrado.');
    }

    public function destroy(Request $request, Seguimiento $seguimiento): RedirectResponse
    {
        abort_unless($seguimiento->puedeEliminar($request->user()), 403);

        $venta = $seguimiento->venta;
        $seguimiento->delete();

        return $this->volver($venta)->with('success', 'Seguimiento eliminado.');
    }

    private function volver(Venta $venta): RedirectResponse
    {
        return redirect()->to(route('ventas.show', $venta).'#seguimiento')->with('tab', 'seguimiento');
    }
}
