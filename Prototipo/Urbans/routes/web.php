<?php

use App\Http\Controllers\AsientoController;
use App\Http\Controllers\BoletoYBitacoraController;
use App\Http\Controllers\ClienteController;
use App\Http\Controllers\ComprobanteController;
use App\Http\Controllers\ConductorController;
use App\Http\Controllers\CorridaController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ReporteController;
use App\Http\Controllers\RutaController;
use App\Http\Controllers\SocioController;
use App\Http\Controllers\SucursalController;
use App\Http\Controllers\TurnoController;
use App\Http\Controllers\UrbanController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VentaController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/conductores/create', [ConductorController::class, 'create'])->name('conductor.create');
    Route::post('/conductores', [ConductorController::class, 'store'])->name('conductor.store');
    Route::prefix('comprobantes')->name('comprobantes.')->controller(ComprobanteController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{boleto}', 'show')->name('show');
        Route::get('/{boleto}/edit', 'edit')->name('edit');
        Route::put('/{boleto}', 'update')->name('update');
        Route::delete('/{boleto}', 'destroy')->name('destroy');
        Route::post('/{boleto}/cobrar', 'cobrar')->name('cobrar');
    });
    Route::get('/turno/abrir', function () {
        return view('turno.create');
    })->name('turno.create');
    Route::post('/turno/cerrar', [TurnoController::class, 'close'])->name('turno.close');

    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/mi-corrida', function () {
        return view('chofer.detalle-prox-corrida');
    })->name('chofer.mi-corrida')->middleware(['auth', 'verified', 'role:chofer']);

    // Sin middleware role, verificando manualmente
    Route::get('/taquillas', function () {
        if (! auth()->user()->hasAnyRole(['admin', 'gerente'])) {
            abort(403);
        }

        return view('taquillas.index');
    })->name('taquilla.index')->middleware(['auth', 'verified']);

    Route::get('/reportes', [ReporteController::class, 'index'])->name('reportes.index')->middleware('role:admin|gerente');
    Route::get('/reportes/pdf', [ReporteController::class, 'pdf'])->name('reportes.pdf')->middleware('role:admin|gerente');

    Route::prefix('asiento')->group(function () {
        Route::controller(AsientoController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::get('/store', 'store')->name('store');
            Route::get('/{id}', 'show')->name('show');
            Route::get('/{id}/edit', 'edit')->name('edit');
            Route::get('/{id}', 'update')->name('update');
            Route::get('/{id}', 'destroy')->name('destroy');
        });
    });

    Route::prefix('boleto')->name('boleto.')->middleware('role:admin|gerente|cajero')->group(function () {
        Route::get('/', [ComprobanteController::class, 'index'])->name('index');
        Route::get('/create', fn () => redirect()->route('venta.index'))->name('create');
        Route::post('/store', [BoletoYBitacoraController::class, 'generarBoletoCliente'])->name('store');
        Route::get('/{boleto}', [ComprobanteController::class, 'show'])->name('show');
        Route::get('/{boleto}/edit', [ComprobanteController::class, 'edit'])->name('edit');
        Route::put('/{boleto}', [ComprobanteController::class, 'update'])->name('update');
        Route::delete('/{boleto}', [ComprobanteController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('cliente')->name('cliente.')->group(
        function () {
            Route::controller(ClienteController::class)->group(
                function () {
                    Route::get('/', 'index')->name('index');
                    Route::get('/create', 'create')->name('create');
                    Route::post('/store', 'store')->name('store');
                    Route::get('/{id}', 'show')->name('show');
                    Route::get('/{id}/edit', 'edit')->name('edit');
                    Route::put('/{id}', 'update')->name('update');
                    Route::delete('/{id}', 'destroy')->name('destroy');
                }
            );
        }
    );

    Route::prefix('corrida')->name('corrida.')->group(
        function () {
            Route::controller(CorridaController::class)->group(
                function () {
                    Route::get('/', 'index')->name('index');
                    Route::get('/create', 'create')->name('create');
                    Route::post('/store', 'store')->name('store');
                    Route::get('/{id}', 'show')->name('show');
                    Route::get('/{id}/edit', 'edit')->name('edit');
                    Route::put('/{id}', 'update')->name('update');
                    Route::delete('/{id}', 'destroy')->name('destroy');
                }
            );
        }
    );

    Route::prefix('ruta')->name('ruta.')->group(
        function () {
            Route::controller(RutaController::class)->group(
                function () {
                    Route::get('/', 'index')->name('index');
                    Route::get('/create', 'create')->name('create');
                    Route::post('/store', 'store')->name('store');
                    Route::get('/{id}', 'show')->name('show');
                    Route::get('/{id}/edit', 'edit')->name('edit');
                    Route::put('/{id}', 'update')->name('update');
                    Route::delete('/{id}', 'destroy')->name('destroy');
                }
            );
        }
    );

    Route::prefix('socio')->name('socio.')->group(
        function () {
            Route::controller(SocioController::class)->group(
                function () {
                    Route::get('/', 'index')->name('index');
                    Route::get('/create', 'create')->name('create');
                    Route::post('/store', 'store')->name('store');
                    Route::get('/{id}', 'show')->name('show');
                    Route::get('/{id}/edit', 'edit')->name('edit');
                    Route::put('/{id}', 'update')->name('update');
                    Route::delete('/{id}', 'destroy')->name('destroy');
                }
            );
        }
    );
    Route::prefix('sucursal')->name('sucursal.')->group(
        function () {
            Route::controller(SucursalController::class)->group(
                function () {
                    Route::get('/', 'index')->name('index');
                    Route::get('/create', 'create')->name('create');
                    Route::post('/store', 'store')->name('store');
                    Route::get('/{id}', 'show')->name('show');
                    Route::get('/{id}/edit', 'edit')->name('edit');
                    Route::put('/{id}', 'update')->name('update');
                    Route::delete('/{id}', 'destroy')->name('destroy');
                }
            );
        }
    );

    Route::prefix('urban')->name('urban.')->group(
        function () {
            Route::controller(UrbanController::class)->group(
                function () {
                    Route::get('/', 'index')->name('index');
                    Route::get('/create', 'create')->name('create');
                    Route::post('/store', 'store')->name('store');
                    Route::get('/{id}', 'show')->name('show');
                    Route::get('/{id}/edit', 'edit')->name('edit');
                    Route::put('/{id}', 'update')->name('update');
                    Route::delete('/{id}', 'destroy')->name('destroy');
                }
            );
        }
    );

    Route::prefix('usuario')->name('usuario.')->middleware('role:admin')->group(
        function () {
            Route::controller(UserController::class)->group(
                function () {
                    Route::get('/', 'index')->name('index');
                    Route::get('/create', 'create')->name('create');
                    Route::post('/store', 'store')->name('store');
                    Route::get('/{id}', 'show')->name('show');
                    Route::get('/{id}/edit', 'edit')->name('edit');
                    Route::put('/{id}', 'update')->name('update');
                    Route::delete('/{id}', 'destroy')->name('destroy');
                }
            );
        }
    );

    Route::prefix('venta')->name('venta.')->middleware('role:admin|gerente|cajero')->group(
        function () {
            Route::controller(VentaController::class)->group(
                function () {
                    Route::get('/', 'index')->name('index');
                    Route::get('/create', 'create')->name('create');
                    Route::get('/paquetes', 'ventaPaquetes')->name('paquetes');
                }
            );
        }
    );

    Route::prefix('servicios')->name('servicios.')->middleware('role:admin|gerente|cajero')->group(function () {
        Route::post('/boleto-cliente', [BoletoYBitacoraController::class, 'generarBoletoCliente'])->name('boleto.cliente');
        Route::post('/boleto-paquete', [BoletoYBitacoraController::class, 'generarBoletoPaquete'])->name('boleto.paquete');
        Route::get('/bitacora/{id_corrida}', [BoletoYBitacoraController::class, 'obtenerBitacora'])->name('bitacora');
        Route::get('/bitacora/{id_corrida}/pdf', [BoletoYBitacoraController::class, 'descargarBitacoraPDF'])->name('bitacora.pdf');
        Route::get('/boleto-cliente/{id_boleto}/pdf', [BoletoYBitacoraController::class, 'descargarBoletoClientePDF'])->name('boleto.cliente.pdf');
        Route::get('/boleto-paquete/{id_boleto}/pdf', [BoletoYBitacoraController::class, 'descargarBoletoPaquetePDF'])->name('boleto.paquete.pdf');
    });
});

require __DIR__.'/settings.php';
