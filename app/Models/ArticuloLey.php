<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Artículo / publicación jurídica con documento adjunto. */
#[Fillable(['nombre', 'descripcion', 'documento', 'estado', 'abogado', 'fecha_creacion'])]
class ArticuloLey extends Model
{
    protected $table = 'articulos_leyes';

    /** Carpeta (dentro de public/) de los documentos, igual que en el sistema anterior. */
    public const CARPETA = 'documento_articulos';

    public const ESTADOS = ['ACTIVO' => 'Activo', 'INACTIVO' => 'Inactivo'];

    public function comentarios(): HasMany
    {
        return $this->hasMany(Comentario::class, 'id_articulos_ley');
    }

    protected function casts(): array
    {
        return ['fecha_creacion' => 'datetime'];
    }

    public function getDocumentoUrlAttribute(): ?string
    {
        return $this->documento ? asset(self::CARPETA.'/'.rawurlencode($this->documento)) : null;
    }
}
