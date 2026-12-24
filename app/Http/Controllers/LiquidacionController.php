<?php

namespace App\Http\Controllers;

use App\Models\Cuota;
use App\Models\Liquidacion;
use App\Models\Venta;
use App\Services\Liquidador;
use App\Services\Mora;
use App\Support\Moneda;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Liquidación de ventas de La Reserva por decaimiento de plazos (falta de pago):
 * se elige la venta, se calcula capital + interés moratorio + punitorio, y al guardarla la venta queda de baja ('liquidada').
 */
class LiquidacionController extends Controller
{
    public function __construct(private Liquidador $liquidador) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));

        $liquidaciones = Liquidacion::query()
            ->with('venta.cliente')
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->when(ctype_digit($search), fn ($q) => $q->orWhere('id', (int) $search))
                ->orWhereHas('venta', fn ($v) => $v
                    ->where('lote', 'like', "%{$search}%")
                    ->orWhere('manzana', 'like', "%{$search}%")
                    ->orWhereHas('cliente', fn ($c) => $c
                        ->where('documento', 'like', "%{$search}%")
                        ->orWhere('nombre', 'like', "%{$search}%")
                        ->orWhere('apellido', 'like', "%{$search}%")))))
            ->latest('fecha')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('liquidaciones.index', [
            'liquidaciones' => $liquidaciones,
            'search' => $search,
            'total' => Liquidacion::count(),
        ]);
    }

    public function create(Request $request, Mora $mora): View
    {
        $venta = $request->integer('venta') ? Venta::with('cliente')->find($request->integer('venta')) : null;
        if ($venta && $venta->estado !== 'activa') {
            $venta = null;
        }

        $search = trim((string) $request->query('q'));
        // Sin búsqueda no se lista nada: se busca la venta por cliente, documento, lote o manzana.
        $datos = ['venta' => $venta, 'search' => $search, 'ventas' => ! $venta && $search !== '' ? $this->ventasLiquidables($search) : null];

        if ($venta) {
            $cuotas = $venta->cuotas;
            $moras = $mora->deVenta($venta);
            $datos += [
                'capital' => $this->liquidador->lineasCapital($venta),
                'tituloCapital' => Liquidador::tituloCapital($venta),
                'pagosSistema' => $this->liquidador->pagosSistema($venta),
                'desde' => $this->liquidador->fechaDesde($venta) ?? today(),
                'resumen' => [
                    'cuotas' => $cuotas->count(),
                    'pagadas' => $cuotas->where('estado', Cuota::PAGADA)->count(),
                    'vencidas' => $cuotas->filter->estaVencida()->count(),
                    'pagado' => (float) $cuotas->sum('monto_pagado'),
                    'saldo' => (float) $cuotas->sum(fn ($c) => $c->saldo()),
                    'moraSistema' => round($moras->sum('mora'), $venta->decimales()),
                    'ultimoPago' => $venta->pagos()->activos()->max('fecha'),
                ],
            ];
        }

        return view('liquidaciones.create', $datos);
    }

    /** Búsqueda en vivo de ventas a liquidar (devuelve solo la lista de resultados). */
    public function buscar(Request $request): View
    {
        $search = trim((string) $request->query('q'));

        return view('liquidaciones._resultados', [
            'search' => $search,
            'ventas' => $search !== '' ? $this->ventasLiquidables($search) : null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        // Las filas de pagos vacías se ignoran.
        $request->merge(['pagos' => array_values(array_filter((array) $request->input('pagos', []), fn ($p) => is_array($p) && ($p['importe'] ?? '') !== '' && $p['importe'] !== null))]);

        $data = $request->validate([
            'venta_id' => ['required', Rule::exists('ventas', 'id')],
            'tipo' => ['required', Rule::in(array_keys(Liquidacion::TIPOS))],
            'fecha' => ['required', 'date'],
            'fecha_desde' => ['required', 'date', 'before_or_equal:fecha'],
            'tasa_moratorio' => ['required', 'numeric', 'min:0', 'max:100'],
            'tasa_punitorio' => ['required', 'numeric', 'min:0', 'max:100'],
            'pagos' => ['nullable', 'array', 'max:50'],
            'pagos.*.concepto' => ['nullable', 'string', 'max:120'],
            'pagos.*.moneda' => ['required', Rule::in(Moneda::codigos())],
            'pagos.*.importe' => ['required', 'numeric', 'gt:0', 'max:9999999999999'],
            'pagos.*.tipo_cambio' => ['nullable', 'numeric', 'gt:0', 'max:999999'],
            'observaciones' => ['nullable', 'string', 'max:5000'],
        ], [
            'fecha_desde.before_or_equal' => 'El inicio del período no puede ser posterior a la fecha de liquidación.',
        ], [
            'fecha' => 'fecha de liquidación',
            'fecha_desde' => 'inicio del período',
            'tasa_moratorio' => 'interés moratorio',
            'tasa_punitorio' => 'interés punitorio',
            'pagos.*.moneda' => 'moneda',
            'pagos.*.importe' => 'importe',
            'pagos.*.tipo_cambio' => 'tipo de cambio',
        ]);

        $venta = Venta::findOrFail($data['venta_id']);
        if ($venta->estado !== 'activa') {
            return redirect()->route('liquidaciones.create')->with('error', 'Esa venta ya no está activa: no se puede liquidar.');
        }
        if ($this->liquidador->pendientes($venta)->isEmpty()) {
            return redirect()->route('liquidaciones.create')->with('error', 'Esa venta no tiene cuotas pendientes.');
        }
        foreach ($data['pagos'] ?? [] as $i => $p) {
            if ($p['moneda'] !== $venta->moneda && empty($p['tipo_cambio'])) {
                throw ValidationException::withMessages(["pagos.$i.tipo_cambio" => 'Indicá el tipo de cambio del pago en '.Moneda::LISTA[$p['moneda']]['nombre'].'.']);
            }
        }

        $calculo = $this->liquidador->calcular(
            $venta,
            Carbon::parse($data['fecha']),
            Carbon::parse($data['fecha_desde']),
            (float) $data['tasa_moratorio'],
            (float) $data['tasa_punitorio'],
            $data['pagos'] ?? [],
        );

        $liquidacion = DB::transaction(function () use ($venta, $data, $calculo, $request) {
            $liquidacion = Liquidacion::create([
                ...$calculo,
                'venta_id' => $venta->id,
                'user_id' => $request->user()->id,
                'tipo' => $data['tipo'],
                'observaciones' => $data['observaciones'] ?? null,
                'estado_venta_anterior' => $venta->estado,
            ]);
            $venta->update(['estado' => 'liquidada']);

            return $liquidacion;
        });

        return redirect()->route('liquidaciones.show', $liquidacion)
            ->with('success', "Liquidación N° {$liquidacion->numero()} guardada. La venta quedó de baja (liquidada).");
    }

    public function show(Liquidacion $liquidacion): View
    {
        return view('liquidaciones.show', ['l' => $liquidacion->load(['venta.cliente', 'user'])]);
    }

    /** Versión para imprimir o guardar como PDF (A4). */
    public function imprimir(Liquidacion $liquidacion): View
    {
        return view('liquidaciones.imprimir', ['l' => $liquidacion->load(['venta.cliente', 'user'])]);
    }

    /** Anula la liquidación: la venta vuelve al estado que tenía. */
    public function destroy(Liquidacion $liquidacion): RedirectResponse
    {
        $venta = $liquidacion->venta;
        $numero = $liquidacion->numero();

        DB::transaction(function () use ($liquidacion, $venta) {
            $liquidacion->delete();
            if ($venta->estado === 'liquidada' && ! $venta->liquidaciones()->exists()) {
                $venta->update(['estado' => 'activa']);
                $venta->actualizarEstado();
            }
        });

        return redirect()->route('ventas.show', $venta)->with('success', "Liquidación N° {$numero} anulada: la venta volvió a estar activa.");
    }

    // ------------------------------------------------------------------

    /** Ventas activas con cuotas pendientes que coinciden con la búsqueda (primero las que tienen cuotas vencidas). */
    private function ventasLiquidables(string $search)
    {
        return Venta::query()
            ->with('cliente')
            ->where('estado', 'activa')
            ->whereHas('cuotas', fn ($q) => $q->where('estado', '!=', Cuota::PAGADA))
            ->where(function ($q) use ($search) {
                // Cada palabra tiene que aparecer en algún dato (cliente, documento, lote o manzana).
                foreach (preg_split('/\s+/', $search) as $palabra) {
                    $q->where(fn ($q) => $q
                        ->where('lote', 'like', "%{$palabra}%")
                        ->orWhere('manzana', 'like', "%{$palabra}%")
                        ->orWhereHas('cliente', fn ($c) => $c
                            ->where('documento', 'like', "%{$palabra}%")
                            ->orWhere('nombre', 'like', "%{$palabra}%")
                            ->orWhere('apellido', 'like', "%{$palabra}%")));
                }
            })
            ->withCount(['cuotas as cuotas_vencidas_count' => fn ($q) => $q->vencidas()])
            ->withSum(['cuotas as saldo_pendiente' => fn ($q) => $q->where('estado', '!=', Cuota::PAGADA)], DB::raw('monto - monto_pagado'))
            ->orderByDesc('cuotas_vencidas_count')
            ->paginate(8)
            ->withPath(route('liquidaciones.create'))
            ->appends(['q' => $search]);
    }
}
