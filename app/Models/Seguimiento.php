<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['venta_id', 'user_id', 'fecha', 'descripcion'])]
class Seguimiento extends Model
{
    protected $table = 'seguimientos';

    protected function casts(): array
    {
        return ['fecha' => 'date'];
    }

    public function venta(): BelongsTo
    {
        return $this->belongsTo(Venta::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Lo puede borrar quien lo cargó o un administrador (nunca el rol de solo carga). */
    public function puedeEliminar(?User $user): bool
    {
        return $user !== null && $user->puedeEditar() && ($user->isAdmin() || $user->id === $this->user_id);
    }
}
