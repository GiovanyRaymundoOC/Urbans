<x-layouts::app title="Venta de boletos">
<section class="ops-page"><div class="ops-heading"><div><p class="ops-eyebrow">OPERACIÓN / BOLETOS</p><h1>Un nuevo viaje<br>comienza aquí.</h1><p>Selecciona una salida, registra al pasajero y confirma la venta.</p></div><span class="ops-tag">Venta en taquilla</span></div>
<div class="ops-form-footer" style="margin:0 0 24px;padding:0;border:0"><a class="ops-button ops-button-secondary" href="{{ route('comprobantes.index', ['tipo' => 'pasajeros']) }}">Consultar y administrar boletos →</a></div>
@livewire(\App\Livewire\Actions\VentaBoleto::class)
</section></x-layouts::app>
