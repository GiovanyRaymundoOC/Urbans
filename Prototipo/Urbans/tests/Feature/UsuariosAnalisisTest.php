<?php

use App\Models\Boleto;
use App\Models\BoletoCliente;
use App\Models\Calle;
use App\Models\Cliente;
use App\Models\CodigoPostal;
use App\Models\Colonia;
use App\Models\Corrida;
use App\Models\DetalleVenta;
use App\Models\Direccion;
use App\Models\Estado;
use App\Models\Pais;
use App\Models\User;
use App\Models\Venta;
use Database\Seeders\DemoSeeder;
use Database\Seeders\UbicacionInicialSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;

beforeEach(function () {
    $this->travelTo(now()->startOfDay()->addHours(7));
    $this->seed(DemoSeeder::class);
    $this->admin = User::where('email', 'admin@urbans.local')->firstOrFail();
    $this->actingAs($this->admin);
    $this->colonia = Colonia::firstOrFail();
    $this->cp = $this->colonia->codigoPostal;
    $this->payload = ['name' => 'Daniel', 'apellido_paterno' => 'Santos', 'apellido_materno' => 'López', 'email' => 'daniel@example.test', 'id_sucursal' => $this->admin->id_sucursal, 'roles' => 'chofer', 'password' => 'AccesoPrueba2026!', 'password_confirmation' => 'AccesoPrueba2026!', 'usar_direccion' => true, 'pais' => $this->cp->estado->id_pais, 'estado' => $this->cp->id_estado, 'codigoPostal' => $this->cp->getKey(), 'colonia' => $this->colonia->getKey(), 'calle' => $this->colonia->calles()->first()->getKey(), 'numero_exterior' => '15A', 'numero_interior' => '2'];
});

test('ubicacion inicial es idempotente y muestra Mexico Oaxaca y colonias reales', function () {
    $counts = [Pais::count(), Estado::count(), CodigoPostal::count(), Colonia::count(), Calle::count()];
    $this->seed(UbicacionInicialSeeder::class);
    expect([Pais::count(), Estado::count(), CodigoPostal::count(), Colonia::count(), Calle::count()])->toBe($counts);
    Livewire::test('usuario.form')->assertSet('pais', $this->payload['pais'])->assertSet('estado', $this->payload['estado'])->assertSee('México')->assertSee('Oaxaca')->assertSee('68000')
        ->set('codigoPostal', $this->cp->getKey())->assertSee('Centro')->set('colonia', $this->colonia->getKey())->assertSee('Manuel García Vigil');
});

test('usuario completa alta consulta busqueda edicion rol y eliminacion', function () {
    $this->get(route('usuario.create'))->assertOk();
    $this->post(route('usuario.store'), $this->payload)->assertSessionHasNoErrors()->assertRedirect();
    $usuario = User::where('email', $this->payload['email'])->firstOrFail();
    expect($usuario->hasRole('chofer'))->toBeTrue();
    expect(Hash::check($this->payload['password'], $usuario->password))->toBeTrue();
    expect($usuario->direccion->numero_exterior)->toBe('15A');
    $this->get(route('usuario.index', ['q' => 'Daniel', 'rol' => 'chofer']))->assertOk()->assertSee('Daniel')->assertSee('Eliminar');
    $this->get(route('usuario.show', $usuario))->assertOk()->assertSee('México')->assertSee('Oaxaca')->assertSee('Centro');
    $this->get(route('usuario.edit', $usuario))->assertOk();
    Livewire::test('usuario.form', ['usuarioId' => $usuario->getKey()])->assertSet('roles', 'chofer')->assertSet('colonia', $this->colonia->getKey());
    $values = array_replace($this->payload, ['roles' => 'cajero', 'name' => 'Daniel actualizado', 'password' => '', 'password_confirmation' => '']);
    $hash = $usuario->password;
    $this->put(route('usuario.update', $usuario), $values)->assertSessionHasNoErrors();
    expect($usuario->fresh()->roles->pluck('name')->all())->toBe(['cajero']);
    expect($usuario->fresh()->password)->toBe($hash);
    $this->delete(route('usuario.destroy', $usuario))->assertSessionHasNoErrors()->assertRedirect();
    expect($usuario->fresh())->toBeNull();
});

