<?php

namespace App\Http\Controllers;

use App\Models\Asiento;
use App\Models\Boleto;
use App\Models\BoletoCliente;
use App\Models\Cliente;
use App\Models\Corrida;
use App\Models\Turno;
use App\Models\Venta;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ComprobanteController extends Controller
{
    private function autorizar(): void
    {
        abort_unless(auth()->user()?->hasAnyRole(['admin', 'gerente', 'cajero']), 403);
    }

    private function datos(Boleto $boleto): array
    {
        $boleto->load(['cliente', 'corrida.ruta', 'corrida.urban', 'boletoCliente.asiento', 'boletoPaquete', 'detalleVenta.venta']);

        return ['boleto' => $boleto, 'tipo' => $boleto->boletoPaquete ? 'paquetes' : 'pasajeros'];
    }

    public function index(Request $request)
    {
        $this->autorizar();
        $filter = $request->validate(['tipo' => 'nullable|in:pasajeros,paquetes', 'q' => 'nullable|string|max:125', 'estado' => 'nullable|in:activo,apartado,pagado,cancelado', 'corrida' => 'nullable|integer|exists:corrida,id_corrida']);
        $tipo = $filter['tipo'] ?? 'pasajeros';
        $records = Boleto::with(['cliente', 'corrida.ruta', 'boletoCliente.asiento', 'boletoPaquete'])
            ->whereHas($tipo === 'paquetes' ? 'boletoPaquete' : 'boletoCliente')
            ->when($filter['corrida'] ?? null, fn ($q, $id) => $q->where('id_corrida', $id))
            ->when($filter['q'] ?? null, fn ($q, $term) => $q->where(fn ($q) => $q->where('folio', 'like', "%$term%")
                ->orWhereHas('cliente', fn ($c) => $c->where('nombre', 'like', "%$term%"))
                ->orWhereHas('boletoPaquete', fn ($p) => $p->where('guia', 'like', "%$term%"))))
            ->when($filter['estado'] ?? null, fn ($q, $estado) => $q->whereRaw('LOWER(estado) = ?', [$estado]))
            ->orderByDesc('id_boleto')->paginate(10)->withQueryString();

        return view('comprobantes.index', compact('records', 'tipo'));
    }

    public function show(Boleto $boleto)
    {
        $this->autorizar();

        return view('comprobantes.show', $this->datos($boleto));
    }

    public function edit(Boleto $boleto)
    {
        $this->autorizar();
        $this->editable($boleto);

        return view('comprobantes.form', $this->datos($boleto) + ['asientos' => Asiento::where('id_urban', $boleto->corrida->id_urban)->orderBy('nombre')->get()]);
    }

    private function editable(Boleto $boleto): void
    {
        if (strtolower($boleto->estado) === 'cancelado' || ! $boleto->corrida->disponibleParaRegistro()) {
            throw ValidationException::withMessages(['registro' => 'Solo se modifican comprobantes vigentes de corridas futuras y programadas.']);
        }
    }

    public function update(Request $request, Boleto $boleto)
    {
        $this->autorizar();
        $paquete = $boleto->boletoPaquete !== null;
        $values = $request->validate([
            'nombre' => 'required|string|min:2|max:125', 'apellido_paterno' => 'required|string|max:125', 'apellido_materno' => 'nullable|string|max:125',
        ] + ($paquete ? ['destinatario' => 'required|string|max:125', 'descripcion' => 'required|string|max:125'] : ['id_asiento' => 'required|integer|exists:asiento,id_asiento', 'peso_equipaje' => 'required|numeric|min:0|max:100']));
        DB::transaction(function () use ($boleto, $values, $paquete) {
            $corrida = Corrida::whereKey($boleto->id_corrida)->lockForUpdate()->firstOrFail();
            $boleto = Boleto::whereKey($boleto->getKey())->lockForUpdate()->firstOrFail();
            $boleto->setRelation('corrida', $corrida);
            $this->editable($boleto);
            if (! $paquete) {
                $asiento = Asiento::whereKey($values['id_asiento'])->where('id_urban', $corrida->id_urban)->first();
                $ocupado = BoletoCliente::where('id_asiento', $values['id_asiento'])->where('id_boleto', '!=', $boleto->getKey())
                    ->whereHas('boleto', fn ($q) => $q->where('id_corrida', $corrida->getKey())->whereRaw('LOWER(estado) != ?', ['cancelado']))->exists();
                if (! $asiento || $ocupado) {
                    throw ValidationException::withMessages(['id_asiento' => 'El asiento no pertenece a esta unidad o ya está ocupado.']);
                }
                $boleto->boletoCliente->update(collect($values)->only(['id_asiento', 'peso_equipaje'])->all());
            } else {
                $boleto->boletoPaquete->update(collect($values)->only(['destinatario', 'descripcion'])->all());
            }
            $cliente = Cliente::firstOrCreate(collect($values)->only(['nombre', 'apellido_paterno', 'apellido_materno'])->all());
            $boleto->update(['id_cliente' => $cliente->getKey()]);
        });

        return redirect()->route('comprobantes.show', $boleto)->with('status', 'Datos actualizados correctamente.');
    }

    public function destroy(Boleto $boleto)
    {
        $this->autorizar();
        DB::transaction(function () use ($boleto) {
            $corrida = Corrida::whereKey($boleto->id_corrida)->lockForUpdate()->firstOrFail();
            $boleto = Boleto::whereKey($boleto->getKey())->lockForUpdate()->firstOrFail();
            if (strtolower($boleto->estado) === 'cancelado') {
                return;
            }
            $boleto->setRelation('corrida', $corrida);
            $this->editable($boleto);
            $boleto->update(['estado' => 'cancelado']);
        });

        return redirect()->route('comprobantes.show', $boleto)->with('status', 'Comprobante cancelado. Se conserva el registro del cobro; no se ha registrado un reembolso.');
    }

    public function cobrar(Request $request, Boleto $boleto)
    {
        $this->autorizar();
        $values = $request->validate(['tipo_de_pago' => 'required|in:Efectivo,Tarjeta,Transferencia']);
        DB::transaction(function () use ($boleto, $values) {
            $corrida = Corrida::whereKey($boleto->id_corrida)->lockForUpdate()->firstOrFail();
            $boleto = Boleto::whereKey($boleto->getKey())->lockForUpdate()->firstOrFail();
            $boleto->setRelation('corrida', $corrida);
            $this->editable($boleto);
            if (strtolower($boleto->estado) !== 'apartado' || ! Turno::where('id_usuario', auth()->id())->whereDate('fecha', today())->whereNull('hora_fin')->exists()) {
                throw ValidationException::withMessages(['registro' => 'El boleto debe estar apartado y necesitas un turno abierto para cobrar.']);
            }
            $venta = Venta::whereKey($boleto->detalleVenta->id_venta)->lockForUpdate()->firstOrFail();
            $boleto->update(['estado' => 'activo', 'tipo_de_pago' => $values['tipo_de_pago']]);
            $venta->increment('total', (int) round(max(0, $corrida->ruta->tarifa_clientes - $boleto->descuento)));
        });

        return redirect()->route('comprobantes.show', $boleto)->with('status', 'Apartado cobrado correctamente.');
    }
}
