<?php

use App\Livewire\Actions\VentaBoleto;
use App\Models\Boleto;
use App\Models\BoletoPaquete;
use App\Models\Corrida;
use App\Models\Turno;
use App\Models\User;
use App\Models\Venta;
use Database\Seeders\DemoSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->travelTo(now()->startOfDay()->addHours(7));
    $this->seed(DemoSeeder::class);
    $this->admin = User::where('email', 'admin@urbans.local')->firstOrFail();
    $this->cashier = User::factory()->create();
    $this->cashier->assignRole('cajero');
    $this->actingAs($this->cashier);
    Turno::create(['id_usuario' => $this->cashier->id_usuario, 'id_taquilla' => 1, 'monto_inicial' => 100, 'fecha' => today(), 'hora_inicio' => '07:00']);
    $this->run = Corrida::firstOrFail();
    $this->seat = $this->run->urban->asientos()->firstOrFail();
});

function seleccionarVenta($test)
{
    $id = $test->seat->id_asiento;

    return Livewire::test(VentaBoleto::class)
        ->call('seleccionarCorrida', $test->run->id_corrida)
        ->set('cantidadBoletos', 1)
        ->call('seleccionarAsiento', $id)
        ->set('nombreCompleto', 'Mariana López García')
        ->set('boletosSeleccionados.'.$id.'.nombreCompleto', 'Mariana López García');
}

test('venta confirma boleto y rechaza un segundo intento del mismo asiento', function () {
    seleccionarVenta($this)->call('confirmarVenta')->assertHasNoErrors()->assertSet('flashType', 'success');
    expect(Boleto::count())->toBe(1);
    expect(Venta::first()->total)->toBe(320);
    seleccionarVenta($this)->call('confirmarVenta');
    expect(Boleto::count())->toBe(1);
});

test('venta usa la tarifa de la base aunque se altere el estado del navegador', function () {
    seleccionarVenta($this)->set('corridaData.tarifa_raw', 1)->call('confirmarVenta')->assertSet('flashType', 'success');
    expect(Venta::first()->total)->toBe(320);
});

test('apartado registra boleto sin cobro', function () {
    seleccionarVenta($this)->call('apartar')->assertSet('flashType', 'success');
    expect(Boleto::first()->estado)->toBe('apartado');
    expect(Venta::first()->total)->toBe(0);
});

test('selector reconoce corridas Programada y comunica seleccion', function () {
    $this->run->update(['datetime_salida' => now()->addDay()]);
    Livewire::test('corrida.tabla-detalles-general', ['modo' => 'seleccion', 'filtroFecha' => now()->addDay()->format('Y-m-d')])
        ->call('seleccionar', $this->run->id_corrida)->assertSet('corridaSeleccionadaId', $this->run->id_corrida)->assertDispatched('corrida-seleccionada');
});

test('bitacora y boleto se emiten en PDF', function () {
    seleccionarVenta($this)->call('confirmarVenta')->assertSet('flashType', 'success');
    $this->get(route('servicios.bitacora.pdf', $this->run->id_corrida))->assertOk()->assertHeader('content-type', 'application/pdf');
    $this->get(route('servicios.boleto.cliente.pdf', Boleto::first()->id_boleto))->assertOk()->assertHeader('content-type', 'application/pdf');
});

test('venta no persiste si el cajero carece de turno abierto', function () {
    Turno::query()->update(['hora_fin' => '08:00']);
    seleccionarVenta($this)->call('confirmarVenta')->assertSet('flashType', 'error');
    expect(Boleto::count())->toBe(0);
});

test('paquete registra guia y calcula tarifa especifica de paqueteria', function () {
    Livewire::test('paqueteria.resumen-pago')->set('corridaId', $this->run->id_corrida)->set('nombre', 'Mariana')->set('apellidoPaterno', 'López')
        ->call('finalizarGuardado', 'PKG-TEST01', 'Elena Santos', 'Documentos', 2, 'sobre')->assertHasNoErrors();
    expect(BoletoPaquete::where('guia', 'PKG-TEST01')->exists())->toBeTrue();
    expect(Venta::first()->total)->toBe(100);
});

test('paquete rechaza peso negativo y destinatario vacio', function () {
    Livewire::test('paqueteria.resumen-pago')->set('corridaId', $this->run->id_corrida)->set('nombre', 'Mariana')->set('apellidoPaterno', 'López')
        ->call('finalizarGuardado', 'PKG-TEST02', '', 'Documentos', -1, 'sobre')->assertHasErrors(['peso', 'destinatario']);
    expect(BoletoPaquete::count())->toBe(0);
});
