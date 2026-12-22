<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['presupuesto_id', 'orden', 'descripcion', 'cantidad', 'precio', 'subtotal'])]
class PresupuestoItem extends Model
{
    protected $table = 'presupuesto_items';

    protected function casts(): array
    {
        return [
            'cantidad' => 'decimal:2',
            'precio' => 'decimal:2',
            'subtotal' => 'decimal:2',
        ];
    }

    public function presupuesto(): BelongsTo
    {
        return $this->belongsTo(Presupuesto::class);
    }

    /** "1" o "2,5" (sin ceros de más). */
    public function cantidadTexto(): string
    {
        return str_replace('.', ',', (string) (0 + $this->cantidad));
    }
}
