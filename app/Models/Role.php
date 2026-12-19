<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'slug', 'description'])]
class Role extends Model
{
    public const ADMIN = 'administrador';

    public const DEVELOPER = 'desarrollador';

    /** Solo carga datos nuevos (clientes, ventas, pagos, seguimientos): no edita ni elimina. */
    public const CARGA = 'carga';

    /** Roles base del sistema: no se pueden eliminar ni cambiar de slug. */
    public const SYSTEM = [self::ADMIN, self::DEVELOPER, self::CARGA];

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /** Ícono del rol para el panel (ver App\Support\Icon). */
    public function icon(): string
    {
        return match ($this->slug) {
            self::ADMIN => 'shield',
            self::DEVELOPER => 'code',
            self::CARGA => 'plus',
            default => 'key',
        };
    }

    /** Variante de color: '' (índigo), 'dev' (ámbar) o 'sky'. */
    public function tone(): string
    {
        return match ($this->slug) {
            self::ADMIN => '',
            self::DEVELOPER => 'dev',
            default => 'sky',
        };
    }

    /** Roles que ven todas las empresas y no necesitan tenerlas asignadas. */
    public function veTodasLasEmpresas(): bool
    {
        return in_array($this->slug, [self::ADMIN, self::DEVELOPER], true);
    }

    public function isSystem(): bool
    {
        return in_array($this->slug, self::SYSTEM, true);
    }
}
