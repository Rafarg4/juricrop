<?php

namespace App\Models;

use App\Support\Moneda;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Liquidación de una venta por decaimiento de plazos. Su id es el N° de liquidación. */
#[Fillable([
    'venta_id', 'user_id', 'tipo', 'fecha', 'fecha_desde', 'dias', 'moneda',
    'capital', 'capital_total', 'pagos', 'pagos_total', 'capital_pendiente',
    'tasa_moratorio', 'interes_moratorio', 'tasa_punitorio', 'interes_punitorio', 'saldo_total',
    'observaciones', 'estado_venta_anterior',
])]
class Liquidacion extends Model
{
    public const TIPOS = [
        'cancelacion' => 'Cancelación por falta de pago',
        'refinanciacion' => 'Refinanciación',
    ];

    protected $table = 'liquidaciones';

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'fecha_desde' => 'date',
            'dias' => 'integer',
            'capital' => 'array',
            'pagos' => 'array',
            'capital_total' => 'decimal:2',
            'pagos_total' => 'decimal:2',
            'capital_pendiente' => 'decimal:2',
            'tasa_moratorio' => 'decimal:3',
            'interes_moratorio' => 'decimal:2',
            'tasa_punitorio' => 'decimal:2',
            'interes_punitorio' => 'decimal:2',
            'saldo_total' => 'decimal:2',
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

    public function numero(): string
    {
        return str_pad((string) $this->id, 6, '0', STR_PAD_LEFT);
    }

    public function tipoNombre(): string
    {
        return self::TIPOS[$this->tipo] ?? $this->tipo;
    }

    public function totalIntereses(): float
    {
        return round((float) $this->interes_moratorio + (float) $this->interes_punitorio, Moneda::decimales($this->moneda));
    }

    public function dinero(float|string|null $monto, bool $conSimbolo = true): string
    {
        return Moneda::format($monto, $this->moneda, $conSimbolo);
    }

    /** "11,29" (sin ceros de más). */
    public static function tasaTexto(float|string $tasa): string
    {
        return rtrim(rtrim(number_format((float) $tasa, 3, ',', '.'), '0'), ',');
    }

    /** "Total capital – cuotas N.º 1 a 60". */
    public function tituloCapital(): string
    {
        return \App\Services\Liquidador::tituloCapital($this->venta);
    }
}
