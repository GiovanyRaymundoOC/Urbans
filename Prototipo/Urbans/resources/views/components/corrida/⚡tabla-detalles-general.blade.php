<?php

use App\Models\Corrida;
use Carbon\Carbon;
use Livewire\Component;
use Livewire\Attributes\Reactive;

new class extends Component {
    public string $modo = 'vista';
    #[Reactive] public string $filtroFecha = '';
    #[Reactive] public ?string $filtroRuta = '';
    public bool $permitirCambiarFecha = true;
    public bool $requiereAsientos = true;
    public ?int $corridaSeleccionadaId = null;

    public function mount(): void
    {
        if (!$this->filtroFecha) $this->filtroFecha = today()->format('Y-m-d');
    }

    public function seleccionar(int $id): void
    {
        abort_unless(auth()->user()?->hasAnyRole(['admin','gerente','cajero']), 403);
        if ($this->modo !== 'seleccion') return;
        $corrida = Corrida::find($id);
        if (!$corrida || !$corrida->disponibleParaRegistro() || $corrida->datetime_salida->format('Y-m-d') !== $this->filtroFecha || ($this->requiereAsientos && $corrida->asientosDisponibles() < 1)) return;
        if ($this->corridaSeleccionadaId === $id) {
            $this->corridaSeleccionadaId = null;
            $this->dispatch('corrida-deseleccionada');
            return;
        }
        $this->corridaSeleccionadaId = $id;
        $this->dispatch('corrida-seleccionada', id: $id);
    }

    public function with(): array
    {
        $fecha = \Illuminate\Support\Facades\Validator::make(['fecha' => $this->filtroFecha], ['fecha' => 'required|date_format:Y-m-d'])->validate()['fecha'];
        $corridas = Corrida::with(['ruta','urban','user'])->whereDate('datetime_salida', $fecha)
            ->when($this->filtroRuta, fn ($q) => $q->whereHas('ruta', fn ($r) => $r->where('nombre','like','%'.$this->filtroRuta.'%')))->orderBy('datetime_salida')->get();
        return ['corridas' => $corridas, 'fechaFormateada' => Carbon::parse($fecha)->locale('es')->isoFormat('dddd D [de] MMMM [de] YYYY')];
    }
}; ?>
<div class="ops-panel ops-run-table">
<div class="ops-panel-heading"><div><h2>Corridas del día</h2><p>{{ $fechaFormateada }}</p></div></div>
@if($corridas->isEmpty())<div class="ops-empty"><p>No hay corridas para esta fecha.</p><p>Selecciona otro día o programa una nueva salida en Corridas.</p>@can('create', App\Models\Corrida::class)<a href="{{ route('corrida.create') }}" class="ops-button" style="margin-top:16px">Programar corrida</a>@endcan</div>
@else<div class="ops-table-scroll"><table class="ops-table"><thead><tr><th>Salida / llegada</th><th>Ruta</th><th>Unidad / chofer</th>@if($requiereAsientos)<th>Asientos libres</th>@endif<th>{{ $requiereAsientos ? 'Tarifa pasajero' : 'Tarifa paquete' }}</th><th>Estado</th><th>Acciones</th></tr></thead><tbody>
@foreach($corridas as $corrida)
@php
$libres = $corrida->asientosDisponibles();
$seleccionable = $corrida->disponibleParaRegistro() && (!$requiereAsientos || $libres > 0);
$razon = !$corrida->disponibleParaRegistro() ? ($corrida->estado === 'Cancelada' ? 'Corrida cancelada' : 'Registro cerrado: la salida ya pasó o no está programada') : 'Sin asientos disponibles';
@endphp
<tr wire:key="corrida-{{ $corrida->getKey() }}"><td><strong>{{ $corrida->datetime_salida->format('H:i') }}</strong><small>{{ $corrida->datetime_llegada?->format('d/m H:i') ?? '—' }}</small></td><td>{{ $corrida->ruta?->nombre }}</td><td>{{ $corrida->urban?->codigo_urban ?? 'Unidad dada de baja' }}<small>{{ trim(($corrida->user?->name ?? '').' '.($corrida->user?->apellido_paterno ?? '')) }}</small></td>@if($requiereAsientos)<td>{{ $libres }}</td>@endif<td>${{ number_format($requiereAsientos ? $corrida->ruta?->tarifa_clientes : $corrida->ruta?->tarifa_paquete, 2) }}</td><td><span class="ops-pill">{{ $corrida->estadoVisible() }}</span></td><td>
@if($modo === 'seleccion' && $seleccionable)<button type="button" class="ops-button {{ $corridaSeleccionadaId === $corrida->getKey() ? '' : 'ops-button-secondary' }}" wire:click="seleccionar({{ $corrida->getKey() }})" wire:loading.attr="disabled">{{ $corridaSeleccionadaId === $corrida->getKey() ? 'Quitar selección' : 'Seleccionar' }}</button>
@elseif($modo === 'seleccion')<small>{{ $razon }}</small>@endif
<a class="ops-link ops-detail-link" href="{{ route('corrida.show', $corrida) }}">Ver detalles</a></td></tr>
@endforeach</tbody></table></div>@endif
</div>
