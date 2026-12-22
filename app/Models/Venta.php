<?php

namespace App\Models;

use App\Support\Moneda;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'cliente_id', 'user_id', 'lote', 'manzana', 'superficie', 'fecha_venta', 'moneda',
    'precio_total', 'entrega_inicial', 'fecha_entrega', 'monto_financiado', 'tasa_interes',
    'mora_tasa', 'mora_dias_gracia', 'mora_tope', 'mora_punitorio',
    'cantidad_cuotas', 'monto_cuota', 'total_intereses', 'fecha_primer_vencimiento',
    'estado', 'migrado', 'observaciones',
])]
class Venta extends Model
{
    protected $table = 'ventas';

    protected function casts(): array
    {
        return [
            'fecha_venta' => 'date',
            'fecha_entrega' => 'date',
            'fecha_primer_vencimiento' => 'date',
            'superficie' => 'decimal:2',
            'precio_total' => 'decimal:2',
            'entrega_inicial' => 'decimal:2',
            'monto_financiado' => 'decimal:2',
            'tasa_interes' => 'decimal:3',
            'mora_tasa' => 'decimal:3',
            'mora_dias_gracia' => 'integer',
            'mora_tope' => 'decimal:2',
            'mora_punitorio' => 'decimal:2',
            'monto_cuota' => 'decimal:2',
            'total_intereses' => 'decimal:2',
            'migrado' => 'boolean',
        ];
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function cuotas(): HasMany
    {
        return $this->hasMany(Cuota::class)->orderBy('numero');
    }

    public function pagos(): HasMany
    {
        return $this->hasMany(Pago::class);
    }

    public function seguimientos(): HasMany
    {
        return $this->hasMany(Seguimiento::class)->orderByDesc('fecha')->orderByDesc('id');
    }

    /** Saldo pendiente de todas las cuotas. */
    public function saldoPendiente(): float
    {
        return round((float) $this->cuotas()->sum(\Illuminate\Support\Facades\DB::raw('monto - monto_pagado')), $this->decimales());
    }

    /** Quién cargó la venta: "Migrado" si vino de una planilla anterior. */
    public function cargadaPor(): ?string
    {
        return $this->migrado ? 'Migrado' : $this->user?->name;
    }

    /** Formatea un monto en la moneda de la venta. */
    public function dinero(float|string|null $monto, bool $conSimbolo = true): string
    {
        return Moneda::format($monto, $this->moneda, $conSimbolo);
    }

    public function decimales(): int
    {
        return Moneda::decimales($this->moneda);
    }

    /** ¿Tiene algún pago registrado en sus cuotas? (bloquea cambiar las condiciones) */
    public function tienePagos(): bool
    {
        return $this->pagos()->exists() || $this->cuotas()->where('monto_pagado', '>', 0)->exists();
    }

    public function totalEnCuotas(): float
    {
        return (float) $this->monto_financiado + (float) $this->total_intereses;
    }

    /** al_dia | atrasada | finalizada | anulada — usa los *_count si vienen cargados. */
    public function situacion(): string
    {
        if ($this->estado === 'anulada') {
            return 'anulada';
        }

        $total = $this->cuotas_count ?? $this->cuotas()->count();
        $pagadas = $this->cuotas_pagadas_count ?? $this->cuotas()->where('estado', Cuota::PAGADA)->count();
        $vencidas = $this->cuotas_vencidas_count ?? $this->cuotas()->vencidas()->count();

        return match (true) {
            $total > 0 && $pagadas === $total => 'finalizada',
            $vencidas > 0 => 'atrasada',
            default => 'al_dia',
        };
    }

    /** "3% mensual · 5 días de gracia · tope 20% · punitorio 30%" o null si no cobra mora. */
    public function condicionesMora(): ?string
    {
        if ((float) $this->mora_tasa <= 0) {
            return null;
        }

        $num = fn ($v) => str_replace('.', ',', (string) (0 + $v));
        $texto = $num($this->mora_tasa).'% mensual';
        $texto .= $this->mora_dias_gracia ? " · {$this->mora_dias_gracia} días de gracia" : ' · sin días de gracia';
        if ((float) $this->mora_tope > 0) {
            $texto .= ' · tope '.$num($this->mora_tope).'% de la cuota';
        }
        if ((float) $this->mora_punitorio > 0) {
            $texto .= ' · punitorio '.$num($this->mora_punitorio).'% del moratorio';
        }

        return $texto;
    }
}
