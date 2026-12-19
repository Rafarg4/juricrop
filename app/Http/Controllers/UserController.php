<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use App\Support\Empresa;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));

        $users = User::with('role')
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")))
            ->when($request->filled('role'), fn ($q) => $q->where('role_id', $request->integer('role')))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('users.index', [
            'users' => $users,
            'roles' => Role::orderBy('name')->get(),
            'search' => $search,
            'sinDesarrollador' => ! $this->existeDesarrollador(),
        ]);
    }

    /**
     * El administrador se nombra desarrollador a sí mismo, solo si todavía no hay ninguno.
     * Después, únicamente un desarrollador puede asignar ese rol.
     */
    public function hacermeDesarrollador(Request $request): RedirectResponse
    {
        if ($this->existeDesarrollador()) {
            return back()->with('error', 'Ya hay un desarrollador en el sistema: pedile a él que te asigne el rol.');
        }

        $request->user()->update(['role_id' => Role::where('slug', Role::DEVELOPER)->value('id')]);
        $request->user()->unsetRelation('role');
        Log::info('Primer desarrollador del sistema', ['usuario' => $request->user()->email]);

        return redirect()->route('sistema.migraciones')
            ->with('success', 'Ahora sos desarrollador: tenés acceso a Configuraciones → Migraciones.');
    }

    private function existeDesarrollador(): bool
    {
        return User::whereHas('role', fn ($q) => $q->where('slug', Role::DEVELOPER))->exists();
    }

    public function create(): View
    {
        return view('users.form', [
            'user' => new User(['active' => true]),
            'roles' => $this->rolesAsignables(),
            'empresasUsuario' => [],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        [$data, $empresas] = $this->validated($request);
        User::create($data)->sincronizarEmpresas($empresas);

        return redirect()->route('users.index')->with('success', 'Usuario creado correctamente.');
    }

    public function edit(User $user): View
    {
        $this->protegerDesarrollador($user);

        return view('users.form', [
            'user' => $user,
            'roles' => $this->rolesAsignables(),
            'empresasUsuario' => $user->empresas(),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->protegerDesarrollador($user);
        [$data, $empresas] = $this->validated($request, $user);

        if (empty($data['password'])) {
            unset($data['password']);
        }

        // Evita que el administrador se quite su propio acceso.
        if ($user->is($request->user())) {
            $data['active'] = true;
            $data['role_id'] = $user->role_id;
        }

        $user->update($data);
        $user->sincronizarEmpresas($empresas);

        return redirect()->route('users.index')->with('success', 'Usuario actualizado correctamente.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'No puedes eliminar tu propio usuario.');
        }
        $this->protegerDesarrollador($user);

        $user->delete();

        return redirect()->route('users.index')->with('success', 'Usuario eliminado.');
    }

    /** Solo un desarrollador puede ver, asignar o tocar el rol Desarrollador (el administrador no puede ascender a nadie). */
    private function rolesAsignables()
    {
        return Role::orderBy('name')
            ->when(! auth()->user()->isDeveloper(), fn ($q) => $q->where('slug', '!=', Role::DEVELOPER))
            ->get();
    }

    private function protegerDesarrollador(User $user): void
    {
        abort_if($user->isDeveloper() && ! auth()->user()->isDeveloper(), 403, 'Solo un desarrollador puede modificar a otro desarrollador.');
    }

    /** @return array{0: array, 1: string[]} datos del usuario y empresas asignadas */
    private function validated(Request $request, ?User $user = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user)],
            'password' => [$user ? 'nullable' : 'required', 'confirmed', Password::min(8)],
            'role_id' => ['required', 'exists:roles,id'],
            'empresas' => ['nullable', 'array'],
            'empresas.*' => [Rule::in(array_keys(Empresa::LISTA))],
        ], [], [
            'name' => 'nombre',
            'email' => 'correo',
            'password' => 'contraseña',
            'role_id' => 'rol',
        ]);

        $data['active'] = $request->boolean('active');

        // El propio usuario no puede cambiarse el rol (ver update).
        $roleId = $user && $user->is($request->user()) ? $user->role_id : $data['role_id'];
        $rol = Role::find($roleId);

        if ($rol?->slug === Role::DEVELOPER && ! $request->user()->isDeveloper()) {
            throw ValidationException::withMessages(['role_id' => 'Solo un desarrollador puede asignar el rol Desarrollador.']);
        }
        $empresas = array_values(array_unique($data['empresas'] ?? []));
        unset($data['empresas']);

        // El administrador ve todas las empresas; el resto necesita al menos una.
        if ($empresas === [] && ! $rol?->veTodasLasEmpresas()) {
            throw ValidationException::withMessages(['empresas' => 'Asigná al menos una empresa a este usuario.']);
        }

        return [$data, $empresas];
    }
}
