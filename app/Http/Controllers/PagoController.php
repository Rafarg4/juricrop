<?php

namespace App\Http\Controllers;

use App\Models\Cuota;
use App\Models\Pago;
use App\Models\Venta;
use App\Services\Mora;
use App\Services\RegistroDePagos;
use Illuminate\Http\JsonResponse;
use App\Support\Moneda;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use App\Support\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PagoController extends Controller
{
    public function __construct(private RegistroDePagos $registro, private Mora $mora) {}

    public function index(Request $request): View|BinaryFileResponse
    {
        $filtros = $this->filtros($request);
        $query = $this->consulta($filtros);

        if (in_array($request->query('exportar'), ['excel', 'csv'], true)) {
            return $this->exportarExcel((clone $query)->get(), $filtros);
        }

        // Totales del filtro (solo pagos activos), separados por moneda.
        $totales = (clone $query)
            ->reorder()
            ->setEagerLoads([])
            ->whereNull('pagos.anulado_at')
            ->join('ventas as v_tot', 'v_tot.id', '=', 'pagos.venta_id')
            ->selectRaw('v_tot.moneda, SUM(pagos.monto + pagos.mora) as total, SUM(pagos.mora) as mora, COUNT(*) as cantidad')
            ->groupBy('v_tot.moneda')
            ->get();

        return view('pagos.index', [
            'pagos' => $query->paginate(10)->withQueryString(),
            'filtros' => $filtros,
            'totales' => $totales,
        ]);
    }

    /** Paso previo al cobro: elegir la venta (solo las que tienen saldo pendiente). */
    public function nuevo(Request $request): View
    {
        $search = trim((string) $request->query('q'));

        $ventas = Venta::query()
            ->with('cliente')
            ->where('estado', 'activa')
            ->whereHas('cuotas', fn ($q) => $q->where('estado', '!=', Cuota::PAGADA))
            ->withCount(['cuotas as cuotas_vencidas_count' => fn ($q) => $q->vencidas()])
            ->withSum(['cuotas as saldo_pendiente' => fn ($q) => $q->where('estado', '!=', Cuota::PAGADA)], DB::raw('monto - monto_pagado'))
            ->withMin(['cuotas as proximo_vencimiento' => fn ($q) => $q->where('estado', '!=', Cuota::PAGADA)], 'fecha_vencimiento')
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('lote', 'like', "%{$search}%")
                ->orWhere('manzana', 'like', "%{$search}%")
                ->orWhereHas('cliente', fn ($c) => $c
                    ->where('documento', 'like', "%{$search}%")
                    ->orWhere('nombre', 'like', "%{$search}%")
                    ->orWhere('apellido', 'like', "%{$search}%"))))
            ->orderByDesc('cuotas_vencidas_count')
            ->orderBy('proximo_vencimiento')
            ->paginate(10)
            ->withQueryString();

        return view('pagos.nuevo', ['ventas' => $ventas, 'search' => $search]);
    }

    public function create(Venta $venta): View|RedirectResponse
    {
        if ($venta->estado === 'liquidada') {
            return redirect()->route('ventas.show', $venta)->with('error', 'Esta venta está liquidada (de baja): no se pueden registrar pagos.');
        }
        $venta->load('cliente');
        $pendientes = $venta->cuotas()->where('estado', '!=', Cuota::PAGADA)->get();

        if ($pendientes->isEmpty()) {
            return redirect()->route('ventas.show', $venta)->with('error', 'Esta venta no tiene cuotas pendientes.');
        }

        return view('pagos.create', [
            'venta' => $venta,
            'pendientes' => $pendientes,
            'cuotasJs' => $this->cuotasConMora($venta, $pendientes, today()),
            'moraAplica' => $this->mora->aplica($venta),
            'bancos' => Pago::whereNotNull('banco')->distinct()->orderBy('banco')->pluck('banco'),
        ]);
    }

    public function store(Request $request, Venta $venta): RedirectResponse
    {
        if ($venta->estado === 'liquidada') {
            return redirect()->route('ventas.show', $venta)->with('error', 'Esta venta está liquidada (de baja): no se pueden registrar pagos.');
        }

        $data = $request->validate([
            'fecha' => ['required', 'date', 'before_or_equal:today'],
            'monto' => ['required', 'numeric', 'gt:0'],
            'medio' => ['required', Rule::in(array_keys(Pago::MEDIOS))],
            'banco' => ['nullable', 'string', 'max:60'],
            'comprobante' => ['nullable', 'string', 'max:60'],
            'observacion' => ['nullable', 'string', 'max:255'],
            'condonar' => ['nullable', 'numeric', 'min:0'],
            'motivo_condonacion' => ['nullable', 'string', 'max:255'],
        ], [
            'fecha.before_or_equal' => 'La fecha del pago no puede ser futura.',
        ], [
            'medio' => 'medio de pago',
            'condonar' => 'descuento de mora',
            'motivo_condonacion' => 'motivo del descuento',
        ]);

        if ((float) ($data['condonar'] ?? 0) > 0) {
            abort_unless($request->user()->isAdmin(), 403, 'Solo un administrador puede aplicar descuentos de mora.');
        }

        $pago = $this->registro->registrar($venta, $data, $request->user());
        $pago->load('cuotas');

        $extra = (float) $pago->mora > 0 ? ' Incluye mora: '.$venta->dinero($pago->mora).'.' : '';
        $extra .= (float) $pago->mora_condonada > 0 ? ' Descuento de mora: '.$venta->dinero($pago->mora_condonada).'.' : '';

        return redirect()->route('ventas.show', $venta)
            ->with('success', "Pago registrado (recibo N° {$pago->numeroRecibo()}) — aplicado a cuota {$pago->detalleCuotas()}.{$extra}")
            ->with('recibo', $pago->id);
    }

    /** Cuotas pendientes con su mora a una fecha (para la vista previa del cobro). */
    public function mora(Request $request, Venta $venta): JsonResponse
    {
        $fecha = rescue(fn () => Carbon::parse($request->query('fecha'))->startOfDay(), today(), false);
        $pendientes = $venta->cuotas()->where('estado', '!=', Cuota::PAGADA)->get();

        return response()->json($this->cuotasConMora($venta, $pendientes, $fecha));
    }

    private function cuotasConMora(Venta $venta, $pendientes, Carbon $fecha): array
    {
        $dec = $venta->decimales();
        $moras = $this->mora->deVenta($venta->setRelation('cuotas', $pendientes), $fecha);

        return $pendientes->map(fn (Cuota $c) => [
            'n' => $c->orden,
            'ref' => $c->esRefuerzo(),
            'etq' => $c->esRefuerzo() ? $c->etiqueta() : 'N° '.$c->orden,
            'venc' => $c->fecha_vencimiento->format('d/m/Y'),
            'saldo' => round($c->saldo(), $dec),
            'vencida' => $c->fecha_vencimiento->lt($fecha),
            'mora' => (float) ($moras[$c->id]['mora'] ?? 0),
            'pun' => (float) ($moras[$c->id]['punitorio'] ?? 0),
            'dias' => (int) ($moras[$c->id]['dias'] ?? 0),
        ])->values()->all();
    }

    /** Recibo en formato ticket (80 mm por defecto, ?ancho=58 para impresoras chicas). */
    public function recibo(Request $request, Pago $pago): View
    {
        $pago->load(['venta.cliente', 'cuotas', 'user', 'anuladoPor']);
        $venta = $pago->venta;

        // Saldo de la venta inmediatamente después de este pago.
        $pagadoHasta = Pago::activos()->where('venta_id', $pago->venta_id)->where('id', '<=', $pago->id)->sum('monto');

        return view('pagos.recibo', [
            'pago' => $pago,
            'venta' => $venta,
            'saldo' => max($venta->totalEnCuotas() - (float) $pagadoHasta, 0),
            'cuotasPagadas' => $venta->cuotas()->where('estado', Cuota::PAGADA)->count(),
            'proxima' => $venta->cuotas()->where('estado', '!=', Cuota::PAGADA)->first(),
            'ancho' => $request->query('ancho') === '58' ? 58 : 80,
        ]);
    }

    private function filtros(Request $request): array
    {
        $fecha = fn ($v, $default) => rescue(fn () => $v ? Carbon::parse($v)->toDateString() : $default, $default, false);

        return [
            'desde' => $fecha($request->query('desde'), today()->startOfMonth()->toDateString()),
            'hasta' => $fecha($request->query('hasta'), today()->toDateString()),
            'q' => trim((string) $request->query('q')),
            'medio' => array_key_exists($request->query('medio'), Pago::MEDIOS) ? $request->query('medio') : '',
            'moneda' => in_array($request->query('moneda'), Moneda::codigos(), true) ? $request->query('moneda') : '',
            'estado' => in_array($request->query('estado'), ['activos', 'anulados', 'todos'], true) ? $request->query('estado') : 'activos',
        ];
    }

    private function consulta(array $f): Builder
    {
        return Pago::query()
            ->with(['venta.cliente', 'cuotas', 'user'])
            ->whereBetween('fecha', [$f['desde'], $f['hasta']])
            ->when($f['estado'] === 'activos', fn ($q) => $q->whereNull('anulado_at'))
            ->when($f['estado'] === 'anulados', fn ($q) => $q->whereNotNull('anulado_at'))
            ->when($f['medio'], fn ($q, $m) => $q->where('medio', $m))
            ->when($f['moneda'], fn ($q, $m) => $q->whereHas('venta', fn ($v) => $v->where('moneda', $m)))
            ->when($f['q'] !== '', function ($q) use ($f) {
                $s = $f['q'];
                $q->where(fn ($q) => $q
                    ->where('comprobante', 'like', "%{$s}%")
                    ->orWhere('banco', 'like', "%{$s}%")
                    ->when(ctype_digit($s), fn ($q) => $q->orWhere('pagos.id', (int) $s)) // N° de recibo
                    ->orWhereHas('venta', fn ($v) => $v
                        ->where('lote', 'like', "%{$s}%")
                        ->orWhereHas('cliente', fn ($c) => $c
                            ->where('documento', 'like', "%{$s}%")
                            ->orWhere('nombre', 'like', "%{$s}%")
                            ->orWhere('apellido', 'like', "%{$s}%"))));
            })
            ->orderByDesc('fecha')
            ->orderByDesc('id');
    }

    private function exportarExcel($pagos, array $f): BinaryFileResponse
    {
        $fecha = fn ($d) => Carbon::parse($d)->format('d/m/Y');
        $filtros = array_filter([
            $f['moneda'] ? 'Moneda: '.$f['moneda'] : null,
            $f['medio'] ? 'Medio: '.Pago::MEDIOS[$f['medio']] : null,
            $f['q'] !== '' ? 'Búsqueda: "'.$f['q'].'"' : null,
            ['activos' => null, 'anulados' => 'Solo anulados', 'todos' => 'Incluye anulados'][$f['estado']],
        ]);

        $excel = Excel::crear('Pagos')
            ->titulo(config('app.name').' — Pagos recibidos',
                'Del '.$fecha($f['desde']).' al '.$fecha($f['hasta']).($filtros ? ' · '.implode(' · ', $filtros) : '').' · Generado el '.now()->format('d/m/Y H:i'))
            ->columnas([
                'Recibo' => 9, 'Fecha' => 11, 'Cliente' => 26, 'Documento' => 12, 'Lote' => 7, 'Manzana' => 9,
                'Cuotas' => 18, 'Moneda' => 8, 'Cuotas pagadas' => 15, 'Mora' => 12, 'Descuento de mora' => 12, 'Total' => 15,
                'Medio' => 16, 'Banco' => 17, 'Comprobante' => 13, 'Observación' => 34, 'Estado' => 28, 'Registró' => 16,
            ]);

        foreach ($pagos as $p) {
            $d = $p->venta->decimales();
            $excel->fila([
                $p->numeroRecibo(), $p->fecha->format('d/m/Y'),
                $p->venta->cliente->apellido.', '.$p->venta->cliente->nombre, $p->venta->cliente->documento,
                $p->venta->lote, $p->venta->manzana, $p->detalleCuotas(), $p->venta->moneda,
                Excel::num($p->monto, $d), Excel::num($p->mora, $d), Excel::num($p->mora_condonada, $d), Excel::num($p->total(), $d),
                $p->medioNombre(), $p->banco, $p->comprobante, $p->observacion,
                $p->anulado() ? Excel::rojo('Anulado: '.$p->motivo_anulacion) : 'Activo', $p->user?->name,
            ]);
        }

        // Un total por moneda (solo pagos activos).
        foreach ($pagos->reject->anulado()->groupBy(fn ($p) => $p->venta->moneda) as $mon => $ps) {
            $d = Moneda::decimales($mon);
            $excel->totales([
                'Total '.$mon, '', $ps->count().' '.($ps->count() === 1 ? 'pago' : 'pagos'), '', '', '', '', $mon,
                Excel::num($ps->sum('monto'), $d), Excel::num($ps->sum('mora'), $d), Excel::num($ps->sum('mora_condonada'), $d),
                Excel::num($ps->sum(fn ($p) => $p->total()), $d),
            ]);
        }

        return $excel->descargar("pagos_{$f['desde']}_al_{$f['hasta']}.xlsx");
    }

    public function anular(Request $request, Pago $pago): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403, 'Solo un administrador puede anular pagos.');

        if ($pago->anulado()) {
            return back()->with('error', 'El pago ya estaba anulado.');
        }

        $data = $request->validate(['motivo' => ['required', 'string', 'max:255']], [], ['motivo' => 'motivo']);
        $this->registro->anular($pago, $request->user(), $data['motivo']);

        $venta = $pago->venta;

        return back()->with('success', "Pago N° {$pago->numeroRecibo()} anulado: se devolvieron ".$venta->dinero($pago->monto).' al saldo de la venta'
            .((float) $pago->mora > 0 ? ' y la mora cobrada volvió a quedar pendiente' : '')
            .'. Saldo actual: '.$venta->dinero($venta->saldoPendiente()).'.');
    }
}
