<?php

use App\Models\Asiento;
use App\Models\Cliente;
use App\Models\Corrida;
use App\Models\Ruta;
use App\Models\Socio;
use App\Models\Sucursal;
use App\Models\Urban;
use App\Models\User;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::findOrCreate('admin');
    Role::findOrCreate('chofer');
    $this->admin = User::factory()->create();
    $this->admin->assignRole('admin');
    $this->actingAs($this->admin);
    $this->from = Sucursal::create(['nombre' => 'Oaxaca']);
    $this->to = Sucursal::create(['nombre' => 'Juquila']);
    $this->socio = Socio::factory()->create();
    $this->payloads = [
        'socio' => ['nombre' => 'Roberto', 'apellido_paterno' => 'Santos', 'apellido_materno' => 'Cruz', 'estado' => 'Activo', 'fecha_de_incorporacion' => '2026-01-01', 'numero_telefonico' => '9511234567', 'correo' => 'socio@example.test'],
        'sucursal' => ['nombre' => 'Sucursal centro'],
        'cliente' => ['nombre' => 'Mariana', 'apellido_paterno' => 'López', 'apellido_materno' => 'García'],
        'ruta' => ['nombre' => 'Oaxaca Juquila', 'distancia' => 200, 'tiempo_estimado' => '04:30', 'tarifa_clientes' => 320, 'tarifa_paquete' => 100, 'id_sucursal_salida' => $this->from->id_sucursal, 'id_sucursal_llegada' => $this->to->id_sucursal],
        'urban' => ['codigo_urban' => 'URB-900', 'placa' => 'OAX-12-34', 'numero_asientos' => 15, 'estado' => 'Activa', 'id_socio' => $this->socio->id_socio],
    ];
    $this->models = ['ruta' => Ruta::class, 'cliente' => Cliente::class, 'urban' => Urban::class, 'socio' => Socio::class, 'sucursal' => Sucursal::class];
});

