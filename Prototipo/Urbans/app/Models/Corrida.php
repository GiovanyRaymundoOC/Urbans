<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Corrida extends Model
{
    use HasFactory;

    protected $table = 'corrida';

    protected $primaryKey = 'id_corrida';

    public $timestamps = false;

    protected $fillable = [
        'id_ruta',
        'id_usuario',
        'datetime_salida',
        'datetime_llegada',
        'estado',
        'id_urban',
    ];

    protected $casts = [
        'datetime_salida' => 'datetime',
        'datetime_llegada' => 'datetime',
    ];

    public function getFechaAttribute()
    {
        return $this->datetime_salida;
    }

    public function scopeCruzadas($query, $salida, $llegada)
    {
        return $query->whereNotIn('estado', ['Cancelada', 'Finalizada'])
            ->where('datetime_salida', '<', $llegada)
            ->where('datetime_llegada', '>', $salida);
    }

    public function disponibleParaRegistro(): bool
    {
        return strtolower($this->estado) === 'programada' && $this->datetime_salida->isFuture();
    }

    public function scopeEstadoOperativo($query, string $estado)
    {
        return match ($estado) {
            'Programada' => $query->where('estado', 'Programada')->where('datetime_salida', '>', now()),
            'Finalizada' => $query->where(fn ($q) => $q->where('estado', 'Finalizada')->orWhere(fn ($q) => $q->whereNotIn('estado', ['Cancelada', 'Reservada'])->where('datetime_llegada', '<=', now()))),
            'En Camino' => $query->whereNotIn('estado', ['Cancelada', 'Reservada', 'Finalizada'])->where('datetime_salida', '<=', now())->where(fn ($q) => $q->where('datetime_llegada', '>', now())->orWhereNull('datetime_llegada')),
            default => $query->where('estado', $estado),
        };
    }

    public function estadoVisible(): string
    {
        if (in_array($this->estado, ['Cancelada', 'Finalizada', 'Reservada'])) {
            return $this->estado;
        }
        if ($this->datetime_llegada?->isPast()) {
            return 'Finalizada';
        }

        return $this->datetime_salida->isPast() ? 'En Camino' : $this->estado;
    }

    public function asientosDisponibles(): int
    {
        $ocupados = $this->boletos()->whereHas('boletoCliente')->whereRaw('LOWER(estado) IN (?, ?, ?)', ['activo', 'apartado', 'pagado'])->count();

        return max(0, ($this->urban?->numero_asientos ?? 0) - $ocupados);
    }

    public function getHoraSalidaAttribute()
    {
        return $this->datetime_salida;
    }

    public function getHoraLlegadaAttribute()
    {
        return $this->datetime_llegada;
    }

    public function ruta(): BelongsTo
    {
        return $this->belongsTo(Ruta::class, 'id_ruta', 'id_ruta');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_usuario', 'id_usuario');
    }

    public function boletos(): HasMany
    {
        return $this->hasMany(Boleto::class, 'id_corrida', 'id_corrida');
    }

    public function urban(): BelongsTo
    {
        return $this->belongsTo(Urban::class, 'id_urban', 'id_urban')->withTrashed();
    }
}
