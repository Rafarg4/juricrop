<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\Cuota;
use App\Models\Pago;
use App\Models\Venta;
use App\Services\Mora;
use App\Support\Empresa;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Mora $mora): View
    {
        // Las demás empresas todavía solo tienen Clientes.
        if (! Empresa::es(Empresa::LA_RESERVA)) {
            return $this->inicioEmpresa();
        }

        $inicioMes = today()->startOfMonth();
        $finMes = today()->endOfMonth();

        // Cuotas vencidas agrupadas por venta (la deuda más antigua primero).
        $vencidasPorVenta = Cuota::query()
            ->vencidas()
            ->selectRaw('venta_id, COUNT(*) as cantidad, MIN(fecha_vencimiento) as desde, SUM(monto - monto_pagado) as monto')
            ->groupBy('venta_id')
            ->orderBy('desde')
            ->get();
        $ventas = Venta::with('cliente')->findMany($vencidasPorVenta->pluck('venta_id'))->keyBy('id');
        $vencidasPorVenta->each(fn ($fila) => $fila->setRelation('venta', $ventas[$fila->venta_id]));

        // Mora pendiente (se calcula al día de hoy).
        $cuotasVencidas = Cuota::vencidas()->with('venta')->get();
        $moras = $mora->calcular($cuotasVencidas);
        $moraPorVenta = collect();
        $moraPorMoneda = collect();
        foreach ($cuotasVencidas->whereIn('id', $moras->keys()) as $c) {
            $moraPorVenta->put($c->venta_id, ($moraPorVenta[$c->venta_id] ?? 0) + $moras[$c->id]['mora']);
            $moraPorMoneda->put($c->venta->moneda, ($moraPorMoneda[$c->venta->moneda] ?? 0) + $moras[$c->id]['mora']);
        }
        $vencidasPorVenta->each(fn ($fila) => $fila->mora = (float) ($moraPorVenta[$fila->venta_id] ?? 0));

        // Totales por moneda (no se suman dólares con guaraníes).
        $montoVencido = Cuota::query()->vencidas()
            ->join('ventas', 'ventas.id', '=', 'cuotas.venta_id')
            ->selectRaw('ventas.moneda, SUM(cuotas.monto - cuotas.monto_pagado) as total')
            ->groupBy('ventas.moneda')
            ->pluck('total', 'moneda');

        $cobradoMes = Pago::activos()
            ->whereBetween('pagos.fecha', [$inicioMes, $finMes])
            ->join('ventas', 'ventas.id', '=', 'pagos.venta_id')
            ->selectRaw('ventas.moneda, SUM(pagos.monto + pagos.mora) as total, COUNT(*) as cantidad')
            ->groupBy('ventas.moneda')
            ->get()
            ->keyBy('moneda');

        $porVencerMes = Cuota::query()
            ->where('cuotas.estado', '!=', Cuota::PAGADA)
            ->whereBetween('cuotas.fecha_vencimiento', [today(), $finMes])
            ->join('ventas', 'ventas.id', '=', 'cuotas.venta_id')
            ->where('ventas.estado', '!=', 'liquidada')
            ->selectRaw('ventas.moneda, SUM(cuotas.monto - cuotas.monto_pagado) as total, COUNT(*) as cantidad')
            ->groupBy('ventas.moneda')
            ->get()
            ->keyBy('moneda');

        return view('dashboard', [
            'vencidasPorVenta' => $vencidasPorVenta,
            'cuotasVencidas' => (int) $vencidasPorVenta->sum('cantidad'),
            'montoVencido' => $montoVencido,
            'moraPorMoneda' => $moraPorMoneda,
            'cobradoMes' => $cobradoMes,
            'porVencerMes' => $porVencerMes,
            'cobrosMes' => Pago::activos()
                ->with(['venta.cliente', 'cuotas'])
                ->whereBetween('fecha', [$inicioMes, $finMes])
                ->latest('fecha')->latest('id')
                ->take(8)
                ->get(),
            'ventasActivas' => Venta::where('estado', 'activa')
                ->whereHas('cuotas', fn ($q) => $q->where('estado', '!=', Cuota::PAGADA))
                ->count(),
            'mes' => $inicioMes,
        ]);
    }

    private function inicioEmpresa(): View
    {
        $clientes = Cliente::deEmpresa();

        return view('empresas.inicio', [
            'empresa' => Empresa::datos(),
            'totalClientes' => (clone $clientes)->count(),
            'nuevosMes' => (clone $clientes)->where('created_at', '>=', today()->startOfMonth())->count(),
            'recientes' => (clone $clientes)->latest()->latest('id')->limit(5)->get(),
            'compartida' => count(Empresa::delGrupo()) > 1,
        ]);
    }
}
