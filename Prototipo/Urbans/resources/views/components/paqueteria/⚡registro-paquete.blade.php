<?php

use Livewire\Component;
use Livewire\Attributes\On;
use App\Models\Corrida;

new class extends Component
{
    public $fechaEnvio;
    public $corridaId   = null;
    public $corridaInfo = null; // ✅ Guarda info para pasarla al hijo

    public function mount()
    {
        $this->fechaEnvio = today()->format('Y-m-d');
    }

    #[On('corrida-seleccionada')]
    public function actualizarCorrida($id)
    {
        $corrida = Corrida::with('ruta')->find($id);
        if (!$corrida || !$corrida->disponibleParaRegistro() || $corrida->datetime_salida->format('Y-m-d') !== $this->fechaEnvio) return;
        $this->corridaId = $id;

        // ✅ Obtiene la info de la corrida para el subheading
        $corrida = Corrida::with('ruta')->find($id);
        $this->corridaInfo = $corrida ? [
            'ruta'    => $corrida->ruta?->nombre ?? 'Sin ruta',
            'salida'  => $corrida->datetime_salida->format('H:i'),
        ] : null;
    }

    #[On('corrida-deseleccionada')]
    public function quitarCorrida()
    {
        $this->corridaId   = null;
        $this->corridaInfo = null;
    }

    public function updatedFechaEnvio(): void
    {
        $this->validate(['fechaEnvio' => 'required|date_format:Y-m-d']);
        $this->quitarCorrida();
        $this->dispatch('corrida-deseleccionada');
    }

    public function with(): array
    {
        return [];
    }
};
?>

<div class="p-6 space-y-6">

    <flux:card class="ops-package-header flex items-center justify-between">
        <div>
            <flux:heading size="lg">Registro de Paquetería</flux:heading>
            <flux:subheading>Seleccione fecha y corrida</flux:subheading>
        </div>
        <div class="ops-package-date w-64">
            <flux:input type="date" label="Fecha de Envío" wire:model.live="fechaEnvio" />
        </div>
    </flux:card>

    @livewire('corrida.tabla-detalles-general', [
    'modo' => 'seleccion',
    'filtroFecha' => $fechaEnvio,
    'filtroRuta' => '',
    'requiereAsientos' => false
    ], key($fechaEnvio))


    @if($corridaId)
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2">
            @livewire('paqueteria.form-paquete', [
            'corridaInfo' => $corridaInfo
            ], key('form-' . $corridaId))
        </div>
        <div class="lg:col-span-1">
            {{-- PASAMOS EL ID AQUÍ --}}
            @livewire('paqueteria.resumen-pago', [
            'corridaId' => $corridaId
            ], key('resumen-' . $corridaId))
        </div>
    </div>
    @endif

</div>
