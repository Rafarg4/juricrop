<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'venta_id', 'numero', 'tipo', 'orden', 'fecha_vencimiento', 'capital', 'interes', 'monto',
    'saldo_capital', 'monto_pagado', 'estado', 'fecha_pago',
])]
class Cuota extends Model
{
    public const PENDIENTE = 'pendiente';

    public const PARCIAL = 'parcial';

    public const PAGADA = 'pagada';

    public const CUOTA = 'cuota';

    public const REFUERZO = 'refuerzo';

    protected $table = 'cuotas';

    protected function casts(): array
    {
        return [
            'fecha_vencimiento' => 'date',
            'fecha_pago' => 'date',
            'capital' => 'decimal:2',
            'interes' => 'decimal:2',
            'monto' => 'decimal:2',
            'saldo_capital' => 'decimal:2',
            'monto_pagado' => 'decimal:2',
        ];
    }

    public function venta(): BelongsTo
    {
        return $this->belongsTo(Venta::class);
    }

    /** Cuotas no pagadas cuyo vencimiento ya pasó. */
    public function scopeVencidas(Builder $query): void
    {
        $query->where('cuotas.estado', '!=', self::PAGADA)->whereDate('cuotas.fecha_vencimiento', '<', today())
            ->whereNotIn('cuotas.venta_id', Venta::select('id')->where('estado', 'liquidada'));
    }

    public function esRefuerzo(): bool
    {
        return $this->tipo === self::REFUERZO;
    }

    /** "Cuota 12" / "1° refuerzo" */
    public function etiqueta(): string
    {
        return $this->esRefuerzo() ? $this->orden.'° refuerzo' : 'Cuota '.$this->orden;
    }

    /** Para tablas: "12" / "1° ref." */
    public function etiquetaCorta(): string
    {
        return $this->esRefuerzo() ? $this->orden.'° ref.' : (string) $this->orden;
    }

    /** "12/48" / "1° refuerzo" ($total = cantidad de cuotas de la venta). */
    public function etiquetaDe(int $total): string
    {
        return $this->esRefuerzo() ? $this->orden.'° refuerzo' : $this->orden.'/'.$total;
    }

    public function saldo(): float
    {
        return max((float) $this->monto - (float) $this->monto_pagado, 0);
    }

    public function estaVencida(): bool
    {
        return $this->estado !== self::PAGADA && $this->fecha_vencimiento->lt(today());
    }

    /** Estado para mostrar: pendiente | parcial | pagada | vencida */
    public function estadoVisible(): string
    {
        return $this->estaVencida() ? 'vencida' : $this->estado;
    }
}
