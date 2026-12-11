<?php

use App\Models\Boleto;
use App\Models\BoletoCliente;
use App\Models\BoletoPaquete;
use App\Models\Calle;
use App\Models\Cliente;
use App\Models\CodigoPostal;
use App\Models\Colonia;
use App\Models\Corrida;
use App\Models\DetalleVenta;
use App\Models\Direccion;
use App\Models\Estado;
use App\Models\Pais;
use App\Models\Socio;
use App\Models\Sucursal;
use App\Models\Turno;
use App\Models\Urban;
use App\Models\User;
use App\Models\Venta;
use Database\Seeders\DemoSeeder;
use Illuminate\Support\Str;
use Livewire\Livewire;

beforeEach(function () {
    $this->travelTo(now()->startOfDay()->addHours(7));
    $this->seed(DemoSeeder::class);
    $this->admin = User::where('email', 'admin@urbans.local')->firstOrFail();
    $this->actingAs($this->admin);
    $this->driver = User::factory()->create();
    $this->driver->assignRole('chofer');
    $this->base = Corrida::firstOrFail();
    $this->payload = ['id_ruta' => $this->base->id_ruta, 'id_urban' => $this->base->id_urban, 'id_usuario' => $this->driver->getKey(), 'datetime_salida' => today()->addDay()->setTime(9, 0)->format('Y-m-d H:i')];
});

function comprobantePrueba($test, bool $paquete = false, string $estado = 'activo'): Boleto
{
    $cliente = Cliente::first();
    $venta = Venta::create(['id_cliente' => $cliente->getKey(), 'total' => $estado === 'apartado' ? 0 : 320, 'subtotal' => 320, 'descuento' => 0, 'fecha' => today()]);
    $detalle = DetalleVenta::create(['id_venta' => $venta->getKey()]);
    $boleto = Boleto::create(['id_corrida' => $test->base->getKey(), 'id_cliente' => $cliente->getKey(), 'id_detalle_venta' => $detalle->getKey(), 'folio' => 'TEST-'.Str::random(12), 'estado' => $estado, 'tipo_de_pago' => 'Efectivo', 'descuento' => 0]);
    if ($paquete) {
        BoletoPaquete::create(['id_boleto' => $boleto->getKey(), 'guia' => $boleto->folio, 'descripcion' => 'Documentos', 'peso' => 2, 'destinatario' => 'Elena Santos']);
    } else {
        BoletoCliente::create(['id_boleto' => $boleto->getKey(), 'id_asiento' => $test->base->urban->asientos()->first()->getKey(), 'peso_equipaje' => 0]);
    }

    return $boleto;
}

test('corrida completa alta consulta edicion y eliminacion', function () {
    $this->get(route('corrida.create'))->assertOk()->assertSee('Unidad disponible');
    $this->post(route('corrida.store'), $this->payload)->assertSessionHasNoErrors()->assertRedirect();
    $corrida = Corrida::latest('id_corrida')->first();
    expect($corrida->datetime_llegada->format('H:i'))->toBe('13:30');
    $this->get(route('corrida.index', ['q' => $this->driver->name]))->assertOk()->assertSee($this->driver->name)->assertSee('data-delete-action', false)->assertSee('name="_method" value="DELETE"', false);
    $this->get(route('corrida.show', $corrida))->assertOk()->assertSee('URB-101');
    $this->get(route('corrida.edit', $corrida))->assertOk();
    $this->put(route('corrida.update', $corrida), array_replace($this->payload, ['datetime_salida' => today()->addDay()->setTime(15, 0)->format('Y-m-d H:i')]))->assertSessionHasNoErrors();
    expect($corrida->fresh()->datetime_salida->format('H:i'))->toBe('15:00');
    $this->delete(route('corrida.destroy', $corrida))->assertSessionHasNoErrors()->assertRedirect();
    expect($corrida->fresh())->toBeNull();
});

