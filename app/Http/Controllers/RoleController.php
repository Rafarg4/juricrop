<?php

namespace App\Http\Controllers;

use App\Models\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RoleController extends Controller
{
    public function index(): View
    {
        return view('roles.index', [
            'roles' => Role::withCount('users')->with(['users' => fn ($q) => $q->orderBy('name')])->orderBy('id')->get(),
        ]);
    }

    public function create(): View
    {
        return view('roles.form', ['role' => new Role]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['slug'] = Str::slug($data['name']);

        if (Role::where('slug', $data['slug'])->exists()) {
            return back()->withInput()->withErrors(['name' => 'Ya existe un rol con ese nombre.']);
        }

        Role::create($data);

        return redirect()->route('roles.index')->with('success', 'Rol creado correctamente.');
    }

    public function edit(Role $role): View
    {
        return view('roles.form', ['role' => $role]);
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        // El slug no cambia: los permisos del sistema dependen de él.
        $role->update($this->validated($request, $role));

        return redirect()->route('roles.index')->with('success', 'Rol actualizado correctamente.');
    }

    public function destroy(Role $role): RedirectResponse
    {
        if ($role->isSystem()) {
            return back()->with('error', 'Los roles Administrador y Desarrollador no se pueden eliminar.');
        }

        if ($role->users()->exists()) {
            return back()->with('error', 'No se puede eliminar un rol que tiene usuarios asignados.');
        }

        $role->delete();

        return redirect()->route('roles.index')->with('success', 'Rol eliminado.');
    }

    private function validated(Request $request, ?Role $role = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('roles', 'name')->ignore($role)],
            'description' => ['nullable', 'string', 'max:255'],
        ], [], [
            'name' => 'nombre',
            'description' => 'descripción',
        ]);
    }
}
