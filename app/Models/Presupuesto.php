<?php

namespace App\Models;

use App\Support\Moneda;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/** Presupuesto de Jurídico para un cliente. Su id es el N° de presupuesto. */
#[Fillable(['cliente_id', 'user_id', 'fecha', 'validez_dias', 'asunto', 'moneda', 'total', 'observaciones', 'estado'])]
class Presupuesto extends Model
{
    public const ESTADOS = [
        'pendiente' => ['nombre' => 'Pendiente', 'badge' => 'badge-amber'],
        'aceptado' => ['nombre' => 'Aceptado', 'badge' => 'badge-green'],
        'rechazado' => ['nombre' => 'Rechazado', 'badge' => 'badge-red'],
    ];

    protected $table = 'presupuestos';

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'validez_dias' => 'integer',
            'total' => 'decimal:2',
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

    public function items(): HasMany
    {
        return $this->hasMany(PresupuestoItem::class)->orderBy('orden')->orderBy('id');
    }

    public function cobros(): HasMany
    {
        return $this->hasMany(CobroJuridico::class)->orderBy('fecha')->orderBy('id');
    }

    public function numero(): string
    {
        return str_pad((string) $this->id, 6, '0', STR_PAD_LEFT);
    }

    public function validoHasta(): Carbon
    {
        return $this->fecha->copy()->addDays($this->validez_dias);
    }

    public function estadoNombre(): string
    {
        return self::ESTADOS[$this->estado]['nombre'] ?? ucfirst((string) $this->estado);
    }

    public function estadoBadge(): string
    {
        return self::ESTADOS[$this->estado]['badge'] ?? 'badge-gray';
    }

    public function dinero(float|string|null $monto, bool $conSimbolo = true): string
    {
        return Moneda::format($monto, $this->moneda, $conSimbolo);
    }

    /** Lo cobrado de este presupuesto (pagos vinculados en su misma moneda). */
    public function cobrado(): float
    {
        return (float) $this->cobros()->where('moneda', $this->moneda)->sum('monto');
    }
}
