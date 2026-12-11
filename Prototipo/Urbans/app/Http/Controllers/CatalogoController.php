<?php

namespace App\Http\Controllers;

use App\Models\Asiento;
use App\Models\Calle;
use App\Models\Cliente;
use App\Models\Direccion;
use App\Models\Ruta;
use App\Models\Socio;
use App\Models\Sucursal;
use App\Models\Urban;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

abstract class CatalogoController extends Controller
{
    protected string $catalogo;

    protected function definition(): array
    {
        return match ($this->catalogo) {
            'socio' => ['model' => Socio::class, 'title' => 'Socios', 'singular' => 'socio', 'subtitle' => 'Administra los responsables de tu flota.', 'fields' => ['nombre' => ['Nombre(s)', 'text'], 'apellido_paterno' => ['Apellido paterno', 'text'], 'apellido_materno' => ['Apellido materno', 'text'], 'estado' => ['Estado', 'select'], 'fecha_de_incorporacion' => ['Fecha de incorporación', 'date'], 'numero_telefonico' => ['Teléfono (10 dígitos)', 'tel'], 'correo' => ['Correo electrónico', 'email']], 'optional' => ['apellido_materno', 'correo']],
            'sucursal' => ['model' => Sucursal::class, 'title' => 'Sucursales', 'singular' => 'sucursal', 'subtitle' => 'Organiza los puntos de salida y llegada.', 'fields' => ['nombre' => ['Nombre de la sucursal', 'text'], 'id_calle' => ['Calle y colonia', 'select'], 'numero_exterior' => ['Número exterior', 'text'], 'numero_interior' => ['Número interior', 'text']], 'optional' => ['id_calle', 'numero_exterior', 'numero_interior']],
            'ruta' => ['model' => Ruta::class, 'title' => 'Rutas', 'singular' => 'ruta', 'subtitle' => 'Conecta destinos. Organiza cada trayecto.', 'fields' => ['nombre' => ['Nombre de la ruta', 'text'], 'id_sucursal_salida' => ['Origen', 'select'], 'id_sucursal_llegada' => ['Destino', 'select'], 'distancia' => ['Distancia (km)', 'number'], 'tiempo_estimado' => ['Tiempo estimado', 'time'], 'tarifa_clientes' => ['Pasajero (MXN)', 'number'], 'tarifa_paquete' => ['Paquete (MXN)', 'number']]],
            'cliente' => ['model' => Cliente::class, 'title' => 'Clientes', 'singular' => 'cliente', 'subtitle' => 'La información de tus pasajeros, en un solo lugar.', 'fields' => ['nombre' => ['Nombre(s)', 'text'], 'apellido_paterno' => ['Apellido paterno', 'text'], 'apellido_materno' => ['Apellido materno', 'text']]],
            'urban' => ['model' => Urban::class, 'title' => 'Unidades', 'singular' => 'unidad', 'subtitle' => 'Una flota organizada para cada salida.', 'fields' => ['codigo_urban' => ['Código de unidad', 'text'], 'placa' => ['Placa', 'text'], 'id_socio' => ['Socio responsable', 'select'], 'numero_asientos' => ['Asientos', 'number'], 'estado' => ['Estado operativo', 'select']]],
        };
    }

    protected function data(): array
    {
        $data = $this->definition();
        $data['catalogo'] = $this->catalogo;
        $data['options'] = match ($this->catalogo) {
            'socio' => ['estado' => collect(['Activo' => 'Activo', 'Inactivo' => 'Inactivo'])],
            'sucursal' => ['id_calle' => Calle::with('colonia')->orderBy('nombre')->get()->mapWithKeys(fn ($c) => [$c->getKey() => $c->nombre.' · '.($c->colonia?->nombre ?? '')])],
            'ruta' => ['id_sucursal_salida' => Sucursal::orderBy('nombre')->pluck('nombre', 'id_sucursal'), 'id_sucursal_llegada' => Sucursal::orderBy('nombre')->pluck('nombre', 'id_sucursal')],
            'urban' => ['id_socio' => Socio::orderBy('nombre')->get()->mapWithKeys(fn ($s) => [$s->id_socio => trim("$s->nombre $s->apellido_paterno $s->apellido_materno")]), 'estado' => collect(['Activa', 'Inactiva', 'Fuera de servicio', 'Mantenimiento'])->mapWithKeys(fn ($s) => [$s => $s])],
            default => [],
        };

        return $data;
    }

