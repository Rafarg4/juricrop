<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable([
    'venta_id', 'user_id', 'fecha', 'monto', 'mora', 'punitorio', 'mora_condonada', 'motivo_condonacion', 'medio', 'banco', 'comprobante', 'observacion', 'migrado',
    'anulado_at', 'anulado_por', 'motivo_anulacion',
])]
class Pago extends Model
{
    public const MEDIOS = [
        'efectivo' => 'Efectivo',
        'transferencia' => 'Transferencia',
        'deposito' => 'Depósito bancario',
        'cheque' => 'Cheque',
        'compensacion' => 'Compensación',
    ];

    protected $table = 'pagos';

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'monto' => 'decimal:2',
            'mora' => 'decimal:2',
            'punitorio' => 'decimal:2',
            'mora_condonada' => 'decimal:2',
            'anulado_at' => 'datetime',
            'migrado' => 'boolean',
        ];
    }

    public function venta(): BelongsTo
    {
        return $this->belongsTo(Venta::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function anuladoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'anulado_por');
    }

    public function cuotas(): BelongsToMany
    {
        return $this->belongsToMany(Cuota::class, 'pago_cuota')->withPivot(['monto', 'mora', 'punitorio', 'mora_condonada'])->withTimestamps()->orderBy('numero');
    }

    public function scopeActivos(Builder $query): void
    {
        $query->whereNull('anulado_at');
    }

    public function anulado(): bool
    {
        return $this->anulado_at !== null;
    }

    /** Interés moratorio cobrado (la mora sin la parte punitoria). */
    public function moratorio(): float
    {
        return round((float) $this->mora - (float) $this->punitorio, 2);
    }

    /** Total recibido: cuotas + mora. */
    public function total(): float
    {
        return (float) $this->monto + (float) $this->mora;
    }

    /** Quién registró el pago: "Migrado" si vino de una planilla anterior. */
    public function registradoPor(): ?string
    {
        return $this->migrado ? 'Migrado' : $this->user?->name;
    }

    public function numeroRecibo(): string
    {
        return str_pad((string) $this->id, 6, '0', STR_PAD_LEFT);
    }

    public function medioNombre(): string
    {
        return self::MEDIOS[$this->medio] ?? $this->medio;
    }

    /** "N° 4, N° 5 (parcial), 1° refuerzo" — requiere cuotas cargadas. */
    public function detalleCuotas(): string
    {
        return $this->cuotas->map(function (Cuota $c) {
            $parcial = match (true) {
                (float) $c->pivot->monto <= 0 => ' (solo mora)',
                (float) $c->pivot->monto < (float) $c->monto => ' (parcial)',
                default => '',
            };

            return ($c->esRefuerzo() ? $c->etiqueta() : "N° {$c->orden}").$parcial;
        })->implode(', ');
    }
}