test('corrida rechaza solapamiento de unidad y chofer pero permite horarios contiguos', function () {
    $this->post(route('corrida.store'), $this->payload)->assertSessionHasNoErrors();
    $this->post(route('corrida.store'), $this->payload)->assertSessionHasErrors('id_urban');
    $otra = Urban::where('id_urban', '!=', $this->base->id_urban)->first();
    $this->post(route('corrida.store'), array_replace($this->payload, ['id_urban' => $otra->getKey()]))->assertSessionHasErrors('id_usuario');
    $this->post(route('corrida.store'), array_replace($this->payload, ['datetime_salida' => today()->addDay()->setTime(13, 30)->format('Y-m-d H:i')]))->assertSessionHasNoErrors();
});

test('corrida cancelada no bloquea recursos y unidad inactiva o usuario sin rol no se aceptan', function () {
    $this->post(route('corrida.store'), $this->payload)->assertSessionHasNoErrors();
    Corrida::latest('id_corrida')->first()->update(['estado' => 'Cancelada']);
    $this->post(route('corrida.store'), $this->payload)->assertSessionHasNoErrors();
    $this->base->urban->update(['estado' => 'Mantenimiento']);
    $this->post(route('corrida.store'), $this->payload)->assertSessionHasErrors('id_urban');
    $this->base->urban->update(['estado' => 'Activa']);
    $this->post(route('corrida.store'), array_replace($this->payload, ['id_usuario' => $this->admin->getKey()]))->assertSessionHasErrors('id_usuario');
});

test('formulario ofrece unidades activas calcula llegada y guarda asignaciones', function () {
    Livewire::test('corrida.form')->set('id_ruta', $this->base->id_ruta)->set('fecha', today()->addDay()->format('Y-m-d'))->set('datetime_salida', '23:00')
        ->assertSet('fecha_llegada', today()->addDays(2)->format('Y-m-d'))->assertSet('datetime_llegada', '03:30')->assertSee('URB-101')->assertSee($this->driver->name)
        ->set('id_urban_actual', $this->base->id_urban)->set('id_chofer_actual', $this->driver->getKey())->call('agregarAsignacion')->assertCount('asignaciones', 1)
        ->call('save')->assertHasNoErrors()->assertRedirect(route('corrida.index'));
    expect(Corrida::where('id_usuario', $this->driver->getKey())->count())->toBe(1);
});

test('alta explicita de chofer no cambia rol de administrador', function () {
    $this->get(route('conductor.create'))->assertOk();
    $this->post(route('conductor.store'), ['name' => 'Daniel', 'apellido_paterno' => 'López', 'email' => 'daniel@example.test'])->assertSessionHasNoErrors()->assertRedirect(route('corrida.create'));
    expect(User::where('email', 'daniel@example.test')->first()->hasRole('chofer'))->toBeTrue();
    expect($this->admin->hasRole('chofer'))->toBeFalse();
});

test('socios y sucursales relacionados no se eliminan en cascada', function () {
    $this->delete(route('socio.destroy', Socio::first()))->assertSessionHasErrors('registro');
    $this->delete(route('sucursal.destroy', Sucursal::first()))->assertSessionHasErrors('registro');
    expect(Urban::count())->toBe(3);
    expect(Corrida::count())->toBe(3);
});