    protected function rules(?Model $record = null): array
    {
        return match ($this->catalogo) {
            'socio' => ['nombre' => ['required', 'string', 'min:2', 'max:125'], 'apellido_paterno' => ['required', 'string', 'max:125'], 'apellido_materno' => ['nullable', 'string', 'max:125'], 'estado' => ['required', Rule::in(['Activo', 'Inactivo'])], 'fecha_de_incorporacion' => ['required', 'date', 'before_or_equal:today'], 'numero_telefonico' => ['required', 'regex:/^[0-9]{10}$/'], 'correo' => ['nullable', 'email', 'max:125', Rule::unique('socio', 'correo')->ignore($record?->getKey(), 'id_socio')]],
            'sucursal' => ['nombre' => ['required', 'string', 'min:3', 'max:125', Rule::unique('sucursal', 'nombre')->ignore($record?->getKey(), 'id_sucursal')], 'id_calle' => ['nullable', 'required_with:numero_exterior,numero_interior', 'exists:calle,id_calle'], 'numero_exterior' => ['nullable', 'required_with:id_calle', 'string', 'max:30'], 'numero_interior' => ['nullable', 'string', 'max:30']],
            'ruta' => ['nombre' => ['required', 'string', 'min:3', 'max:125'], 'distancia' => ['required', 'numeric', 'gt:0', 'max:99999999.99'], 'tiempo_estimado' => ['required', 'date_format:H:i'], 'tarifa_clientes' => ['required', 'numeric', 'min:0', 'max:99999999.99'], 'tarifa_paquete' => ['required', 'numeric', 'min:0', 'max:99999999.99'], 'id_sucursal_salida' => ['required', 'exists:sucursal,id_sucursal'], 'id_sucursal_llegada' => ['required', 'exists:sucursal,id_sucursal', 'different:id_sucursal_salida']],
            'cliente' => ['nombre' => ['required', 'string', 'min:2', 'max:125'], 'apellido_paterno' => ['required', 'string', 'min:2', 'max:125'], 'apellido_materno' => ['nullable', 'string', 'max:125']],
            'urban' => ['codigo_urban' => ['required', 'regex:/^[A-Za-z0-9-]{3,10}$/', Rule::unique('urban')->ignore($record?->getKey(), 'id_urban')], 'placa' => ['required', 'regex:/^[A-Z0-9-]{6,10}$/', Rule::unique('urban')->ignore($record?->getKey(), 'id_urban')], 'id_socio' => ['required', Rule::exists('socio', 'id_socio')->whereNull('deleted_at')], 'numero_asientos' => ['required', 'integer', 'min:5', 'max:60'], 'estado' => ['required', Rule::in(['Activa', 'Inactiva', 'Fuera de servicio', 'Mantenimiento'])]],
        };
    }

    public function index(Request $request)
    {
        $data = $this->data();
        Gate::authorize('viewAny', $data['model']);
        $q = trim((string) $request->query('q', ''));
        $query = $data['model']::query();
        if ($q !== '') {
            $query->where(function ($query) use ($data, $q) {
                foreach ($data['fields'] as $field => [, $type]) {
                    if ($type === 'text' && ($this->catalogo !== 'sucursal' || $field === 'nombre')) {
                        $query->orWhere($field, 'like', '%'.$q.'%');
                    }
                }
            });
        }
        $class = $data['model'];

        $records = $query->orderByDesc((new $class)->getKeyName())->paginate(10)->withQueryString();
        $records->through(fn ($record) => $this->displayRecord($record));

        return view('catalogos.index', $data + compact('records', 'q'));
    }

    public function create()
    {
        $data = $this->data();
        Gate::authorize('create', $data['model']);
        $class = $data['model'];

        return view('catalogos.form', $data + ['record' => new $class, 'editing' => false]);
    }

    public function store(Request $request)
    {
        $data = $this->definition();
        Gate::authorize('create', $data['model']);
        $values = $request->validate($this->rules());
        DB::transaction(function () use ($data, $values) {
            $record = $data['model']::create($this->persistAddress($values));
            if ($record instanceof Urban) {
                $this->createSeats($record, $record->numero_asientos);
            }
        });

        return redirect()->route($this->catalogo.'.index')->with('status', 'Registro creado correctamente.');
    }

