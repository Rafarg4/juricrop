<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\Liquidacion;
use App\Models\Cuota;
use App\Models\Venta;
use App\Services\Mora;
use App\Services\PlanDePagos;
use App\Support\Empresa;
use App\Support\Moneda;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class VentaController extends Controller
{
    private const REGLAS_MORA = [
        'mora_tasa' => ['nullable', 'numeric', 'min:0', 'max:100'],
        'mora_dias_gracia' => ['nullable', 'integer', 'min:0', 'max:365'],
        'mora_tope' => ['nullable', 'numeric', 'gt:0', 'max:1000'],
        'mora_punitorio' => ['nullable', 'numeric', 'min:0', 'max:100'],
    ];

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));

        $ventas = Venta::query()
            ->with('cliente')
            ->withCount([
                'cuotas',
                'cuotas as cuotas_pagadas_count' => fn ($q) => $q->where('estado', Cuota::PAGADA),
                'cuotas as cuotas_vencidas_count' => fn ($q) => $q->vencidas(),
            ])
            ->withMin(['cuotas as proximo_vencimiento' => fn ($q) => $q->where('estado', '!=', Cuota::PAGADA)], 'fecha_vencimiento')
            ->withSum('cuotas as pagado_cuotas', 'monto_pagado')
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('lote', 'like', "%{$search}%")
                ->orWhere('manzana', 'like', "%{$search}%")
                ->orWhereHas('cliente', fn ($c) => $c
                    ->where('documento', 'like', "%{$search}%")
                    ->orWhere('nombre', 'like', "%{$search}%")
                    ->orWhere('apellido', 'like', "%{$search}%"))))
            ->latest('fecha_venta')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('ventas.index', [
            'ventas' => $ventas,
            'search' => $search,
            'total' => Venta::count(),
        ]);
    }

    public function create(Request $request, Mora $mora): View
    {
        $config = $mora->config();
        $liq = $request->integer('refinancia') ? Liquidacion::with('venta')->find($request->integer('refinancia')) : null;

        return view('ventas.form', [
            'venta' => new Venta([
                'cliente_id' => $liq?->venta->cliente_id ?? ($request->integer('cliente') ?: null),
                'lote' => $liq?->venta->lote,
                'manzana' => $liq?->venta->manzana,
                'superficie' => $liq?->venta->superficie,
                'precio_total' => $liq?->saldo_total,
                'observaciones' => $liq ? "Refinanciación de la liquidación N° {$liq->numero()} del {$liq->fecha->format('d/m/Y')} (saldo total {$liq->dinero($liq->saldo_total)})." : null,
                'moneda' => $liq?->moneda ?? 'USD',
                'fecha_venta' => today(),
                'fecha_primer_vencimiento' => today()->addMonthNoOverflow(),
                'tasa_interes' => 0,
                'entrega_inicial' => 0,
                'mora_tasa' => $config['activa'] ? $config['tasa'] : 0,
                'mora_dias_gracia' => $config['gracia'],
                'mora_tope' => $config['tope'],
                'mora_punitorio' => $config['activa'] ? $config['punitorio'] : 0,
            ]),
            'moraActiva' => $config['activa'],
            'clientes' => Cliente::deEmpresa(Empresa::LA_RESERVA)->orderBy('apellido')->orderBy('nombre')->get(),
            'bloqueada' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $venta = DB::transaction(function () use ($data, $request) {
            $venta = new Venta(['user_id' => $request->user()->id, 'estado' => 'activa']);
            $this->guardarConPlan($venta, $data);

            return $venta;
        });

        return redirect()->route('ventas.show', $venta)
            ->with('success', "Venta registrada: se generaron {$venta->cantidad_cuotas} cuotas".($venta->refuerzos_cantidad ? " y {$venta->refuerzos_cantidad} ".($venta->refuerzos_cantidad === 1 ? 'refuerzo' : 'refuerzos') : '').'.');
    }

    public function show(Venta $venta, Mora $mora): View
    {
        $venta->load(['cliente', 'cuotas', 'user']);
        $cuotas = $venta->cuotas;
        $moras = $mora->deVenta($venta);

        return view('ventas.show', [
            'venta' => $venta,
            'cuotas' => $cuotas,
            'pagado' => (float) $cuotas->sum('monto_pagado'),
            'pagadas' => $cuotas->where('estado', Cuota::PAGADA)->count(),
            'vencidas' => $cuotas->filter->estaVencida(),
            'proxima' => $cuotas->first(fn ($c) => $c->estado !== Cuota::PAGADA),
            'pagos' => $venta->pagos()->with(['cuotas', 'user', 'anuladoPor'])->latest('fecha')->latest('id')->get(),
            'moras' => $moras,
            'moraTotal' => round($moras->sum('mora'), $venta->decimales()),
            'punitorioTotal' => round($moras->sum('punitorio'), $venta->decimales()),
            'seguimientos' => $venta->seguimientos()->with('user')->get(),
        ]);
    }

    /** Estado de cuenta imprimible de la venta. */
    public function extracto(Venta $venta, Mora $mora): View
    {
        $venta->load(['cliente', 'cuotas']);
        $moras = $mora->deVenta($venta);
        $cuotas = $venta->cuotas;
        $vencidas = $cuotas->filter->estaVencida();
        $pagado = (float) $cuotas->sum('monto_pagado');

        return view('ventas.extracto', [
            'venta' => $venta,
            'cuotas' => $cuotas,
            'pagos' => $venta->pagos()->activos()->with('cuotas')->orderBy('fecha')->orderBy('id')->get(),
            'pagado' => $pagado,
            'saldo' => max($venta->totalEnCuotas() - $pagado, 0),
            'pagadas' => $cuotas->where('estado', Cuota::PAGADA)->count(),
            'vencidas' => $vencidas,
            'montoVencido' => $vencidas->sum(fn ($c) => $c->saldo()),
            'proxima' => $cuotas->first(fn ($c) => $c->estado !== Cuota::PAGADA && ! $c->estaVencida()),
            'moras' => $moras,
            'moraTotal' => round($moras->sum('mora'), $venta->decimales()),
            'punitorioTotal' => round($moras->sum('punitorio'), $venta->decimales()),
        ]);
    }

    public function edit(Venta $venta): View
    {
        return view('ventas.form', [
            'venta' => $venta,
            'clientes' => Cliente::deEmpresa(Empresa::LA_RESERVA)->orderBy('apellido')->orderBy('nombre')->get(),
            'bloqueada' => $venta->tienePagos(),
            'moraActiva' => app(Mora::class)->activa(),
        ]);
    }

    public function update(Request $request, Venta $venta): RedirectResponse
    {
        if ($venta->tienePagos()) {
            // Con pagos registrados solo se editan los datos descriptivos.
            $venta->update(self::normalizarMora($request->validate([
                'lote' => ['required', 'string', 'max:30'],
                'manzana' => ['required', 'string', 'max:30'],
                'superficie' => ['nullable', 'numeric', 'min:0'],
                'observaciones' => ['nullable', 'string', 'max:2000'],
                ...self::REGLAS_MORA,
            ])));

            return redirect()->route('ventas.show', $venta)->with('success', 'Venta actualizada.');
        }

        DB::transaction(fn () => $this->guardarConPlan($venta, $this->validated($request)));

        return redirect()->route('ventas.show', $venta)
            ->with('success', 'Venta actualizada y cuotas regeneradas.');
    }

    public function destroy(Venta $venta): RedirectResponse
    {
        if ($venta->tienePagos()) {
            return back()->with('error', 'No se puede eliminar una venta que ya tiene pagos registrados.');
        }

        $venta->delete();

        return redirect()->route('ventas.index')->with('success', 'Venta eliminada.');
    }

    /** Calcula el plan, guarda la venta y (re)genera sus cuotas. */
    private function guardarConPlan(Venta $venta, array $data): void
    {
        // Quien compra un lote pasa a ser cliente de La Reserva.
        Cliente::find($data['cliente_id'])?->agregarAEmpresa(Empresa::LA_RESERVA);

        $decimales = Moneda::decimales($data['moneda']);
        $financiado = round($data['precio_total'] - ($data['entrega_inicial'] ?? 0), $decimales);

        $venta->fill([
            ...$data,
            'entrega_inicial' => $data['entrega_inicial'] ?? 0,
            'tasa_interes' => $data['tasa_interes'] ?? 0,
        ]);

        $plan = PlanDePagos::generar(
            $financiado,
            (float) ($data['tasa_interes'] ?? 0),
            (int) $data['cantidad_cuotas'],
            $data['fecha_primer_vencimiento'],
            $decimales,
            $venta->refuerzosParaPlan(),
            $data['cuota_pactada'] ?? null,
        );

        $venta->fill([
            'monto_financiado' => $financiado,
            'monto_cuota' => PlanDePagos::montoCuota($plan),
            'total_intereses' => round(array_sum(array_column($plan, 'interes')), $decimales),
        ])->save();

        $venta->cuotas()->delete();
        $venta->cuotas()->createMany($plan);
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'cliente_id' => ['required', Rule::exists('clientes', 'id')->where('grupo', Empresa::GRUPO_GENERAL)],
            'lote' => ['required', 'string', 'max:30'],
            'manzana' => ['required', 'string', 'max:30'],
            'superficie' => ['nullable', 'numeric', 'min:0'],
            'fecha_venta' => ['required', 'date'],
            'moneda' => ['required', Rule::in(Moneda::codigos())],
            'precio_total' => ['required', 'numeric', 'gt:0'],
            'entrega_inicial' => ['nullable', 'numeric', 'min:0'],
            'fecha_entrega' => ['nullable', 'date'],
            'tasa_interes' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'cantidad_cuotas' => ['required', 'integer', 'min:1', 'max:360'],
            'fecha_primer_vencimiento' => ['required', 'date'],
            'cuota_pactada' => ['nullable', 'numeric', 'gt:0'],
            'refuerzos_cantidad' => ['nullable', 'integer', 'min:0', 'max:50'],
            'refuerzo_monto' => ['nullable', 'required_unless:refuerzos_cantidad,0,null', 'numeric', 'gt:0'],
            'fecha_primer_refuerzo' => ['nullable', 'required_unless:refuerzos_cantidad,0,null', 'date'],
            'refuerzo_cada_meses' => ['nullable', 'integer', 'min:1', 'max:60'],
            'observaciones' => ['nullable', 'string', 'max:2000'],
            ...self::REGLAS_MORA,
        ], [], [
            'cuota_pactada' => 'cuota pactada',
            'refuerzos_cantidad' => 'cantidad de refuerzos',
            'refuerzo_monto' => 'monto del refuerzo',
            'fecha_primer_refuerzo' => 'primer refuerzo',
            'refuerzo_cada_meses' => 'frecuencia de los refuerzos',
            'cliente_id' => 'cliente',
            'fecha_venta' => 'fecha de venta',
            'precio_total' => 'precio total',
            'entrega_inicial' => 'entrega inicial',
            'fecha_entrega' => 'fecha de entrega',
            'tasa_interes' => 'tasa de interés',
            'cantidad_cuotas' => 'cantidad de cuotas',
            'fecha_primer_vencimiento' => 'primer vencimiento',
            'mora_tasa' => 'tasa de mora',
            'mora_dias_gracia' => 'días de gracia',
            'mora_tope' => 'tope de mora',
            'mora_punitorio' => 'interés punitorio',
        ]);

        if (($data['entrega_inicial'] ?? 0) >= $data['precio_total']) {
            throw ValidationException::withMessages([
                'entrega_inicial' => 'La entrega inicial debe ser menor que el precio total (debe quedar un saldo a financiar).',
            ]);
        }

        // Refuerzos: si no hay, se guardan en cero.
        $cantRef = (int) ($data['refuerzos_cantidad'] ?? 0);
        $data['refuerzos_cantidad'] = $cantRef;
        $data['refuerzo_monto'] = $cantRef > 0 ? (float) $data['refuerzo_monto'] : 0;
        $data['fecha_primer_refuerzo'] = $cantRef > 0 ? $data['fecha_primer_refuerzo'] : null;
        $data['refuerzo_cada_meses'] = (int) ($data['refuerzo_cada_meses'] ?? 12) ?: 12;
        $data['cuota_pactada'] = $data['cuota_pactada'] ?? null;

        $financiado = (float) $data['precio_total'] - (float) ($data['entrega_inicial'] ?? 0);
        $enRefuerzos = $cantRef * $data['refuerzo_monto'];
        if ($enRefuerzos >= $financiado) {
            throw ValidationException::withMessages([
                'refuerzo_monto' => 'Los refuerzos no pueden cubrir todo el monto a financiar.',
            ]);
        }
        if ($data['cuota_pactada'] !== null && $data['cuota_pactada'] * (int) $data['cantidad_cuotas'] + $enRefuerzos < $financiado - 0.01) {
            throw ValidationException::withMessages([
                'cuota_pactada' => 'Con esa cuota no se llega al monto a financiar.',
            ]);
        }

        return self::normalizarMora($data);
    }

    private static function normalizarMora(array $data): array
    {
        return [
            ...$data,
            'mora_tasa' => $data['mora_tasa'] ?? 0,
            'mora_dias_gracia' => $data['mora_dias_gracia'] ?? 0,
            'mora_tope' => $data['mora_tope'] ?? null,
            'mora_punitorio' => $data['mora_punitorio'] ?? 0,
        ];
    }
}
