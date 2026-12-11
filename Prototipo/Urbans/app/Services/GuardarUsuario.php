<?php

namespace App\Services;

use App\Models\Calle;
use App\Models\CodigoPostal;
use App\Models\Colonia;
use App\Models\Direccion;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class GuardarUsuario
{
    public const ROLES = ['admin' => 'Administrador', 'gerente' => 'Gerente', 'cajero' => 'Cajero', 'chofer' => 'Chofer'];

    public function guardar(array $datos, ?User $usuario = null): User
    {
        Gate::authorize($usuario ? 'update' : 'create', $usuario ?? User::class);
        $rules = [
            'name' => 'required|string|min:2|max:100', 'apellido_paterno' => 'required|string|min:2|max:100', 'apellido_materno' => 'nullable|string|max:100',
            'email' => ['required', 'email', 'max:125', Rule::unique('users', 'email')->ignore($usuario?->getKey(), 'id_usuario')],
            'id_sucursal' => 'required|integer|exists:sucursal,id_sucursal',
            'roles' => ['required', Rule::in(array_keys(self::ROLES)), Rule::exists('roles', 'name')->where('guard_name', 'web')],
            'password' => [$usuario ? 'nullable' : 'required', 'string', 'min:8', 'max:128', 'confirmed'],
            'usar_direccion' => 'required|boolean',
        ];
        if (filter_var($datos['usar_direccion'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            $rules += [
                'pais' => 'required|integer|exists:pais,id_pais',
                'estado' => ['required', 'integer', Rule::exists('estado', 'id_estado')->where('id_pais', $datos['pais'] ?? 0)],
                'codigoPostal' => ['required', Rule::in(array_merge(['nuevo'], CodigoPostal::where('id_estado', is_numeric($datos['estado'] ?? null) ? $datos['estado'] : 0)->pluck('id_cp')->all()))],
                'codigo_nuevo' => ($datos['codigoPostal'] ?? '') === 'nuevo' ? 'required|regex:/^[0-9]{5}$/' : 'nullable',
                'colonia' => ['required', Rule::in(array_merge(['nueva'], Colonia::where('id_cp', is_numeric($datos['codigoPostal'] ?? null) ? $datos['codigoPostal'] : 0)->pluck('id_colonia')->all()))],
                'calle' => ['required', Rule::in(array_merge(['nueva'], Calle::where('id_colonia', is_numeric($datos['colonia'] ?? null) ? $datos['colonia'] : 0)->pluck('id_calle')->all()))],
                'colonia_nueva' => ($datos['colonia'] ?? '') === 'nueva' ? 'required|string|min:2|max:125' : 'nullable',
                'calle_nueva' => ($datos['calle'] ?? '') === 'nueva' ? 'required|string|min:2|max:125' : 'nullable',
                'numero_exterior' => 'required|string|max:30', 'numero_interior' => 'nullable|string|max:30',
            ];
        }
        $values = Validator::make($datos, $rules, [], ['name' => 'nombre', 'roles' => 'rol', 'id_sucursal' => 'sucursal', 'password' => 'contraseña', 'pais' => 'país', 'estado' => 'estado', 'codigoPostal' => 'código postal', 'codigo_nuevo' => 'nuevo código postal', 'colonia' => 'colonia', 'colonia_nueva' => 'nombre de la colonia', 'calle' => 'calle', 'calle_nueva' => 'nombre de la calle', 'numero_exterior' => 'número exterior', 'numero_interior' => 'número interior'])->validate();

        return DB::transaction(function () use ($usuario, $values) {
            $admins = User::role('admin')->orderBy('id_usuario')->lockForUpdate()->get();
            if ($usuario) {
                $usuario = User::whereKey($usuario->getKey())->lockForUpdate()->firstOrFail();
                if ($usuario->hasRole('admin') && $values['roles'] !== 'admin' && ($usuario->is(auth()->user()) || $admins->count() <= 1)) {
                    throw ValidationException::withMessages(['roles' => 'No puedes retirar tu propio acceso administrativo ni el del último administrador.']);
                }
                if ($usuario->hasRole('chofer') && $values['roles'] !== 'chofer' && $usuario->corridas()->whereNotIn('estado', ['Cancelada', 'Finalizada'])->where('datetime_llegada', '>', now())->exists()) {
                    throw ValidationException::withMessages(['roles' => 'El chofer tiene corridas pendientes o en curso. Reasígnalas antes de cambiar su rol.']);
                }
            }
            $oldAddress = $usuario?->id_direccion;
            $profile = collect($values)->only(['name', 'apellido_paterno', 'apellido_materno', 'email', 'id_sucursal'])->all();
            if (! empty($values['password'])) {
                $profile['password'] = $values['password'];
            }
            if ($values['usar_direccion']) {
                $cp = $values['codigoPostal'] === 'nuevo'
                    ? CodigoPostal::firstOrCreate(['id_estado' => $values['estado'], 'numero' => $values['codigo_nuevo']])
                    : CodigoPostal::findOrFail($values['codigoPostal']);
                $colonia = $values['colonia'] === 'nueva'
                    ? Colonia::firstOrCreate(['id_cp' => $cp->getKey(), 'nombre' => trim($values['colonia_nueva'])])
                    : Colonia::findOrFail($values['colonia']);
                $calle = $values['calle'] === 'nueva'
                    ? Calle::firstOrCreate(['id_colonia' => $colonia->getKey(), 'nombre' => trim($values['calle_nueva'])])
                    : Calle::findOrFail($values['calle']);
                $profile['id_direccion'] = Direccion::create(['id_calle' => $calle->getKey(), 'numero_exterior' => $values['numero_exterior'], 'numero_interior' => $values['numero_interior'] ?? null])->getKey();
            } else {
                $profile['id_direccion'] = null;
            }
            if ($usuario) {
                if ($usuario->email !== $profile['email']) {
                    $usuario->forceFill(['email_verified_at' => null]);
                }
                $usuario->fill($profile)->save();
            } else {
                $usuario = User::create($profile);
            }
            $usuario->syncRoles([$values['roles']]);
            $this->limpiarDireccion($oldAddress);

            return $usuario;
        });
    }

    public function eliminar(User $usuario): void
    {
        Gate::authorize('delete', $usuario);
        DB::transaction(function () use ($usuario) {
            $admins = User::role('admin')->orderBy('id_usuario')->lockForUpdate()->get();
            $usuario = User::whereKey($usuario->getKey())->lockForUpdate()->firstOrFail();
            if ($usuario->is(auth()->user()) || ($usuario->hasRole('admin') && $admins->count() <= 1)) {
                throw ValidationException::withMessages(['registro' => 'No puedes eliminar tu cuenta ni al último administrador.']);
            }
            if ($usuario->corridas()->exists() || $usuario->turnos()->exists()) {
                throw ValidationException::withMessages(['registro' => 'El usuario tiene historial operativo y no puede eliminarse.']);
            }
            $direccion = $usuario->id_direccion;
            DB::table('sessions')->where('user_id', $usuario->getKey())->delete();
            $usuario->delete();
            $this->limpiarDireccion($direccion);
        });
    }

    private function limpiarDireccion(?int $id): void
    {
        if (! $id) {
            return;
        }
        $direccion = Direccion::find($id);
        if ($direccion && ! $direccion->user()->exists() && ! $direccion->sucursales()->exists()) {
            $direccion->delete();
        }
    }
}
