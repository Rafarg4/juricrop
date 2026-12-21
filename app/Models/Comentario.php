<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Comentario y calificación (1 a 5) de un artículo jurídico. */
#[Fillable(['id_articulos_ley', 'autor', 'comentario', 'calificacion', 'fecha_creacion'])]
class Comentario extends Model
{
    protected $table = 'comentarios';

    protected function casts(): array
    {
        return ['fecha_creacion' => 'datetime', 'calificacion' => 'integer'];
    }

    public function articulo(): BelongsTo
    {
        return $this->belongsTo(ArticuloLey::class, 'id_articulos_ley');
    }
}
