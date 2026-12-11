<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\GuardarUsuario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('viewAny', User::class);
        $filters = $request->validate(['q' => 'nullable|string|max:125', 'rol' => ['nullable', Rule::in(array_keys(GuardarUsuario::ROLES))]]);
        $usuarios = User::with(['roles', 'sucursal'])->when($filters['rol'] ?? null, fn ($q, $rol) => $q->role($rol))
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->where(fn ($q) => $q->where('name', 'like', "%$term%")->orWhere('apellido_paterno', 'like', "%$term%")->orWhere('apellido_materno', 'like', "%$term%")->orWhere('email', 'like', "%$term%")))
            ->orderBy('name')->paginate(10)->withQueryString();

        return view('usuario.index', ['usuarios' => $usuarios, 'roles' => GuardarUsuario::ROLES]);
    }

    public function create()
    {
        Gate::authorize('create', User::class);

        return view('usuario.form', ['usuarioId' => null]);
    }

    public function store(Request $request, GuardarUsuario $service)
    {
        $usuario = $service->guardar($request->all());

        return redirect()->route('usuario.show', $usuario)->with('status', 'Usuario registrado correctamente.');
    }

    public function show(string $id)
    {
        $usuario = User::with(['roles', 'sucursal', 'direccion.calle.colonia.codigoPostal.estado.pais'])->findOrFail($id);
        Gate::authorize('view', $usuario);

        return view('usuario.show', ['usuario' => $usuario, 'roles' => GuardarUsuario::ROLES]);
    }

    public function edit(string $id)
    {
        $usuario = User::findOrFail($id);
        Gate::authorize('update', $usuario);

        return view('usuario.form', ['usuarioId' => $usuario->getKey()]);
    }

    public function update(Request $request, string $id, GuardarUsuario $service)
    {
        $usuario = $service->guardar($request->all(), User::findOrFail($id));

        return redirect()->route('usuario.show', $usuario)->with('status', 'Usuario actualizado correctamente.');
    }

    public function destroy(string $id, GuardarUsuario $service)
    {
        $service->eliminar(User::findOrFail($id));

        return redirect()->route('usuario.index')->with('status', 'Usuario eliminado correctamente.');
    }
}