    protected function createSeats(Urban $urban, int $count): void
    {
        for ($i = 1; $i <= $count; $i++) {
            Asiento::create(['id_urban' => $urban->id_urban, 'nombre' => 'A'.str_pad($i, 2, '0', STR_PAD_LEFT), 'estado' => 'Libre']);
        }
    }

    protected function persistAddress(array $values): array
    {
        if ($this->catalogo !== 'sucursal') {
            return $values;
        }
        $address = ! empty($values['id_calle']) ? Direccion::create(collect($values)->only(['id_calle', 'numero_exterior', 'numero_interior'])->all()) : null;

        return ['nombre' => $values['nombre'], 'id_direccion' => $address?->getKey()];
    }

    protected function displayRecord(Model $record): Model
    {
        if ($record instanceof Sucursal) {
            foreach (['id_calle', 'numero_exterior', 'numero_interior'] as $field) {
                $record->setAttribute($field, $record->direccion?->$field);
            }
        }

        return $record;
    }

    public function show(string $id)
    {
        $data = $this->data();
        $record = $data['model']::findOrFail($id);
        Gate::authorize('view', $record);

        return view('catalogos.show', $data + ['record' => $this->displayRecord($record)]);
    }

    public function edit(string $id)
    {
        $data = $this->data();
        $record = $data['model']::findOrFail($id);
        Gate::authorize('update', $record);

        return view('catalogos.form', $data + ['record' => $this->displayRecord($record), 'editing' => true]);
    }

    public function update(Request $request, string $id)
    {
        $class = $this->definition()['model'];
        $record = $class::findOrFail($id);
        Gate::authorize('update', $record);
        $values = $request->validate($this->rules($record));
        DB::transaction(function () use ($record, $values) {
            if ($record instanceof Urban) {
                $record = Urban::whereKey($record->id_urban)->lockForUpdate()->firstOrFail();
                if ($record->corrida()->where('estado', '!=', 'Cancelada')->where('datetime_llegada', '>=', now())->exists()) {
                    throw ValidationException::withMessages(['estado' => 'La unidad tiene corridas pendientes o en curso.']);
                }
                if ((int) $values['numero_asientos'] !== (int) $record->numero_asientos) {
                    if ($record->corrida()->exists()) {
                        throw ValidationException::withMessages(['numero_asientos' => 'No se puede cambiar la capacidad de una unidad con historial de corridas.']);
                    }
                    $record->asientos()->delete();
                    $this->createSeats($record, (int) $values['numero_asientos']);
                }
            }
            $oldAddress = $record instanceof Sucursal ? $record->id_direccion : null;
            $record->update($this->persistAddress($values));
            if ($oldAddress && ! Sucursal::where('id_direccion', $oldAddress)->exists() && ! DB::table('users')->where('id_direccion', $oldAddress)->exists()) {
                Direccion::whereKey($oldAddress)->delete();
            }
        });

        return redirect()->route($this->catalogo.'.show', $id)->with('status', 'Cambios guardados correctamente.');
    }

    public function destroy(string $id)
    {
        $class = $this->definition()['model'];
        $record = $class::findOrFail($id);
        Gate::authorize('delete', $record);
        DB::transaction(function () use ($record) {
            if ($record instanceof Urban) {
                $record = Urban::whereKey($record->id_urban)->lockForUpdate()->firstOrFail();
                if ($record->corrida()->where('estado', '!=', 'Cancelada')->where('datetime_llegada', '>=', now())->exists()) {
                    throw ValidationException::withMessages(['registro' => 'La unidad tiene corridas pendientes o en curso.']);
                }
                $record->update(['estado' => 'Inactiva']);
                $record->delete();
            } else {
                $linked = match (true) {
                    $record instanceof Ruta => $record->corridas()->exists(),
                    $record instanceof Socio => Urban::withTrashed()->where('id_socio', $record->getKey())->exists(),
                    $record instanceof Sucursal => Ruta::where(fn ($q) => $q->where('id_sucursal_salida', $record->getKey())->orWhere('id_sucursal_llegada', $record->getKey()))->exists() || $record->users()->exists(),
                    default => $record->boletos()->exists() || $record->ventas()->exists(),
                };
                if ($linked) {
                    throw ValidationException::withMessages(['registro' => 'No se puede eliminar un registro con operaciones relacionadas.']);
                }
                $record->delete();
            }
        });

        return redirect()->route($this->catalogo.'.index')->with('status', 'Registro eliminado correctamente.');
    }
}
