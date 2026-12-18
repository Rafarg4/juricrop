<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\Cuota;
use App\Models\Pago;
use App\Models\Venta;
use App\Services\Mora;
use App\Support\Empresa;
use App\Support\Moneda;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use App\Support\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReporteController extends Controller
{
    public function __construct(private Mora $mora) {}

    /** Tramos de atraso para el resumen de morosidad. */
    private const TRAMOS = [
        '1-30' => [1, 30],
        '31-60' => [31, 60],
        '61-90' => [61, 90],
        '+90' => [91, PHP_INT_MAX],
    ];

    public function index(): View
    {
        return view('reportes.index', [
            'morosos' => Cuota::vencidas()->join('ventas', 'ventas.id', '=', 'cuotas.venta_id')->distinct()->count('ventas.cliente_id'),
            'clientes' => Cliente::deEmpresa(Empresa::LA_RESERVA)->count(),
        ]);
    }

    // ------------------------------------------------------------------
    // Clientes morosos
    // ------------------------------------------------------------------

    public function morosos(Request $request): View|BinaryFileResponse
    {
        $filtros = [
            'q' => trim((string) $request->query('q')),
            'atraso' => in_array((int) $request->query('atraso'), [1, 30, 60, 90], true) ? (int) $request->query('atraso') : 1,
            'moneda' => in_array($request->query('moneda'), Moneda::codigos(), true) ? $request->query('moneda') : '',
        ];

        $cuotas = Cuota::vencidas()
            ->with('venta.cliente')
            ->when($filtros['moneda'], fn ($q, $m) => $q->whereHas('venta', fn ($v) => $v->where('moneda', $m)))
            ->get();

        $hoy = today();
        $moras = $this->mora->calcular($cuotas);
        $ultimoPago = Pago::activos()
            ->join('ventas', 'ventas.id', '=', 'pagos.venta_id')
            ->selectRaw('ventas.cliente_id, MAX(pagos.fecha) as ultimo')
            ->groupBy('ventas.cliente_id')
            ->pluck('ultimo', 'cliente_id');
        $moraDe = fn (Cuota $c) => (float) ($moras[$c->id]['mora'] ?? 0);

        // Una fila por cliente, con montos separados por moneda.
        $morosos = $cuotas->groupBy(fn ($c) => $c->venta->cliente_id)->map(function (Collection $cs) use ($hoy, $ultimoPago, $moraDe) {
            $cliente = $cs->first()->venta->cliente;
            $desde = $cs->min('fecha_vencimiento');

            return (object) [
                'cliente' => $cliente,
                'ventas' => $cs->pluck('venta')->unique('id')->values(),
                'cuotas' => $cs->count(),
                'desde' => $desde,
                'dias' => (int) $desde->diffInDays($hoy),
                'montos' => $cs->groupBy(fn ($c) => $c->venta->moneda)->map(fn ($g) => $g->sum(fn ($c) => $c->saldo())),
                'moras' => $cs->groupBy(fn ($c) => $c->venta->moneda)->map(fn ($g) => $g->sum($moraDe))->filter(),
                'ultimo_pago' => isset($ultimoPago[$cliente->id]) ? Carbon::parse($ultimoPago[$cliente->id]) : null,
            ];
        })
            ->filter(fn ($m) => $m->dias >= $filtros['atraso'])
            ->filter(function ($m) use ($filtros) {
                if ($filtros['q'] === '') {
                    return true;
                }
                $texto = mb_strtolower("{$m->cliente->documento} {$m->cliente->nombre} {$m->cliente->apellido} ".$m->ventas->map(fn ($v) => "{$v->lote} {$v->manzana}")->implode(' '));

                return str_contains($texto, mb_strtolower($filtros['q']));
            })
            ->sortByDesc('dias')
            ->values();

        if (in_array($request->query('exportar'), ['excel', 'csv'], true)) {
            return $this->excelMorosos($morosos, $filtros);
        }

        // Antigüedad de la deuda: monto por tramo y moneda (solo de los clientes listados).
        $ids = $morosos->pluck('cliente.id')->all();
        $tramos = collect(self::TRAMOS)->map(fn ($r) => collect());
        foreach ($cuotas as $c) {
            if (! in_array($c->venta->cliente_id, $ids, true)) {
                continue;
            }
            $dias = (int) $c->fecha_vencimiento->diffInDays($hoy);
            foreach (self::TRAMOS as $nombre => [$min, $max]) {
                if ($dias >= $min && $dias <= $max) {
                    $tramos[$nombre]->put($c->venta->moneda, ($tramos[$nombre][$c->venta->moneda] ?? 0) + $c->saldo());
                }
            }
        }

        $totales = collect();
        $totalesMora = collect();
        foreach ($morosos as $m) {
            foreach ($m->montos as $mon => $v) {
                $totales->put($mon, ($totales[$mon] ?? 0) + $v);
            }
            foreach ($m->moras as $mon => $v) {
                $totalesMora->put($mon, ($totalesMora[$mon] ?? 0) + $v);
            }
        }

        return view('reportes.morosos', compact('morosos', 'filtros', 'tramos', 'totales', 'totalesMora'));
    }

    private function excelMorosos(Collection $morosos, array $filtros): BinaryFileResponse
    {
        $extra = array_filter([
            $filtros['atraso'] > 1 ? 'Atraso de más de '.$filtros['atraso'].' días' : null,
            $filtros['moneda'] ? 'Moneda: '.$filtros['moneda'] : null,
            $filtros['q'] !== '' ? 'Búsqueda: "'.$filtros['q'].'"' : null,
        ]);

        $excel = Excel::crear('Clientes morosos')
            ->titulo(config('app.name').' — Clientes morosos',
                'Al '.today()->format('d/m/Y').($extra ? ' · '.implode(' · ', $extra) : '').' · Generado el '.now()->format('d/m/Y H:i'))
            ->columnas([
                'Cliente' => 26, 'Documento' => 12, 'Teléfono' => 14, 'Lotes' => 22, 'Cuotas vencidas' => 10,
                'Vencida desde' => 12, 'Días de atraso' => 10, 'Moneda' => 8, 'Monto vencido' => 15, 'Mora' => 13,
                'Total adeudado' => 15, 'Último pago' => 12,
            ]);

        $totales = [];
        foreach ($morosos as $m) {
            foreach ($m->montos as $mon => $monto) {
                $d = Moneda::decimales($mon);
                $mora = (float) ($m->moras[$mon] ?? 0);
                $excel->fila([
                    $m->cliente->apellido.', '.$m->cliente->nombre, $m->cliente->documento, $m->cliente->telefono,
                    $m->ventas->map(fn ($v) => "Lote {$v->lote} Mz {$v->manzana}")->implode(' / '),
                    Excel::num($m->cuotas, 0), $m->desde->format('d/m/Y'), Excel::num($m->dias, 0), $mon,
                    Excel::num($monto, $d), Excel::num($mora, $d), Excel::num($monto + $mora, $d),
                    $m->ultimo_pago?->format('d/m/Y') ?? Excel::rojo('Sin pagos'),
                ]);
                $totales[$mon]['clientes'] = ($totales[$mon]['clientes'] ?? 0) + 1;
                $totales[$mon]['cuotas'] = ($totales[$mon]['cuotas'] ?? 0) + $m->cuotas;
                $totales[$mon]['monto'] = ($totales[$mon]['monto'] ?? 0) + $monto;
                $totales[$mon]['mora'] = ($totales[$mon]['mora'] ?? 0) + $mora;
            }
        }
        foreach ($totales as $mon => $t) {
            $d = Moneda::decimales($mon);
            $excel->totales([
                'Total '.$mon, $t['clientes'].' '.($t['clientes'] === 1 ? 'cliente' : 'clientes'), '', '', Excel::num($t['cuotas'], 0), '', '', $mon,
                Excel::num($t['monto'], $d), Excel::num($t['mora'], $d), Excel::num($t['monto'] + $t['mora'], $d),
            ]);
        }

        return $excel->descargar('clientes_morosos_'.today()->format('Y-m-d').'.xlsx');
    }

    // ------------------------------------------------------------------
    // Estado de cuenta por cliente
    // ------------------------------------------------------------------

    public function clientes(Request $request): View
    {
        $search = trim((string) $request->query('q'));

        $clientes = Cliente::deEmpresa(Empresa::LA_RESERVA)
            ->withCount('ventas')
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('documento', 'like', "%{$search}%")
                ->orWhere('nombre', 'like', "%{$search}%")
                ->orWhere('apellido', 'like', "%{$search}%")))
            ->orderBy('apellido')->orderBy('nombre')
            ->paginate(10)
            ->withQueryString();

        return view('reportes.clientes', compact('clientes', 'search'));
    }

    public function cliente(Request $request, Cliente $cliente): View|BinaryFileResponse
    {
        $datos = $this->datosCliente($cliente, $request);

        if (in_array($request->query('exportar'), ['excel', 'csv'], true)) {
            return $this->excelPagosCliente($cliente, $datos['pagos'], $datos['desde'], $datos['hasta']);
        }

        return view('reportes.cliente', $datos);
    }

    public function extractoCliente(Request $request, Cliente $cliente): View
    {
        return view('reportes.cliente-extracto', $this->datosCliente($cliente, $request));
    }

    /** Ventas, cuotas vencidas, pagos y totales por moneda de un cliente. */
    private function datosCliente(Cliente $cliente, Request $request): array
    {
        $desde = rescue(fn () => $request->query('desde') ? Carbon::parse($request->query('desde'))->toDateString() : null, null, false);
        $hasta = rescue(fn () => $request->query('hasta') ? Carbon::parse($request->query('hasta'))->toDateString() : null, null, false);

        $ventas = $cliente->ventas()->with('cuotas')->orderBy('fecha_venta')->get();

        $ventas->each(function (Venta $v) {
            $moras = $this->mora->deVenta($v);
            $v->cuotas->each(fn ($c) => $c->mora = (float) ($moras[$c->id]['mora'] ?? 0));
            $v->mora = round($moras->sum('mora'), $v->decimales());
            $v->cobrado = (float) $v->entrega_inicial + (float) $v->cuotas->sum('monto_pagado');
            $v->saldo = round($v->cuotas->sum(fn ($c) => $c->saldo()), $v->decimales());
            $v->vencidas = $v->cuotas->filter->estaVencida();
            $v->monto_vencido = $v->vencidas->sum(fn ($c) => $c->saldo());
            $v->pagadas = $v->cuotas->where('estado', Cuota::PAGADA)->count();
            $v->proxima = $v->cuotas->first(fn ($c) => $c->estado !== Cuota::PAGADA && ! $c->estaVencida());
        });

        $pagos = Pago::activos()
            ->with(['venta', 'cuotas'])
            ->whereIn('venta_id', $ventas->pluck('id'))
            ->when($desde, fn ($q, $d) => $q->whereDate('fecha', '>=', $d))
            ->when($hasta, fn ($q, $h) => $q->whereDate('fecha', '<=', $h))
            ->orderBy('fecha')->orderBy('id')
            ->get();

        // Totales por moneda (no se mezclan dólares con guaraníes).
        $resumen = $ventas->groupBy('moneda')->map(fn ($vs, $mon) => (object) [
            'moneda' => $mon,
            'comprado' => $vs->sum(fn ($v) => (float) $v->entrega_inicial + $v->totalEnCuotas()),
            'cobrado' => $vs->sum('cobrado'),
            'saldo' => $vs->sum('saldo'),
            'vencido' => $vs->sum('monto_vencido'),
            'mora' => $vs->sum('mora'),
        ]);

        $vencidas = $ventas->flatMap(fn ($v) => $v->vencidas->map(fn ($c) => $c->setRelation('venta', $v)))
            ->sortBy('fecha_vencimiento')->values();

        return compact('cliente', 'ventas', 'pagos', 'resumen', 'vencidas', 'desde', 'hasta');
    }

    private function excelPagosCliente(Cliente $cliente, Collection $pagos, ?string $desde, ?string $hasta): BinaryFileResponse
    {
        $periodo = match (true) {
            $desde && $hasta => 'Del '.Carbon::parse($desde)->format('d/m/Y').' al '.Carbon::parse($hasta)->format('d/m/Y'),
            (bool) $desde => 'Desde el '.Carbon::parse($desde)->format('d/m/Y'),
            (bool) $hasta => 'Hasta el '.Carbon::parse($hasta)->format('d/m/Y'),
            default => 'Todos los pagos',
        };

        $excel = Excel::crear('Pagos del cliente')
            ->titulo("Pagos de {$cliente->apellido}, {$cliente->nombre} — Doc. {$cliente->documento}",
                $periodo.' · Generado el '.now()->format('d/m/Y H:i'))
            ->columnas([
                'Recibo' => 9, 'Fecha' => 11, 'Lote' => 7, 'Manzana' => 9, 'Cuotas' => 20, 'Moneda' => 8,
                'Cuotas pagadas' => 15, 'Mora' => 12, 'Total' => 15, 'Medio' => 16, 'Banco' => 17, 'Comprobante' => 13, 'Observación' => 34,
            ]);

        foreach ($pagos as $p) {
            $d = $p->venta->decimales();
            $excel->fila([
                $p->numeroRecibo(), $p->fecha->format('d/m/Y'), $p->venta->lote, $p->venta->manzana, $p->detalleCuotas(),
                $p->venta->moneda, Excel::num($p->monto, $d), Excel::num($p->mora, $d), Excel::num($p->total(), $d),
                $p->medioNombre(), $p->banco, $p->comprobante, $p->observacion,
            ]);
        }
        foreach ($pagos->groupBy(fn ($p) => $p->venta->moneda) as $mon => $ps) {
            $d = Moneda::decimales($mon);
            $excel->totales([
                'Total '.$mon, $ps->count().' '.($ps->count() === 1 ? 'pago' : 'pagos'), '', '', '', $mon,
                Excel::num($ps->sum('monto'), $d), Excel::num($ps->sum('mora'), $d), Excel::num($ps->sum(fn ($p) => $p->total()), $d),
            ]);
        }

        return $excel->descargar('pagos_'.str($cliente->apellido)->slug().'_'.$cliente->documento.'.xlsx');
    }
}
