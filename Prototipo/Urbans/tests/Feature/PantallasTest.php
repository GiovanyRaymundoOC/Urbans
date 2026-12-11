<?php

use App\Models\User;
use Spatie\Permission\Models\Role;

test('pantallas principales responden sin errores', function ($name) {
    Role::findOrCreate('admin');
    Role::findOrCreate('chofer');
    $user = User::factory()->create();
    $user->assignRole('admin');
    $this->actingAs($user)->get(route($name))->assertOk();
})->with(['dashboard', 'venta.index', 'venta.paquetes', 'corrida.index', 'reportes.index']);