test('formulario livewire persiste usuario y rol sin direccion', function () {
    Livewire::test('usuario.form')->set('name', 'Daniel')->set('apellido_paterno', 'Santos')->set('email', 'livewire@example.test')->set('id_sucursal', $this->admin->id_sucursal)->set('roles', 'chofer')->set('usar_direccion', false)->set('password', 'AccesoPrueba2026!')->set('password_confirmation', 'AccesoPrueba2026!')->call('save')->assertHasNoErrors()->assertRedirect();
    expect(User::where('email', 'livewire@example.test')->first()->hasRole('chofer'))->toBeTrue();
});

test('rol desconocido duplicado o falta de campos no crea usuario ni direccion', function () {
    $count = User::count();
    $addresses = Direccion::count();
    $this->post(route('usuario.store'), array_replace($this->payload, ['roles' => 'superadmin']))->assertSessionHasErrors('roles');
    $this->post(route('usuario.store'), array_replace($this->payload, ['email' => $this->admin->email]))->assertSessionHasErrors('email');
    $this->post(route('usuario.store'), [])->assertSessionHasErrors();
    expect(User::count())->toBe($count);
    expect(Direccion::count())->toBe($addresses);
});

test('jerarquia geografica manipulada se rechaza y los cambios limpian descendientes', function () {
    $otro = Pais::create(['nombre' => 'Otro país']);
    $this->post(route('usuario.store'), array_replace($this->payload, ['pais' => $otro->getKey()]))->assertSessionHasErrors('estado');
    Livewire::test('usuario.form')->set('codigoPostal', $this->cp->getKey())->set('colonia', $this->colonia->getKey())->set('calle', $this->payload['calle'])->set('pais', $otro->getKey())
        ->assertSet('estado', '')->assertSet('codigoPostal', '')->assertSet('colonia', '')->assertSet('calle', '');
});

test('usuario puede registrar colonia y calle nuevas bajo su codigo postal', function () {
    $this->post(route('usuario.store'), array_replace($this->payload, ['colonia' => 'nueva', 'colonia_nueva' => 'Colonia capturada', 'calle' => 'nueva', 'calle_nueva' => 'Calle capturada']))->assertSessionHasNoErrors();
    $usuario = User::where('email', $this->payload['email'])->firstOrFail();
    expect($usuario->direccion->calle->colonia->id_cp)->toBe($this->cp->getKey());
    expect($usuario->direccion->calle->nombre)->toBe('Calle capturada');
});

test('edicion de usuario sin domicilio no falla ni cambia su rol', function () {
    Livewire::test('usuario.form', ['usuarioId' => $this->admin->getKey()])->assertSet('usar_direccion', false)->assertSet('roles', 'admin')->set('name', 'Giovany actualizado')->call('save')->assertHasNoErrors();
    expect($this->admin->fresh()->hasRole('admin'))->toBeTrue();
});

test('administrador no puede eliminarse ni retirar su propio rol', function () {
    $this->delete(route('usuario.destroy', $this->admin))->assertSessionHasErrors('registro');
    $this->put(route('usuario.update', $this->admin), array_replace($this->payload, ['email' => $this->admin->email, 'roles' => 'cajero', 'usar_direccion' => false]))->assertSessionHasErrors('roles');
    expect($this->admin->fresh()->hasRole('admin'))->toBeTrue();
});

test('usuario con historial no se elimina y chofer con viajes no pierde rol', function () {
    $this->post(route('usuario.store'), $this->payload)->assertSessionHasNoErrors();
    $usuario = User::where('email', $this->payload['email'])->firstOrFail();
    Corrida::first()->update(['id_usuario' => $usuario->getKey()]);
    $this->delete(route('usuario.destroy', $usuario))->assertSessionHasErrors('registro');
    $this->put(route('usuario.update', $usuario), array_replace($this->payload, ['roles' => 'cajero']))->assertSessionHasErrors('roles');
    expect($usuario->fresh()->hasRole('chofer'))->toBeTrue();
});

test('roles no administrativos no pueden leer ni modificar usuarios aunque manipulen solicitudes', function ($rol) {
    $user = User::factory()->create();
    $user->assignRole($rol);
    $this->actingAs($user);
    $this->get(route('usuario.index'))->assertForbidden();
    $this->get(route('usuario.edit', $this->admin))->assertForbidden();
    $this->post(route('usuario.store'), array_replace($this->payload, ['roles' => 'admin']))->assertForbidden();
    $this->put(route('usuario.update', $this->admin), $this->payload)->assertForbidden();
    $this->delete(route('usuario.destroy', $this->admin))->assertForbidden();
    Livewire::test('usuario.form')->assertForbidden();
    Livewire::test('usuario.manager')->assertForbidden();
})->with(['gerente', 'cajero', 'chofer']);

