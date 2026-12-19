<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Support\Empresa;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Clientes de la empresa seleccionada. La Reserva, Los Olivos y Jurídico comparten
 * la cartera (cada cliente se marca en una o varias); Tembiu tiene la suya aparte.
 */
class ClienteController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));
        $empresa = Empresa::actual();

        $clientes = $this->buscar(Cliente::deEmpresa($empresa), $search)
            ->orderBy('apellido')
            ->orderBy('nombre')
            ->paginate(10)
            ->withQueryString();
        Cliente::cargarEmpresas($clientes->getCollection());

        // Coincidencias en las otras empresas del grupo, para poder sumarlas a esta.
        $enOtras = collect();
        if ($search !== '' && count(Empresa::delGrupo()) > 1) {
            $enOtras = $this->buscar(Cliente::where('grupo', Empresa::grupo())->whereNot(fn ($q) => $q->deEmpresa($empresa)), $search)
                ->orderBy('apellido')->orderBy('nombre')->limit(10)->get();
            Cliente::cargarEmpresas($enOtras);
        }

        return view('clientes.index', [
            'clientes' => $clientes,
            'enOtras' => $enOtras,
            'search' => $search,
            'total' => Cliente::deEmpresa($empresa)->count(),
        ]);
    }

    public function create(): View
    {
        return view('clientes.form', [
            'cliente' => new Cliente,
            'empresasCliente' => [Empresa::actual()],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        // Si ya está cargado en otra empresa del grupo, se ofrece sumarlo en vez de duplicarlo.
        $documento = trim((string) $request->input('documento'));
        $existente = $documento === '' ? null : Cliente::where('grupo', Empresa::grupo())->where('documento', $documento)->first();
        if ($existente && ! $existente->perteneceA(Empresa::actual())) {
            return redirect()->route('clientes.index', ['q' => $documento])
                ->with('error', "{$existente->apellido}, {$existente->nombre} (documento {$documento}) ya está registrado en "
                    .$this->nombres($existente->empresas()).'. Usá «Agregar a '.Empresa::nombre().'» para no duplicarlo.');
        }

        [$data, $empresas] = $this->validated($request);
        $cliente = Cliente::create($data + ['grupo' => Empresa::grupo()]);
        $cliente->sincronizarEmpresas($empresas);

        return redirect()->route('clientes.index')->with('success', 'Cliente registrado correctamente'.$this->aviso($empresas).'.');
    }

    public function edit(Cliente $cliente): View
    {
        $this->autorizar($cliente);

        return view('clientes.form', [
            'cliente' => $cliente,
            'empresasCliente' => $cliente->empresas(),
        ]);
    }

    public function update(Request $request, Cliente $cliente): RedirectResponse
    {
        $this->autorizar($cliente);

        [$data, $empresas] = $this->validated($request, $cliente);
        if ($cliente->ventas()->exists() && ! in_array(Empresa::LA_RESERVA, $empresas, true)) {
            return back()->withInput()->with('error', 'El cliente tiene ventas de lotes en La Reserva: no se puede quitar de esa empresa.');
        }

        $cliente->update($data);
        $cliente->sincronizarEmpresas($empresas);

        return redirect()->route('clientes.index')->with('success', 'Cliente actualizado correctamente'.$this->aviso($empresas).'.');
    }

    /** Suma un cliente que ya existe en otra empresa del grupo a la empresa actual. */
    public function vincular(Cliente $cliente): RedirectResponse
    {
        abort_unless($cliente->grupo === Empresa::grupo(), 404);

        $cliente->agregarAEmpresa(Empresa::actual());

        return redirect()->route('clientes.index', ['q' => $cliente->documento])
            ->with('success', "{$cliente->apellido}, {$cliente->nombre} ahora también es cliente de ".Empresa::nombre().'.');
    }

    public function destroy(Cliente $cliente): RedirectResponse
    {
        $this->autorizar($cliente);
        $empresa = Empresa::actual();

        // Si también es cliente de otra empresa, solo se lo quita de esta.
        if (count($cliente->empresas()) > 1) {
            if ($empresa === Empresa::LA_RESERVA && $cliente->ventas()->exists()) {
                return back()->with('error', 'No se puede quitar de La Reserva un cliente que tiene ventas registradas.');
            }
            $cliente->sincronizarEmpresas(array_diff($cliente->empresas(), [$empresa]));

            return redirect()->route('clientes.index')->with('success', "Cliente quitado de {$this->nombres([$empresa])}; sigue registrado en "
                .$this->nombres($cliente->empresas()).'.');
        }

        if ($cliente->ventas()->exists()) {
            return back()->with('error', 'No se puede eliminar un cliente que tiene ventas registradas.');
        }

        $cliente->delete();

        return redirect()->route('clientes.index')->with('success', 'Cliente eliminado.');
    }

    // ------------------------------------------------------------------

    private function buscar($query, string $search)
    {
        return $query->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
            ->where('documento', 'like', "%{$search}%")
            ->orWhere('nombre', 'like', "%{$search}%")
            ->orWhere('apellido', 'like', "%{$search}%")
            ->orWhere('telefono', 'like', "%{$search}%")));
    }

    /** Solo se trabaja con clientes de la empresa seleccionada. */
    private function autorizar(Cliente $cliente): void
    {
        abort_unless($cliente->grupo === Empresa::grupo() && $cliente->perteneceA(Empresa::actual()), 404);
    }

    private function nombres(array $empresas): string
    {
        $n = array_map(fn ($e) => Empresa::nombre($e), array_values($empresas));

        return count($n) > 1 ? implode(', ', array_slice($n, 0, -1)).' y '.end($n) : ($n[0] ?? '—');
    }

    /** Aviso cuando el cliente no queda en la empresa en la que se está trabajando. */
    private function aviso(array $empresas): string
    {
        return in_array(Empresa::actual(), $empresas, true) ? '' : ' (no aparece en esta lista porque es de '.$this->nombres($empresas).')';
    }

    /** @return array{0: array, 1: string[]} */
    private function validated(Request $request, ?Cliente $cliente = null): array
    {
        $grupo = Empresa::grupo();
        $delGrupo = Empresa::delGrupo();
        // El usuario solo marca/desmarca las empresas a las que tiene acceso; las demás del cliente se conservan.
        $editables = array_values(array_intersect($delGrupo, Empresa::permitidas()));
        $fijas = $cliente ? array_values(array_diff($cliente->empresas(), $editables)) : [];

        $request->merge([
            'documento' => trim((string) $request->input('documento')),
            // Tembiu (o un grupo de una sola empresa) no elige: el cliente es de esa empresa.
            'empresas' => count($delGrupo) === 1 ? $delGrupo : ($request->has('_empresas') ? $request->input('empresas', []) : [Empresa::actual()]),
        ]);

        $data = $request->validate([
            'documento' => ['required', 'string', 'max:30', Rule::unique('clientes', 'documento')->where('grupo', $grupo)->ignore($cliente)],
            'nombre' => ['required', 'string', 'max:100'],
            'apellido' => ['required', 'string', 'max:100'],
            'telefono' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]+$/'],
            'direccion' => ['nullable', 'string', 'max:255'],
            // Puede quedar vacío si el cliente sigue en alguna empresa que este usuario no ve.
            'empresas' => [$fijas === [] ? 'required' : 'nullable', 'array', $fijas === [] ? 'min:1' : 'min:0'],
            'empresas.*' => [Rule::in($editables)],
        ], [
            'documento.unique' => 'Ya existe un cliente con ese documento.',
            'telefono.regex' => 'El teléfono solo puede contener números, espacios y los signos + - ( ).',
            'empresas.required' => 'Marcá al menos una empresa para el cliente.',
            'empresas.min' => 'Marcá al menos una empresa para el cliente.',
            'empresas.*.in' => 'Empresa no válida para este cliente.',
        ], [
            'documento' => 'documento',
            'nombre' => 'nombre',
            'apellido' => 'apellido',
            'telefono' => 'teléfono',
            'direccion' => 'dirección',
        ]);

        $empresas = array_merge($data['empresas'] ?? [], $fijas);
        unset($data['empresas']);

        return [$data, array_values(array_unique($empresas))];
    }
}
