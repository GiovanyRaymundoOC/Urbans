<?php

namespace Database\Seeders;

use App\Models\Calle;
use App\Models\CodigoPostal;
use App\Models\Colonia;
use App\Models\Estado;
use App\Models\Pais;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class UbicacionInicialSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $pais = Pais::whereIn('nombre', ['México', 'Mexico'])->first() ?? Pais::create(['nombre' => 'México']);
            $estado = Estado::firstOrCreate(['id_pais' => $pais->getKey(), 'nombre' => 'Oaxaca']);
            $cp = CodigoPostal::firstOrCreate(['id_estado' => $estado->getKey(), 'numero' => '68000']);
            $colonia = Colonia::firstOrCreate(['id_cp' => $cp->getKey(), 'nombre' => 'Centro']);
            Calle::firstOrCreate(['id_colonia' => $colonia->getKey(), 'nombre' => 'Manuel García Vigil']);
        });
    }
}
