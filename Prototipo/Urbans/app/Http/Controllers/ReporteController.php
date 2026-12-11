<?php

namespace App\Http\Controllers;

use App\Models\Boleto;
use App\Models\Corrida;
use App\Models\Taquilla;
use App\Models\Venta;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ReporteController extends Controller
{
    private function datos(Request $request): array
    {
        abort_unless(auth()->user()?->hasAnyRole(['admin', 'gerente']), 403);
        $desde = $request->input('desde', today()->startOfMonth()->format('Y-m-d'));
        $hasta = $request->input('hasta', today()->format('Y-m-d'));
        $values = validator(compact('desde', 'hasta'), ['desde' => 'required|date_format:Y-m-d', 'hasta' => 'required|date_format:Y-m-d|after_or_equal:desde'])->validate();
        if (Carbon::parse($desde)->diffInDays(Carbon::parse($hasta)) > 366) {
            throw ValidationException::withMessages(['hasta' => 'El periodo máximo es de 366 días.']);
        }
        $boletos = Boleto::with(['boletoCliente', 'boletoPaquete', 'corrida.ruta', 'detalleVenta.venta'])
            ->whereHas('detalleVenta.venta', fn ($q) => $q->whereDate('fecha', '>=', $desde)->whereDate('fecha', '<=', $hasta))->get();
        $vigentes = $boletos->filter(fn ($b) => in_array(strtolower($b->estado), ['activo', 'pagado']));
        $mensual = collect(CarbonPeriod::create(Carbon::parse($desde)->startOfMonth(), '1 month', Carbon::parse($hasta)->startOfMonth()))->map(function ($mes) use ($vigentes) {
            $delMes = $vigentes->filter(fn ($b) => $b->detalleVenta->venta->fecha->format('Y-m') === $mes->format('Y-m'));

            return ['mes' => $mes->locale('es')->isoFormat('MMM YYYY'), 'boletos' => $delMes->filter(fn ($b) => $b->boletoCliente)->count(), 'paquetes' => $delMes->filter(fn ($b) => $b->boletoPaquete)->count()];
        });

        return $values + [
            'cobros' => Venta::whereDate('fecha', '>=', $desde)->whereDate('fecha', '<=', $hasta)->sum('total'),
            'pasajeros' => $vigentes->filter(fn ($b) => $b->boletoCliente)->count(),
            'paquetes' => $vigentes->filter(fn ($b) => $b->boletoPaquete)->count(),
            'apartados' => $boletos->filter(fn ($b) => strtolower($b->estado) === 'apartado')->count(),
            'cancelados' => $boletos->filter(fn ($b) => strtolower($b->estado) === 'cancelado')->count(),
            'corridas' => Corrida::whereDate('datetime_salida', '>=', $desde)->whereDate('datetime_salida', '<=', $hasta)->where('estado', '!=', 'Cancelada')->count(),
            'mensual' => $mensual,
            'rutas' => $vigentes->groupBy(fn ($b) => $b->corrida?->ruta?->nombre ?? 'Sin ruta')->map->count()->sortDesc()->take(7),
            'cajas' => Taquilla::orderBy('id_taquilla')->get(),
        ];
    }

    public function index(Request $request)
    {
        return view('reportes.index', $this->datos($request));
    }

    public function pdf(Request $request)
    {
        $datos = $this->datos($request);

        return Pdf::loadView('reportes.pdf', $datos)->setPaper('a4')->download('Reporte-Urbans-'.$datos['desde'].'-'.$datos['hasta'].'.pdf');
    }
}
