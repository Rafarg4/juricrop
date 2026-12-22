<?php

namespace App\Http\Controllers;

use App\Models\Ajuste;
use App\Models\Venta;
use App\Services\Mora;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Parámetros generales de la mora por atraso (solo administradores). */
class MoraController extends Controller
{
    public function edit(Mora $mora): View
    {
        return view('mora.edit', [
            'config' => $mora->config(),
            'activas' => Venta::where('estado', 'activa')->count(),
            'conMora' => Venta::where('estado', 'activa')->where('mora_tasa', '>', 0)->count(),
        ]);
    }

    public function update(Request $request, Mora $mora): RedirectResponse
    {
        $data = $request->validate([
            'tasa' => ['required', 'numeric', 'min:0', 'max:100'],
            'gracia' => ['required', 'integer', 'min:0', 'max:365'],
            'tope' => ['nullable', 'numeric', 'gt:0', 'max:1000'],
            'punitorio' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ], [], [
            'tasa' => 'tasa de mora mensual',
            'gracia' => 'días de gracia',
            'tope' => 'tope',
            'punitorio' => 'interés punitorio',
        ]);

        Ajuste::guardar([
            'mora_activa' => $request->boolean('activa') ? '1' : '0',
            'mora_tasa_mensual' => $data['tasa'],
            'mora_dias_gracia' => $data['gracia'],
            'mora_tope' => $data['tope'] ?? null,
            'mora_punitorio' => $data['punitorio'] ?? 0,
        ]);
        $mora->olvidarConfig();

        $mensaje = 'Parámetros de mora guardados.';
        if ($request->boolean('aplicar_existentes')) {
            $n = Venta::where('estado', 'activa')->update([
                'mora_tasa' => $data['tasa'],
                'mora_dias_gracia' => $data['gracia'],
                'mora_tope' => $data['tope'] ?? null,
                'mora_punitorio' => $data['punitorio'] ?? 0,
            ]);
            $mensaje .= " Se aplicaron a {$n} ".($n === 1 ? 'venta activa' : 'ventas activas').'.';
        }

        return redirect()->route('mora.edit')->with('success', $mensaje);
    }
}
