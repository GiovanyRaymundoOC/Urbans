<?php

use App\Models\{Corrida, Ruta, Urban, User};
use App\Services\ProgramarCorrida;
use Carbon\Carbon;
use Illuminate\Support\Facades\{DB, Gate};
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component {
    public $id_ruta = '';
    public $fecha = '';
    public $datetime_salida = '';
    public $fecha_llegada = '';
    public $datetime_llegada = '';
    public $id_urban_actual = '';
    public $id_chofer_actual = '';
    public array $asignaciones = [];

    public function mount(): void
    {
        Gate::authorize('create', Corrida::class);
        $this->fecha = today()->format('Y-m-d');
    }

    #[Computed]
    public function rutas() { return Ruta::orderBy('nombre')->get(); }

    #[Computed]
    public function urbans() { return Urban::whereIn('estado', ['Activa', 'Libre'])->orderBy('codigo_urban')->get(); }

    #[Computed]
    public function conductores() { return User::role('chofer')->orderBy('name')->get(); }

    protected function intervalo(): ?array
    {
        if (! $this->fecha || ! $this->datetime_salida || ! $ruta = Ruta::find($this->id_ruta)) return null;
        try {
            $salida = Carbon::createFromFormat('!Y-m-d H:i', "$this->fecha $this->datetime_salida");
            return [$salida, app(ProgramarCorrida::class)->llegada($salida, $ruta)];
        } catch (\Exception) { return null; }
    }

    public function updated($property): void
    {
        if (in_array($property, ['id_ruta', 'fecha', 'datetime_salida'])) {
            $this->reset('id_urban_actual', 'id_chofer_actual', 'asignaciones');
            $this->generarLlegada();
        }
    }

    public function generarLlegada(): void
    {
        $intervalo = $this->intervalo();
        $this->fecha_llegada = $intervalo ? $intervalo[1]->format('Y-m-d') : '';
        $this->datetime_llegada = $intervalo ? $intervalo[1]->format('H:i') : '';
    }

    public function urbans_disponibles()
    {
        if (! $intervalo = $this->intervalo()) return collect();
        return Urban::whereIn('estado', ['Activa', 'Libre'])
            ->whereNotIn('id_urban', array_column($this->asignaciones, 'id_urban'))
            ->whereDoesntHave('corrida', fn ($q) => $q->cruzadas(...$intervalo))->orderBy('codigo_urban')->get();
    }

    #[Computed]
    public function conductoresDisponibles()
    {
        if (! $intervalo = $this->intervalo()) return collect();
        return User::role('chofer')->whereNotIn('id_usuario', array_column($this->asignaciones, 'id_usuario'))
            ->whereDoesntHave('corridas', fn ($q) => $q->cruzadas(...$intervalo))->orderBy('name')->get();
    }

    public function agregarAsignacion(): void
    {
        Gate::authorize('create', Corrida::class);
        $this->resetErrorBag();
        if (! $this->urbans_disponibles()->contains('id_urban', $this->id_urban_actual) || ! $this->conductoresDisponibles->contains('id_usuario', $this->id_chofer_actual)) {
            $this->addError('asignaciones', 'Selecciona una unidad y un chofer disponibles para este horario.');
            return;
        }
        $this->asignaciones[] = ['id_urban' => (int) $this->id_urban_actual, 'id_usuario' => (int) $this->id_chofer_actual];
        $this->reset('id_urban_actual', 'id_chofer_actual');
        unset($this->conductoresDisponibles);
    }

    public function quitarAsignacion(int $index): void
    {
        unset($this->asignaciones[$index]);
        $this->asignaciones = array_values($this->asignaciones);
    }

    public function save(): void
    {
        Gate::authorize('create', Corrida::class);
        $this->validate(['fecha' => 'required|date_format:Y-m-d', 'datetime_salida' => 'required|date_format:H:i', 'id_ruta' => 'required|exists:ruta,id_ruta', 'asignaciones' => 'required|array|min:1|max:50', 'asignaciones.*.id_urban' => 'required|integer|distinct', 'asignaciones.*.id_usuario' => 'required|integer|distinct']);
        DB::transaction(function () {
            foreach ($this->asignaciones as $asignacion) {
                app(ProgramarCorrida::class)->guardar($asignacion + ['id_ruta' => $this->id_ruta, 'datetime_salida' => "$this->fecha $this->datetime_salida"]);
            }
        });
        session()->flash('status', 'Corridas programadas correctamente.');
        $this->redirectRoute('corrida.index');
    }
};