test('reportes respetan matriz de roles', function ($rol, $permitido) {
    $user = User::factory()->create();
    $user->assignRole($rol);
    $this->actingAs($user);
    $this->get(route('reportes.index'))->assertStatus($permitido ? 200 : 403);
    $this->get(route('reportes.pdf'))->assertStatus($permitido ? 200 : 403);
})->with([['admin', true], ['gerente', true], ['cajero', false], ['chofer', false]]);

test('reportes calculan importes reales y excluyen cancelados de boletos vigentes', function () {
    $cliente = Cliente::first();
    $corrida = Corrida::first();
    foreach (['activo', 'cancelado', 'apartado'] as $estado) {
        $venta = Venta::create(['id_cliente' => $cliente->getKey(), 'total' => $estado === 'apartado' ? 0 : 320, 'subtotal' => 320, 'descuento' => 0, 'fecha' => today()]);
        $detalle = DetalleVenta::create(['id_venta' => $venta->getKey()]);
        $boleto = Boleto::create(['id_corrida' => $corrida->getKey(), 'id_cliente' => $cliente->getKey(), 'id_detalle_venta' => $detalle->getKey(), 'folio' => 'REPORT-'.$estado, 'estado' => $estado, 'tipo_de_pago' => 'Efectivo', 'descuento' => 0]);
        BoletoCliente::create(['id_boleto' => $boleto->getKey(), 'id_asiento' => $corrida->urban->asientos()->first()->getKey(), 'peso_equipaje' => 0]);
    }
    $this->get(route('reportes.index'))->assertOk()->assertViewHas('cobros', 640)->assertViewHas('pasajeros', 1)->assertViewHas('cancelados', 1)->assertViewHas('apartados', 1);
    $this->get(route('reportes.pdf'))->assertOk()->assertHeader('content-type', 'application/pdf');
    $this->get(route('reportes.index', ['desde' => today()->addDay()->format('Y-m-d'), 'hasta' => today()->format('Y-m-d')]))->assertSessionHasErrors('hasta');
});

test('captura manual de codigo postal conserva jerarquia y no inventa catalogo completo', function () {
    $values = array_replace($this->payload, ['codigoPostal' => 'nuevo', 'codigo_nuevo' => '68999', 'colonia' => 'nueva', 'colonia_nueva' => 'Colonia capturada por operador', 'calle' => 'nueva', 'calle_nueva' => 'Calle capturada por operador']);
    $this->post(route('usuario.store'), $values)->assertSessionHasNoErrors();
    $cp = User::where('email', $this->payload['email'])->first()->direccion->calle->colonia->codigoPostal;
    expect($cp->numero)->toBe('68999');
    expect($cp->id_estado)->toBe($this->payload['estado']);
});

test('componentes heredados de reportes no filtran datos a cajeros', function () {
    $cajero = User::where('email', 'cajero@urbans.local')->first();
    $this->actingAs($cajero);
    Livewire::test('reportes.resumen-hoy')->assertForbidden();
    Livewire::test('reportes.dashboard-reportes')->assertForbidden();
});

test('rol asignado da exactamente los accesos esperados al usuario nuevo', function ($rol) {
    $this->post(route('usuario.store'), array_replace($this->payload, ['roles' => $rol]))->assertSessionHasNoErrors();
    $usuario = User::where('email', $this->payload['email'])->firstOrFail();
    expect($usuario->roles->pluck('name')->all())->toBe([$rol]);
    $usuario->forceFill(['email_verified_at' => now()])->save();
    $this->actingAs($usuario->fresh());
    $this->get(route('usuario.index'))->assertStatus($rol === 'admin' ? 200 : 403);
    $this->get(route('reportes.index'))->assertStatus(in_array($rol, ['admin', 'gerente']) ? 200 : 403);
    $this->get(route('venta.index'))->assertStatus($rol === 'chofer' ? 403 : 200);
})->with(['admin', 'gerente', 'cajero', 'chofer']);

test('el alcance operativo no expone secciones retiradas', function () {
    $this->get(route('dashboard'))->assertOk()->assertDontSee('Predicción')->assertDontSee('/prediccion');
    $this->get('/prediccion')->assertNotFound();
    $this->get('/prediccion/estado')->assertNotFound();
    $this->post('/prediccion/predecir', [])->assertNotFound();
    expect(Schema::hasTable('predicciones'))->toBeFalse();
});
