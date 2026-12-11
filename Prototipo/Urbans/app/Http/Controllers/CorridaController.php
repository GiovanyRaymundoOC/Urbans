<?php

namespace App\Http\Controllers;

use App\Models\Corrida;
use App\Models\Ruta;
use App\Models\Urban;
use App\Models\User;
use App\Services\ProgramarCorrida;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class CorridaController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('viewAny', Corrida::class);
        $filters = $request->validate(['q' => 'nullable|string|max:125', 'fecha' => 'nullable|date_format:Y-m-d', 'estado' => 'nullable|in:Programada,En Camino,Cancelada,Finalizada']);
        $corridas = Corrida::with(['ruta', 'urban', 'user'])
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->where(fn ($q) => $q->whereHas('ruta', fn ($r) => $r->where('nombre', 'like', "%$term%"))->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%$term%"))->orWhereHas('urban', fn ($u) => $u->where('codigo_urban', 'like', "%$term%"))))
            ->when($filters['fecha'] ?? null, fn ($q, $fecha) => $q->whereDate('datetime_salida', $fecha))
            ->when($filters['estado'] ?? null, fn ($q, $estado) => $q->estadoOperativo($estado))
            ->orderByDesc('datetime_salida')->paginate(10)->withQueryString();

        return view('corrida.index', compact('corridas'));
    }

    public function create()
    {
        Gate::authorize('create', Corrida::class);

        return view('corrida.create');
    }

    public function store(Request $request, ProgramarCorrida $service)
    {
        $corrida = $service->guardar($request->all());

        return redirect()->route('corrida.show', $corrida)->with('status', 'Corrida programada correctamente.');
    }

    public function show(string $id)
    {
        $corrida = Corrida::with(['ruta', 'urban', 'user'])->findOrFail($id);
        Gate::authorize('view', $corrida);

        return view('corrida.show', compact('corrida'));
    }

    public function edit(string $id)
    {
        $corrida = Corrida::findOrFail($id);
        Gate::authorize('update', $corrida);

        return view('corrida.edit', ['corrida' => $corrida, 'rutas' => Ruta::orderBy('nombre')->get(), 'unidades' => Urban::whereIn('estado', ['Activa', 'Libre'])->get(), 'choferes' => User::role('chofer')->get()]);
    }

    public function update(Request $request, string $id, ProgramarCorrida $service)
    {
        $corrida = $service->guardar($request->all(), Corrida::findOrFail($id));

        return redirect()->route('corrida.show', $corrida)->with('status', 'Corrida actualizada correctamente.');
    }

    public function destroy(string $id)
    {
        $corrida = Corrida::findOrFail($id);
        Gate::authorize('delete', $corrida);
        DB::transaction(function () use ($corrida) {
            $corrida = Corrida::whereKey($corrida->getKey())->lockForUpdate()->firstOrFail();
            if ($corrida->boletos()->whereRaw('LOWER(estado) != ?', ['cancelado'])->exists()) {
                throw ValidationException::withMessages(['registro' => 'Cancela primero los boletos y paquetes activos de esta corrida.']);
            }
            if ($corrida->datetime_salida->isPast()) {
                throw ValidationException::withMessages(['registro' => 'No se puede eliminar ni cancelar una corrida que ya salió.']);
            }
            if ($corrida->boletos()->exists()) {
                $corrida->update(['estado' => 'Cancelada']);
            } else {
                $corrida->delete();
            }
        });

        return redirect()->route('corrida.index')->with('status', 'Corrida retirada de la programación.');
    }
}
