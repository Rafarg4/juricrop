<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\CobroJuridico;
use App\Models\Pago;
use App\Models\Presupuesto;
use App\Support\Empresa;
use App\Support\Moneda;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Illuminate\View\View;

/** Pagos de clientes de Jurídico: registro simple con sus datos básicos. */
class CobroJuridicoController extends Controller
{
    public function index(Request $request): View
    {
        $fecha = fn ($v, $default) => rescue(fn () => $v ? Carbon::parse($v)->toDateString() : $default, $default, false);
        $desde = $fecha($request->query('desde'), today()->startOfMonth()->toDateString());
        $hasta = $fecha($request->query('hasta'), today()->toDateString());
        $search = trim((string) $request->query('q'));

        $query = CobroJuridico::query()
            ->with(['cliente', 'presupuesto', 'user'])
            ->whereDate('fecha', '>=', $desde)
            ->whereDate('fecha', '<=', $hasta)
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('concepto', 'like', "%{$search}%")
                ->orWhere('comprobante', 'like', "%{$search}%")
                ->orWhereHas('cliente', fn ($c) => $c
                    ->where('documento', 'like', "%{$search}%")
                    ->orWhere('nombre', 'like', "%{$search}%")
                    ->orWhere('apellido', 'like', "%{$search}%"))));

        return view('cobros.index', [
            'cobros' => (clone $query)->orderByDesc('fecha')->orderByDesc('id')->paginate(15)->withQueryString(),
            'totales' => (clone $query)->selectRaw('moneda, SUM(monto) as total, COUNT(*) as cantidad')->groupBy('moneda')->get(),
            'desde' => $desde,
            'hasta' => $hasta,
            'search' => $search,
        ]);
    }

    public function create(Request $request): View
    {
        $presupuesto = $request->integer('presupuesto') ? Presupuesto::find($request->integer('presupuesto')) : null;

        return view('cobros.form', [
            'cobro' => new CobroJuridico([
                'cliente_id' => $presupuesto?->cliente_id ?? ($request->integer('cliente') ?: null),
                'presupuesto_id' => $presupuesto?->id,
                'fecha' => today(),
                'moneda' => $presupuesto?->moneda ?? 'PYG',
                'medio' => 'efectivo',
                'concepto' => $presupuesto ? "Presupuesto N° {$presupuesto->numero()} - {$presupuesto->asunto}" : '',
            ]),
            ...$this->opciones(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $cobro = CobroJuridico::create([...$this->validated($request), 'user_id' => $request->user()->id]);
        $cobro->cliente->agregarAEmpresa(Empresa::JURIDICO);

        return $this->volver($cobro)->with('success', 'Pago de '.$cobro->cliente->nombre_completo.' registrado: '.$cobro->dinero().'.');
    }

    public function edit(CobroJuridico $cobro): View
    {
        return view('cobros.form', ['cobro' => $cobro, ...$this->opciones()]);
    }

    public function update(Request $request, CobroJuridico $cobro): RedirectResponse
    {
        $cobro->update($this->validated($request));

        return $this->volver($cobro)->with('success', 'Pago actualizado.');
    }

    public function destroy(CobroJuridico $cobro): RedirectResponse
    {
        $cobro->delete();

        return back()->with('success', 'Pago de '.$cobro->cliente->nombre_completo.' por '.$cobro->dinero().' eliminado.');
    }

    // ------------------------------------------------------------------

    private function volver(CobroJuridico $cobro): RedirectResponse
    {
        return $cobro->presupuesto_id
            ? redirect()->route('presupuestos.show', $cobro->presupuesto_id)
            : redirect()->route('cobros.index');
    }

    private function opciones(): array
    {
        return [
            'clientes' => Cliente::where('grupo', Empresa::GRUPO_GENERAL)->orderBy('apellido')->orderBy('nombre')->get(),
            'presupuestos' => Presupuesto::with('cliente')->where('estado', '!=', 'rechazado')->latest('id')->get(),
        ];
    }

    private function validated(Request $request): array
    {
        $validator = validator($request->all(), [
            'cliente_id' => ['required', Rule::exists('clientes', 'id')->where('grupo', Empresa::GRUPO_GENERAL)],
            'presupuesto_id' => ['nullable', Rule::exists('presupuestos', 'id')],
            'fecha' => ['required', 'date', 'before_or_equal:today'],
            'moneda' => ['required', Rule::in(Moneda::codigos())],
            'monto' => ['required', 'numeric', 'gt:0', 'max:9999999999999'],
            'medio' => ['required', Rule::in(array_keys(Pago::MEDIOS))],
            'comprobante' => ['nullable', 'string', 'max:60'],
            'concepto' => ['required', 'string', 'max:255'],
            'observacion' => ['nullable', 'string', 'max:255'],
        ], [
            'fecha.before_or_equal' => 'La fecha del pago no puede ser futura.',
        ], [
            'cliente_id' => 'cliente',
            'presupuesto_id' => 'presupuesto',
            'medio' => 'medio de pago',
        ]);

        // El presupuesto elegido tiene que ser del mismo cliente.
        $validator->after(function (Validator $v) use ($request) {
            $p = $request->filled('presupuesto_id') ? Presupuesto::find($request->integer('presupuesto_id')) : null;
            if ($p && $p->cliente_id !== $request->integer('cliente_id')) {
                $v->errors()->add('presupuesto_id', 'El presupuesto elegido es de otro cliente.');
            }
        });

        $data = $validator->validate();
        $data['monto'] = round((float) $data['monto'], Moneda::decimales($data['moneda']));

        return $data;
    }
}