test('boletos y paquetes completan historial consulta edicion cancelacion y pdf', function ($paquete) {
    $boleto = comprobantePrueba($this, $paquete);
    $tipo = $paquete ? 'paquetes' : 'pasajeros';
    $this->get(route('comprobantes.index', ['tipo' => $tipo, 'q' => $boleto->folio]))->assertOk()->assertSee($boleto->folio)->assertSee('data-delete-action', false)->assertSee('name="_method" value="DELETE"', false)->assertSee('Esta acción no procesa un reembolso.');
    $this->get(route('comprobantes.show', $boleto))->assertOk();
    $this->get(route('comprobantes.edit', $boleto))->assertOk();
    $values = ['nombre' => 'Mariana', 'apellido_paterno' => 'López', 'apellido_materno' => 'Santos'] + ($paquete ? ['destinatario' => 'Daniel Santos', 'descripcion' => 'Sobre sellado'] : ['id_asiento' => $this->base->urban->asientos()->skip(1)->first()->getKey(), 'peso_equipaje' => 3]);
    $this->put(route('comprobantes.update', $boleto), $values)->assertSessionHasNoErrors()->assertRedirect();
    expect($boleto->fresh()->cliente->apellido_materno)->toBe('Santos');
    if ($paquete) {
        expect($boleto->fresh()->boletoPaquete->destinatario)->toBe('Daniel Santos');
    } else {
        expect((float) $boleto->fresh()->boletoCliente->peso_equipaje)->toBe(3.0);
    }
    $this->get(route($paquete ? 'servicios.boleto.paquete.pdf' : 'servicios.boleto.cliente.pdf', $boleto))->assertOk()->assertHeader('content-type', 'application/pdf');
    $this->delete(route('comprobantes.destroy', $boleto))->assertSessionHasNoErrors();
    expect($boleto->fresh()->estado)->toBe('cancelado');
    expect((int) $boleto->detalleVenta->venta->total)->toBe(320);
    $this->delete(route('comprobantes.destroy', $boleto))->assertSessionHasNoErrors();
    $this->put(route('comprobantes.update', $boleto), $values)->assertSessionHasErrors('registro');
})->with([false, true]);

test('cancelacion libera asiento y paquetes no consumen capacidad', function () {
    $boleto = comprobantePrueba($this);
    comprobantePrueba($this, true);
    expect($this->base->asientosDisponibles())->toBe(14);
    $this->delete(route('comprobantes.destroy', $boleto))->assertSessionHasNoErrors();
    expect($this->base->asientosDisponibles())->toBe(15);
});

test('corrida con comprobantes activos no se reprograma ni elimina', function () {
    comprobantePrueba($this);
    $this->put(route('corrida.update', $this->base), $this->payload)->assertSessionHasErrors('registro');
    $this->delete(route('corrida.destroy', $this->base))->assertSessionHasErrors('registro');
    expect($this->base->fresh())->not->toBeNull();
});

test('selector rechaza corrida pasada y muestra detalles en lugar de accion inerte', function () {
    $this->base->update(['datetime_salida' => now()->subHour(), 'datetime_llegada' => now()->subMinute()]);
    Livewire::test('corrida.tabla-detalles-general', ['modo' => 'seleccion', 'filtroFecha' => today()->format('Y-m-d')])->call('seleccionar', $this->base->getKey())
        ->assertSet('corridaSeleccionadaId', null)->assertSee('Registro cerrado')->assertSee('Ver detalles')->assertSee('Finalizada');
});

test('cambio de fecha en paqueteria limpia seleccion anterior', function () {
    Livewire::test('paqueteria.registro-paquete')->call('actualizarCorrida', $this->base->getKey())->assertSet('corridaId', $this->base->getKey())
        ->set('fechaEnvio', today()->addDay()->format('Y-m-d'))->assertSet('corridaId', null)->assertSet('corridaInfo', null);
});

test('apartado se cobra una sola vez con turno abierto', function () {
    $boleto = comprobantePrueba($this, false, 'apartado');
    Turno::create(['id_usuario' => $this->admin->getKey(), 'id_taquilla' => 1, 'monto_inicial' => 0, 'fecha' => today(), 'hora_inicio' => '07:00']);
    $this->post(route('comprobantes.cobrar', $boleto), ['tipo_de_pago' => 'Tarjeta'])->assertSessionHasNoErrors();
    expect($boleto->fresh()->estado)->toBe('activo');
    expect((int) $boleto->detalleVenta->venta->fresh()->total)->toBe(320);
    $this->post(route('comprobantes.cobrar', $boleto), ['tipo_de_pago' => 'Tarjeta'])->assertSessionHasErrors('registro');
    expect((int) $boleto->detalleVenta->venta->fresh()->total)->toBe(320);
});

