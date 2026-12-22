<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\Presupuesto;
use App\Support\Empresa;
use App\Support\Moneda;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Presupuestos de Jurídico: alta, edición, estado e impresión en PDF. */
class PresupuestoController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));
        $estado = (string) $request->query('estado');

        $presupuestos = Presupuesto::query()
            ->with('cliente')
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('asunto', 'like', "%{$search}%")
                ->when(ctype_digit($search), fn ($q) => $q->orWhere('id', (int) $search))
                ->orWhereHas('cliente', fn ($c) => $c
                    ->where('documento', 'like', "%{$search}%")
                    ->orWhere('nombre', 'like', "%{$search}%")
                    ->orWhere('apellido', 'like', "%{$search}%"))))
            ->when(isset(Presupuesto::ESTADOS[$estado]), fn ($q) => $q->where('estado', $estado))
            ->latest('fecha')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('presupuestos.index', [
            'presupuestos' => $presupuestos,
            'search' => $search,
            'estado' => $estado,
            'total' => Presupuesto::count(),
            'conteo' => Presupuesto::selectRaw('estado, COUNT(*) as n')->groupBy('estado')->pluck('n', 'estado'),
        ]);
    }

    public function create(Request $request): View
    {
        return view('presupuestos.form', [
            'presupuesto' => new Presupuesto([
                'cliente_id' => $request->integer('cliente') ?: null,
                'fecha' => today(),
                'validez_dias' => 15,
                'moneda' => 'PYG',
                'estado' => 'pendiente',
            ]),
            'items' => [['descripcion' => '', 'cantidad' => 1, 'precio' => '']],
            'clientes' => $this->clientes(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $presupuesto = DB::transaction(fn () => $this->guardar(new Presupuesto(['user_id' => $request->user()->id]), $request));

        return redirect()->route('presupuestos.show', $presupuesto)->with('success', "Presupuesto N° {$presupuesto->numero()} creado.");
    }

    public function show(Presupuesto $presupuesto): View
    {
        $presupuesto->load(['cliente', 'items', 'user', 'cobros.user']);

        return view('presupuestos.show', [
            'presupuesto' => $presupuesto,
            'cobrado' => $presupuesto->cobrado(),
        ]);
    }

    /** Versión para imprimir o guardar como PDF (A4). */
    public function imprimir(Presupuesto $presupuesto): View
    {
        return view('presupuestos.imprimir', ['presupuesto' => $presupuesto->load(['cliente', 'items', 'user'])]);
    }

    public function edit(Presupuesto $presupuesto): View
    {
        $presupuesto->load('items');

        return view('presupuestos.form', [
            'presupuesto' => $presupuesto,
            'items' => $presupuesto->items->map(fn ($i) => ['descripcion' => $i->descripcion, 'cantidad' => 0 + $i->cantidad, 'precio' => 0 + $i->precio])->all(),
            'clientes' => $this->clientes(),
        ]);
    }

    public function update(Request $request, Presupuesto $presupuesto): RedirectResponse
    {
        DB::transaction(fn () => $this->guardar($presupuesto, $request));

        return redirect()->route('presupuestos.show', $presupuesto)->with('success', "Presupuesto N° {$presupuesto->numero()} actualizado.");
    }

    public function estado(Request $request, Presupuesto $presupuesto): RedirectResponse
    {
        $data = $request->validate(['estado' => ['required', Rule::in(array_keys(Presupuesto::ESTADOS))]]);
        $presupuesto->update($data);

        return back()->with('success', "Presupuesto N° {$presupuesto->numero()}: {$presupuesto->estadoNombre()}.");
    }

    public function destroy(Presupuesto $presupuesto): RedirectResponse
    {
        $numero = $presupuesto->numero();
        $presupuesto->delete(); // los ítems se borran en cascada; los pagos quedan sin presupuesto

        return redirect()->route('presupuestos.index')->with('success', "Presupuesto N° {$numero} eliminado.");
    }

    // ------------------------------------------------------------------

    private function clientes()
    {
        return Cliente::where('grupo', Empresa::GRUPO_GENERAL)->orderBy('apellido')->orderBy('nombre')->get();
    }

    private function guardar(Presupuesto $presupuesto, Request $request): Presupuesto
    {
        $data = $request->validate([
            'cliente_id' => ['required', Rule::exists('clientes', 'id')->where('grupo', Empresa::GRUPO_GENERAL)],
            'fecha' => ['required', 'date'],
            'validez_dias' => ['required', 'integer', 'min:1', 'max:365'],
            'asunto' => ['required', 'string', 'max:255'],
            'moneda' => ['required', Rule::in(Moneda::codigos())],
            'observaciones' => ['nullable', 'string', 'max:5000'],
            'estado' => ['required', Rule::in(array_keys(Presupuesto::ESTADOS))],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.descripcion' => ['required', 'string', 'max:255'],
            'items.*.cantidad' => ['required', 'numeric', 'gt:0', 'max:99999'],
            'items.*.precio' => ['required', 'numeric', 'min:0', 'max:9999999999999'],
        ], [
            'items.required' => 'Agregá al menos un ítem al presupuesto.',
            'items.*.descripcion.required' => 'Cada ítem necesita una descripción.',
            'items.*.precio.required' => 'Cada ítem necesita un precio.',
        ], [
            'cliente_id' => 'cliente',
            'validez_dias' => 'validez',
            'items.*.descripcion' => 'descripción',
            'items.*.cantidad' => 'cantidad',
            'items.*.precio' => 'precio',
        ]);

        $dec = Moneda::decimales($data['moneda']);
        $items = collect($data['items'])->values()->map(fn ($i, $n) => [
            'orden' => $n,
            'descripcion' => trim($i['descripcion']),
            'cantidad' => round((float) $i['cantidad'], 2),
            'precio' => round((float) $i['precio'], $dec),
            'subtotal' => round((float) $i['cantidad'] * (float) $i['precio'], $dec),
        ]);

        $presupuesto->fill([...collect($data)->except('items')->all(), 'total' => round($items->sum('subtotal'), $dec)])->save();
        $presupuesto->items()->delete();
        $presupuesto->items()->createMany($items->all());

        // Quien recibe un presupuesto pasa a ser cliente de Jurídico.
        $presupuesto->cliente->agregarAEmpresa(Empresa::JURIDICO);

        return $presupuesto;
    }
}