test('catalogo completa alta listado consulta edicion y eliminacion', function ($catalogo) {
    $payload = $this->payloads[$catalogo];
    $class = $this->models[$catalogo];
    $trace = ['catalogo' => $catalogo, 'fecha_utc' => gmdate(DATE_ATOM), 'entorno' => app()->environment(), 'conexion' => config('database.default'), 'base' => config('database.connections.sqlite.database'), 'registros_iniciales' => $class::count(), 'operaciones' => []];
    $response = $this->get(route($catalogo.'.create'))->assertOk();
    $trace['operaciones'][] = ['operacion' => 'Formulario de alta', 'metodo' => 'GET', 'ruta' => route($catalogo.'.create', [], false), 'http' => $response->status()];
    $response = $this->post(route($catalogo.'.store'), $payload)->assertSessionHasNoErrors()->assertRedirect(route($catalogo.'.index'));
    $record = $class::orderByDesc((new $class)->getKeyName())->firstOrFail();
    $trace['operaciones'][] = ['operacion' => 'Alta', 'metodo' => 'POST', 'ruta' => route($catalogo.'.store', [], false), 'http' => $response->status(), 'registros' => $class::count(), 'datos_persistidos' => $record->getAttributes()];
    $response = $this->get(route($catalogo.'.index'))->assertOk()->assertSee($payload[array_key_first($payload)])->assertSee('data-delete-action', false)->assertSee('name="_method" value="DELETE"', false)->assertSee('Conservar registro');
    $trace['operaciones'][] = ['operacion' => 'Listado', 'metodo' => 'GET', 'ruta' => route($catalogo.'.index', [], false), 'http' => $response->status()];
    $response = $this->get(route($catalogo.'.show', $record->getKey()))->assertOk();
    $trace['operaciones'][] = ['operacion' => 'Consulta', 'metodo' => 'GET', 'ruta' => route($catalogo.'.show', $record->getKey(), false), 'http' => $response->status()];
    $response = $this->get(route($catalogo.'.edit', $record->getKey()))->assertOk();
    $trace['operaciones'][] = ['operacion' => 'Formulario de edición', 'metodo' => 'GET', 'ruta' => route($catalogo.'.edit', $record->getKey(), false), 'http' => $response->status()];
    $field = $catalogo === 'urban' ? 'codigo_urban' : 'nombre';
    $payload[$field] = $catalogo === 'urban' ? 'URB-901' : 'Registro actualizado';
    $response = $this->put(route($catalogo.'.update', $record->getKey()), $payload)->assertSessionHasNoErrors()->assertRedirect();
    expect($record->fresh()->$field)->toBe($payload[$field]);
    $trace['operaciones'][] = ['operacion' => 'Actualización', 'metodo' => 'PUT', 'ruta' => route($catalogo.'.update', $record->getKey(), false), 'http' => $response->status(), 'campo' => $field, 'valor_persistido' => $record->fresh()->$field];
    if ($catalogo === 'urban') {
        expect(Asiento::where('id_urban', $record->getKey())->count())->toBe(15);
    }
    $response = $this->delete(route($catalogo.'.destroy', $record->getKey()))->assertSessionHasNoErrors()->assertRedirect();
    expect($class::find($record->getKey()))->toBeNull();
    if ($catalogo === 'urban') {
        expect(Asiento::where('id_urban', $record->getKey())->count())->toBe(15);
    }
    $trace['operaciones'][] = ['operacion' => 'Eliminación', 'metodo' => 'DELETE', 'ruta' => route($catalogo.'.destroy', $record->getKey(), false), 'http' => $response->status(), 'registro_visible' => $class::find($record->getKey()) !== null, 'registros_visibles' => $class::count(), 'asientos_conservados' => $catalogo === 'urban' ? Asiento::where('id_urban', $record->getKey())->count() : null];
    if ($directory = getenv('EVIDENCIA_ENTREGA_DIR')) {
        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }
        file_put_contents($directory.'/'.$catalogo.'.json', json_encode($trace, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }
})->with(['ruta', 'cliente', 'urban', 'socio', 'sucursal']);

test('catalogo rechaza campos requeridos y no persiste', function ($catalogo) {
    $count = $this->models[$catalogo]::count();
    $this->post(route($catalogo.'.store'), [])->assertSessionHasErrors();
    expect($this->models[$catalogo]::count())->toBe($count);
})->with(['ruta', 'cliente', 'urban', 'socio', 'sucursal']);

test('catalogo impide modificaciones de un rol no autorizado', function ($catalogo) {
    $driver = User::factory()->create();
    $driver->assignRole('chofer');
    $this->actingAs($driver)->post(route($catalogo.'.store'), $this->payloads[$catalogo])->assertForbidden();
})->with(['ruta', 'cliente', 'urban', 'socio', 'sucursal']);

test('catalogo protege alta cuando no hay sesion', function ($catalogo) {
    auth()->logout();
    $this->post(route($catalogo.'.store'), $this->payloads[$catalogo])->assertRedirect(route('login'));
})->with(['ruta', 'cliente', 'urban', 'socio', 'sucursal']);

test('ruta rechaza origen igual a destino y tarifas negativas', function () {
    $this->post(route('ruta.store'), array_replace($this->payloads['ruta'], ['id_sucursal_llegada' => $this->from->id_sucursal, 'tarifa_clientes' => -1]))->assertSessionHasErrors(['id_sucursal_llegada', 'tarifa_clientes']);
});

test('unidad rechaza codigos y placas duplicados', function () {
    $this->post(route('urban.store'), $this->payloads['urban'])->assertSessionHasNoErrors();
    $this->post(route('urban.store'), $this->payloads['urban'])->assertSessionHasErrors(['codigo_urban', 'placa']);
});

test('unidad conserva capacidad e historial cuando hay una corrida pendiente', function () {
    $ruta = Ruta::create($this->payloads['ruta']);
    $urban = Urban::create($this->payloads['urban']);
    Corrida::create(['id_ruta' => $ruta->id_ruta, 'id_urban' => $urban->id_urban, 'id_usuario' => $this->admin->id_usuario, 'datetime_salida' => now()->addDay(), 'datetime_llegada' => now()->addDays(2), 'estado' => 'Programada']);
    $this->delete(route('urban.destroy', $urban->id_urban))->assertSessionHasErrors('registro');
    expect($urban->fresh())->not->toBeNull();
    $this->delete(route('ruta.destroy', $ruta->id_ruta))->assertSessionHasErrors('registro');
    expect($ruta->fresh())->not->toBeNull();
});

test('busqueda y paginacion preservan consulta', function () {
    Cliente::factory()->count(12)->create();
    Cliente::create($this->payloads['cliente']);
    $this->get(route('cliente.index', ['q' => 'Mariana']))->assertOk()->assertSee('Mariana');
    $this->get(route('cliente.index', ['page' => 2]))->assertOk();
});