test('chofer no puede alterar catalogos corridas ni comprobantes', function () {
    $boleto = comprobantePrueba($this);
    $this->actingAs($this->driver);
    $this->post(route('corrida.store'), $this->payload)->assertForbidden();
    $this->post(route('conductor.store'), [])->assertForbidden();
    $this->get(route('comprobantes.index'))->assertForbidden();
    $this->delete(route('comprobantes.destroy', $boleto))->assertForbidden();
    $this->get(route('venta.paquetes'))->assertForbidden();
    $this->postJson(route('servicios.boleto.cliente'), [])->assertForbidden();
});

test('sucursal guarda edita y elimina domicilio sin afectar domicilios compartidos', function () {
    $pais = Pais::create(['nombre' => 'México']);
    $estado = Estado::create(['nombre' => 'Oaxaca', 'id_pais' => $pais->getKey()]);
    $cp = CodigoPostal::create(['numero' => '68000', 'id_estado' => $estado->getKey()]);
    $colonia = Colonia::create(['nombre' => 'Centro', 'id_cp' => $cp->getKey()]);
    $calle = Calle::create(['nombre' => 'Reforma', 'id_colonia' => $colonia->getKey()]);
    $values = ['nombre' => 'Sucursal norte', 'id_calle' => $calle->getKey(), 'numero_exterior' => '15A', 'numero_interior' => '2'];
    $this->post(route('sucursal.store'), $values)->assertSessionHasNoErrors();
    $sucursal = Sucursal::where('nombre', 'Sucursal norte')->firstOrFail();
    $direccion = $sucursal->direccion;
    $this->get(route('sucursal.index', ['q' => 'norte']))->assertOk()->assertSee('15A');
    $this->get(route('sucursal.edit', $sucursal))->assertOk()->assertSee('15A');
    $this->admin->update(['id_direccion' => $direccion->getKey()]);
    $this->put(route('sucursal.update', $sucursal), array_replace($values, ['numero_exterior' => '18']))->assertSessionHasNoErrors();
    expect($sucursal->fresh()->direccion->numero_exterior)->toBe('18');
    expect($direccion->fresh())->not->toBeNull();
    $nuevoId = $sucursal->fresh()->id_direccion;
    $this->delete(route('sucursal.destroy', $sucursal))->assertSessionHasNoErrors();
    expect(Direccion::find($nuevoId))->toBeNull();
    expect($direccion->fresh())->not->toBeNull();
});

test('sucursal rechaza domicilio incompleto sin escrituras parciales', function () {
    $count = Sucursal::count();
    $this->post(route('sucursal.store'), ['nombre' => 'Sucursal inválida', 'numero_exterior' => '12'])->assertSessionHasErrors('id_calle');
    expect(Sucursal::count())->toBe($count);
});

test('comprobante rechaza asiento ajeno y conserva todos los datos al fallar', function () {
    $boleto = comprobantePrueba($this);
    $asiento = Urban::whereKeyNot($this->base->id_urban)->first()->asientos()->first();
    $this->put(route('comprobantes.update', $boleto), ['nombre' => 'Nombre nuevo', 'apellido_paterno' => 'Santos', 'id_asiento' => $asiento->getKey(), 'peso_equipaje' => 0])->assertSessionHasErrors('id_asiento');
    expect($boleto->fresh()->cliente->nombre)->not->toBe('Nombre nuevo');
    expect($boleto->fresh()->boletoCliente->id_asiento)->not->toBe($asiento->getKey());
});

