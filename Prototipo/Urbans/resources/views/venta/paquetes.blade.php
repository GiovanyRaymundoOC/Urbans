<x-layouts::app :title="__('Encargo de Paquetes')">
    <section class="ops-page"><div class="ops-heading"><div><p class="ops-eyebrow">OPERACIÓN / ENVÍOS</p><h1>Paquetería</h1><p>Elige una salida futura y registra el envío.</p></div><a class="ops-button ops-button-secondary" href="{{ route('comprobantes.index', ['tipo' => 'paquetes']) }}">Consultar y administrar envíos →</a></div>@livewire('paqueteria.registro-paquete')</section>
</x-layouts::app>
