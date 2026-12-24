<?php

namespace App\Models;

use App\Support\Moneda;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'cliente_id', 'user_id', 'lote', 'manzana', 'superficie', 'fecha_venta', 'moneda',
    'precio_total', 'entrega_inicial', 'fecha_entrega', 'monto_financiado', 'tasa_interes', 'cuota_pactada',
    'mora_tasa', 'mora_dias_gracia', 'mora_tope', 'mora_punitorio',
    'cantidad_cuotas', 'monto_cuota', 'total_intereses', 'fecha_primer_vencimiento',
    'refuerzos_cantidad', 'refuerzo_monto', 'fecha_primer_refuerzo', 'refuerzo_cada_meses',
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
            'fecha_primer_refuerzo' => 'date',
            'cuota_pactada' => 'decimal:2',
            'refuerzos_cantidad' => 'integer',
            'refuerzo_monto' => 'decimal:2',
            'refuerzo_cada_meses' => 'integer',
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

    public function liquidaciones(): HasMany
    {
        return $this->hasMany(Liquidacion::class)->latest('fecha')->latest('id');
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

    /** Hay intereses de financiación (por tasa o por cuota pactada). */
    public function tieneInteres(): bool
    {
        return (float) $this->tasa_interes > 0 || (float) $this->total_intereses > 0;
    }

    /** "12,5% anual" · "Cuota pactada (intereses US$ 30.992,00)" · "Sin interés" */
    public function textoInteres(): string
    {
        if ((float) $this->cuota_pactada > 0) {
            return 'Cuota pactada'.((float) $this->total_intereses > 0 ? ' (intereses '.$this->dinero($this->total_intereses).')' : '');
        }
        if ((float) $this->tasa_interes > 0) {
            return rtrim(rtrim(number_format((float) $this->tasa_interes, 3, ',', '.'), '0'), ',').'% anual';
        }

        return 'Sin interés';
    }

    public function tieneRefuerzos(): bool
    {
        return $this->refuerzos_cantidad > 0 && (float) $this->refuerzo_monto > 0 && $this->fecha_primer_refuerzo !== null;
    }

    /** "4 refuerzos de US$ 5.000,00 · cada 12 meses desde 09/08/2025" o null. */
    public function condicionesRefuerzos(): ?string
    {
        if (! $this->tieneRefuerzos()) {
            return null;
        }

        $n = $this->refuerzos_cantidad;
        $cada = $this->refuerzo_cada_meses === 12 ? 'anual' : 'cada '.$this->refuerzo_cada_meses.' meses';

        // Refuerzos de montos distintos (ventas migradas): se listan los montos reales.
        $montos = $this->cuotas->where('tipo', Cuota::REFUERZO)->sortBy('orden')->pluck('monto')->map(fn ($m) => (float) $m);
        $detalle = $montos->unique()->count() > 1
            ? ' ('.$montos->map(fn ($m) => $this->dinero($m))->join(', ', ' y ').')'
            : ' de '.$this->dinero($this->refuerzo_monto);

        return $n.' '.($n === 1 ? 'refuerzo' : 'refuerzos').$detalle
            .' · '.$cada.' desde el '.$this->fecha_primer_refuerzo->format('d/m/Y');
    }

    /** Datos de refuerzos para PlanDePagos::generar(). */
    public function refuerzosParaPlan(): array
    {
        return [
            'cantidad' => (int) $this->refuerzos_cantidad,
            'monto' => (float) $this->refuerzo_monto,
            'primera' => $this->fecha_primer_refuerzo?->toDateString(),
            'cada_meses' => (int) ($this->refuerzo_cada_meses ?: 12),
        ];
    }

    public function totalEnCuotas(): float
    {
        return (float) $this->monto_financiado + (float) $this->total_intereses;
    }

    /**
     * Estado guardado: 'activa' mientras quede algo por pagar, 'cancelada' cuando se pagaron todas las cuotas.
     * Se llama después de cada pago o anulación (si se anula el último pago, vuelve a 'activa').
     */
    public function actualizarEstado(): void
    {
        if (in_array($this->estado, ['anulada', 'liquidada'], true)) {
            return;
        }

        $total = $this->cuotas()->count();
        $pagadas = $this->cuotas()->where('estado', Cuota::PAGADA)->count();
        $nuevo = $total > 0 && $pagadas === $total ? 'cancelada' : 'activa';

        if ($this->estado !== $nuevo) {
            $this->update(['estado' => $nuevo]);
        }
    }

    /** al_dia | atrasada | finalizada (cancelada: todo pagado) | anulada | liquidada (de baja por liquidación) — usa los *_count si vienen cargados. */
    public function situacion(): string
    {
        if (in_array($this->estado, ['anulada', 'liquidada'], true)) {
            return $this->estado;
        }
        if ($this->estado === 'cancelada') {
            return 'finalizada';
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

    /** "11,29% del saldo de la cuota · 5 días de gracia · tope 20% · punitorio 30%" o null si no cobra mora. */
    public function condicionesMora(): ?string
    {
        if ((float) $this->mora_tasa <= 0) {
            return null;
        }

        $num = fn ($v) => str_replace('.', ',', (string) (0 + $v));
        $texto = $num($this->mora_tasa).'% del saldo de la cuota';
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
