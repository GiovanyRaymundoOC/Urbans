<?php

namespace Database\Seeders;

use App\Models\Cliente;
use App\Models\Corrida;
use App\Models\Ruta;
use App\Models\Socio;
use App\Models\Sucursal;
use App\Models\Taquilla;
use App\Models\Turno;
use App\Models\Urban;
use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(UbicacionInicialSeeder::class);
        abort_unless(app()->environment('local', 'testing'), 403);
        foreach (['admin', 'gerente', 'cajero', 'chofer'] as $role) {
            Role::findOrCreate($role, 'web');
        }
        $oaxaca = Sucursal::firstOrCreate(['nombre' => 'Oaxaca Centro']);
        $juquila = Sucursal::firstOrCreate(['nombre' => 'Santa Catarina Juquila']);
        $puerto = Sucursal::firstOrCreate(['nombre' => 'Puerto Escondido']);
        Taquilla::firstOrCreate(['id_taquilla' => 1], ['monto_actual' => 0]);
        $user = User::firstOrCreate(['email' => 'admin@urbans.local'], ['name' => 'Giovany', 'apellido_paterno' => 'Olmedo', 'apellido_materno' => 'Carbajal', 'password' => 'UrbansLocal2026!', 'id_sucursal' => $oaxaca->id_sucursal]);
        $user->forceFill(['email_verified_at' => now()])->save();
        $user->assignRole('admin');
        $cashier = User::firstOrCreate(['email' => 'cajero@urbans.local'], ['name' => 'Ángel', 'apellido_paterno' => 'Pérez', 'apellido_materno' => 'Aguilar', 'password' => 'UrbansLocal2026!', 'id_sucursal' => $oaxaca->id_sucursal]);
        $cashier->assignRole('cajero');
        $cashier->forceFill(['email_verified_at' => now()])->save();
        Turno::firstOrCreate(['id_usuario' => $cashier->id_usuario, 'fecha' => today()->toDateString(), 'hora_fin' => null], ['id_taquilla' => 1, 'monto_inicial' => 100, 'hora_inicio' => '07:00']);
        $socio = Socio::firstOrCreate(['correo' => 'operacion@urbans.local'], ['nombre' => 'Roberto', 'apellido_paterno' => 'Santos', 'apellido_materno' => 'Cruz', 'estado' => 'Activo', 'fecha_de_incorporacion' => '2026-01-01', 'numero_telefonico' => '9510000000']);
        foreach ([['Mariana', 'López', 'García'], ['Carlos', 'Méndez', 'Ruiz'], ['Elena', 'Santos', 'Cruz']] as [$name,$p,$m]) {
            Cliente::firstOrCreate(['nombre' => $name, 'apellido_paterno' => $p, 'apellido_materno' => $m]);
        }
        $routes = [[$oaxaca, $juquila, 200, 320], [$juquila, $oaxaca, 200, 320], [$oaxaca, $puerto, 260, 380]];
        foreach ($routes as $index => [$from,$to,$distance,$price]) {
            $route = Ruta::firstOrCreate(['nombre' => $from->nombre.' – '.$to->nombre], ['id_sucursal_salida' => $from->id_sucursal, 'id_sucursal_llegada' => $to->id_sucursal, 'distancia' => $distance, 'tiempo_estimado' => '04:30', 'tarifa_clientes' => $price, 'tarifa_paquete' => 100]);
            $urban = Urban::firstOrCreate(['codigo_urban' => 'URB-'.(101 + $index)], ['placa' => 'OAX-'.(12 + $index).'-34', 'id_socio' => $socio->id_socio, 'numero_asientos' => 15, 'estado' => 'Activa']);
            for ($i = 1; $i <= 15; $i++) {
                $urban->asientos()->firstOrCreate(['nombre' => 'A'.str_pad($i, 2, '0', STR_PAD_LEFT)], ['estado' => 'Libre']);
            }
            Corrida::firstOrCreate(['id_ruta' => $route->id_ruta, 'datetime_salida' => today()->addHours(8 + $index * 2)->addMinutes(30)], ['id_urban' => $urban->id_urban, 'id_usuario' => $user->id_usuario, 'datetime_llegada' => today()->addHours(13 + $index * 2), 'estado' => 'Programada']);
        }
    }
}
