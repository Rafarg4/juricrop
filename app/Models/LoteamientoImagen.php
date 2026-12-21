<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Imagen de la galería (detalle) de un lote. */
#[Fillable(['loteamiento_id', 'imagen_detalle'])]
class LoteamientoImagen extends Model
{
    protected $table = 'loteamiento_imagenes';

    public function loteamiento(): BelongsTo
    {
        return $this->belongsTo(Loteamiento::class);
    }

    public function getUrlAttribute(): string
    {
        return asset(implode('/', array_map('rawurlencode', explode('/', $this->imagen_detalle))));
    }
}
