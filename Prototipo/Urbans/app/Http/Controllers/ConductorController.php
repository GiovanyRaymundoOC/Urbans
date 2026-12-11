<?php

namespace App\Http\Controllers;

use App\Models\Corrida;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class ConductorController extends Controller
{
    public function create()
    {
        Gate::authorize('create', Corrida::class);

        return view('corrida.conductor');
    }

    public function store(Request $request)
    {
        Gate::authorize('create', Corrida::class);
        $values = $request->validate(['name' => 'required|string|min:2|max:100', 'apellido_paterno' => 'required|string|max:100', 'apellido_materno' => 'nullable|string|max:100', 'email' => 'required|email|max:125|unique:users,email']);
        DB::transaction(function () use ($values) {
            Role::findOrCreate('chofer');
            $driver = User::create($values + ['password' => Str::random(64), 'id_sucursal' => auth()->user()->id_sucursal]);
            $driver->assignRole('chofer');
        });

        return redirect()->route('corrida.create')->with('status', 'Chofer registrado. Ya puedes asignarlo a una corrida.');
    }
}
