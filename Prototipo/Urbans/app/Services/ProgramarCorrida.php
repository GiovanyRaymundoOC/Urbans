<?php

namespace App\Services;

use App\Models\Corrida;
use App\Models\Ruta;
use App\Models\Urban;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ProgramarCorrida
{
    public function llegada(Carbon $salida, Ruta $ruta): Carbon
    {
        $tiempo = $ruta->tiempo_estimado;
        if (is_numeric($tiempo)) {
            return $salida->copy()->addMinutes((int) $tiempo);
        }
        $partes = explode(':', $tiempo);

        return $salida->copy()->addHours((int) ($partes[0] ?? 0))->addMinutes((int) ($partes[1] ?? 0))->addSeconds((int) ($partes[2] ?? 0));
    }

    public function guardar(array $datos, ?Corrida $corrida = null): Corrida
    {
        Gate::authorize($corrida ? 'update' : 'create', $corrida ?? Corrida::class);
        $datos = Validator::make($datos, [
            'id_ruta' => 'required|integer|exists:ruta,id_ruta',
            'id_urban' => 'required|integer|exists:urban,id_urban',
            'id_usuario' => 'required|integer|exists:users,id_usuario',
            'datetime_salida' => 'required|date|after:now',
        ])->validate();

        return DB::transaction(function () use ($datos, $corrida) {
            $urban = Urban::whereKey($datos['id_urban'])->lockForUpdate()->first();
            $chofer = User::whereKey($datos['id_usuario'])->lockForUpdate()->firstOrFail();
            if (! $urban || ! in_array($urban->estado, ['Activa', 'Libre'])) {
                throw ValidationException::withMessages(['id_urban' => 'Selecciona una unidad activa.']);
            }
            if (! $chofer->hasRole('chofer')) {
                throw ValidationException::withMessages(['id_usuario' => 'Selecciona un usuario con el rol de chofer.']);
            }
            if ($corrida) {
                $corrida = Corrida::whereKey($corrida->getKey())->lockForUpdate()->firstOrFail();
                if (! $corrida->disponibleParaRegistro() || $corrida->boletos()->exists()) {
                    throw ValidationException::withMessages(['registro' => 'Solo se reprograman corridas futuras, programadas y sin boletos ni paquetes.']);
                }
            }
            $salida = Carbon::parse($datos['datetime_salida']);
            $llegada = $this->llegada($salida, Ruta::findOrFail($datos['id_ruta']));
            if ($llegada->lte($salida)) {
                throw ValidationException::withMessages(['id_ruta' => 'La ruta debe tener una duración mayor a cero.']);
            }
            $ocupadas = Corrida::cruzadas($salida, $llegada)->when($corrida, fn ($q) => $q->whereKeyNot($corrida->getKey()));
            if ((clone $ocupadas)->where('id_urban', $urban->getKey())->exists()) {
                throw ValidationException::withMessages(['id_urban' => 'La unidad ya tiene una corrida en este horario.']);
            }
            if ((clone $ocupadas)->where('id_usuario', $chofer->getKey())->exists()) {
                throw ValidationException::withMessages(['id_usuario' => 'El chofer ya tiene una corrida en este horario.']);
            }
            $values = $datos + ['datetime_llegada' => $llegada, 'estado' => 'Programada'];
            if ($corrida) {
                $corrida->update($values);

                return $corrida;
            }

            return Corrida::create($values);
        });
    }
}
