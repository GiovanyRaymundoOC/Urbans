<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('predicciones')) {
            if (DB::table('predicciones')->exists()) {
                throw new RuntimeException('La tabla retirada contiene registros históricos. Se requiere resguardarlos antes de continuar.');
            }
            Schema::drop('predicciones');
        }
        DB::table('permissions')->where('name', 'ver predicciones')->delete();
    }

    public function down(): void {}
};