test('formulario evita asignaciones manipuladas y revierte lote completo', function () {
    $count = Corrida::count();
    Livewire::test('corrida.form')->set('id_ruta', $this->base->id_ruta)->set('fecha', today()->addDay()->format('Y-m-d'))->set('datetime_salida', '09:00')
        ->set('asignaciones', [['id_urban' => $this->base->id_urban, 'id_usuario' => $this->driver->getKey()], ['id_urban' => Urban::whereKeyNot($this->base->id_urban)->first()->getKey(), 'id_usuario' => $this->admin->getKey()]])
        ->call('save')->assertHasErrors('id_usuario');
    expect(Corrida::count())->toBe($count);
});

test('api rechaza ventas y paquetes de corridas pasadas sin generar registros', function () {
    $this->base->update(['datetime_salida' => now()->subDay()]);
    $this->postJson(route('servicios.boleto.cliente'), ['id_corrida' => $this->base->getKey(), 'id_asiento' => $this->base->urban->asientos()->first()->getKey(), 'nombre_completo' => 'Mariana López'])->assertStatus(422);
    $this->postJson(route('servicios.boleto.paquete'), ['id_corrida' => $this->base->getKey(), 'nombre_remitente' => 'Mariana López', 'destinatario' => 'Daniel', 'descripcion' => 'Documentos', 'peso' => 1])->assertStatus(422);
    expect(Boleto::count())->toBe(0);
    expect(Venta::count())->toBe(0);
});

test('paquete exige salida vigente aunque se falsifique la seleccion', function () {
    $this->base->update(['estado' => 'Cancelada']);
    Livewire::test('paqueteria.resumen-pago')->set('corridaId', $this->base->getKey())->set('nombre', 'Mariana')->set('apellidoPaterno', 'López')
        ->call('finalizarGuardado', 'PKG-NOVIGENTE', 'Elena Santos', 'Documentos', 2, 'sobre')->assertSet('flashType', 'error');
    expect(Boleto::count())->toBe(0);
});

test('filtro de estado concuerda con estado visible de corridas historicas', function () {
    $this->base->update(['datetime_salida' => now()->subHours(6), 'datetime_llegada' => now()->subHour()]);
    $this->get(route('corrida.index', ['estado' => 'Finalizada']))->assertOk()->assertSee($this->base->ruta->nombre);
    $this->get(route('corrida.index', ['estado' => 'Programada']))->assertOk()->assertDontSee($this->base->ruta->nombre);
});

test('selector admite filtro reactivo opcional nulo al actualizar el padre', function () {
    Livewire::test('corrida.tabla-detalles-general', ['modo' => 'seleccion', 'filtroFecha' => today()->format('Y-m-d'), 'filtroRuta' => null])
        ->call('$refresh')->assertHasNoErrors()->assertSee('Corridas del día');
});

test('acciones eliminar de corridas historicas explican el bloqueo', function () {
    $this->base->update(['datetime_salida' => now()->subDay(), 'datetime_llegada' => now()->subHours(20)]);
    $this->get(route('corrida.index'))->assertOk()->assertSee('Eliminar corrida #'.$this->base->getKey())->assertSee('Viaje iniciado: se conserva el historial.');
});

test('eliminar de comprobantes cancelados informa su estado y no lo reactiva', function () {
    $boleto = comprobantePrueba($this, false, 'cancelado');
    $this->get(route('comprobantes.index'))->assertOk()->assertSee('data-delete-action', false)->assertSee('Ya cancelado.');
    expect($boleto->fresh()->estado)->toBe('cancelado');
});

test('cajero ve socios sin opcion de eliminar ni formulario DELETE', function () {
    $cajero = User::where('email', 'cajero@urbans.local')->firstOrFail();
    $this->actingAs($cajero)->get(route('socio.index'))->assertOk()->assertDontSee('data-delete-action', false)->assertDontSee('name="_method" value="DELETE"', false);
    $this->delete(route('socio.destroy', Socio::first()))->assertForbidden();
});
