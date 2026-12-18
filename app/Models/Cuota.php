<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'venta_id', 'numero', 'fecha_vencimiento', 'capital', 'interes', 'monto',
    'saldo_capital', 'monto_pagado', 'estado', 'fecha_pago',
])]
class Cuota extends Model
{
    public const PENDIENTE = 'pendiente';

    public const PARCIAL = 'parcial';

    public const PAGADA = 'pagada';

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
        $query->where('cuotas.estado', '!=', self::PAGADA)->whereDate('cuotas.fecha_vencimiento', '<', today());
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
