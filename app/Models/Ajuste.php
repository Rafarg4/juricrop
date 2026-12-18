<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** Parámetros del sistema guardados como clave/valor. */
#[Fillable(['clave', 'valor'])]
class Ajuste extends Model
{
    protected $table = 'ajustes';

    protected $primaryKey = 'clave';

    protected $keyType = 'string';

    public $incrementing = false;

    /** @return array<string, string|null> */
    public static function todos(): array
    {
        return static::query()->pluck('valor', 'clave')->all();
    }

    public static function guardar(array $valores): void
    {
        foreach ($valores as $clave => $valor) {
            static::updateOrCreate(['clave' => $clave], ['valor' => $valor === null ? null : (string) $valor]);
        }
    }
}
