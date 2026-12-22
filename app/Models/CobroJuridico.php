<?php

namespace App\Models;

use App\Support\Moneda;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Pago de un cliente de Jurídico (honorarios, gastos...), opcionalmente de un presupuesto. */
#[Fillable(['cliente_id', 'presupuesto_id', 'user_id', 'fecha', 'moneda', 'monto', 'medio', 'comprobante', 'concepto', 'observacion'])]
class CobroJuridico extends Model
{
    protected $table = 'cobros_juridico';

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'monto' => 'decimal:2',
        ];
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    public function presupuesto(): BelongsTo
    {
        return $this->belongsTo(Presupuesto::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function dinero(): string
    {
        return Moneda::format($this->monto, $this->moneda);
    }

    public function medioNombre(): string
    {
        return Pago::MEDIOS[$this->medio] ?? $this->medio;
    }
}
