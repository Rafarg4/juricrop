<?php

namespace App\Support;

use App\Models\User;

/**
 * Empresas / unidades de negocio del panel. La elegida se guarda en la sesión
 * y define qué módulos y qué clientes se ven.
 *
 * La Reserva, Los Olivos y Jurídico comparten la cartera de clientes (grupo "general");
 * Tembiu lleva sus clientes aparte.
 */
class Empresa
{
    public const LA_RESERVA = 'la-reserva';

    public const LOS_OLIVOS = 'los-olivos';

    public const JURIDICO = 'juridico';

    public const TEMBIU = 'tembiu';

    public const LISTA = [
        self::LA_RESERVA => ['nombre' => 'La Reserva', 'descripcion' => 'Loteamiento', 'color' => '#4f46e5', 'icon' => 'map'],
        self::LOS_OLIVOS => ['nombre' => 'Los Olivos', 'descripcion' => 'Loteamiento', 'color' => '#16a34a', 'icon' => 'map-pin'],
        self::JURIDICO => ['nombre' => 'Jurídico', 'descripcion' => 'Estudio jurídico', 'color' => '#d97706', 'icon' => 'scale'],
        self::TEMBIU => ['nombre' => 'Tembiu', 'descripcion' => 'Clientes propios', 'color' => '#0284c7', 'icon' => 'utensils'],
    ];

    /** Otros sistemas del grupo (fuera de este panel): se muestran en el login. */
    public const OTROS_SISTEMAS = [
        ['nombre' => 'Expedientes', 'descripcion' => 'sistema.juricorpvillanueva.com', 'url' => 'https://sistema.juricorpvillanueva.com/login', 'color' => '#475569', 'icon' => 'layers'],
        ['nombre' => 'Reserva del Ybytyruzú', 'descripcion' => 'Administración web', 'url' => 'https://www.reservadelybytyruzu.com/admin/login', 'color' => '#0f766e', 'icon' => 'home'],
    ];

    /** Empresas que comparten clientes entre sí. */
    public const COMPARTEN_CLIENTES = [self::LA_RESERVA, self::LOS_OLIVOS, self::JURIDICO];

    public const GRUPO_GENERAL = 'general';

    public const GRUPO_TEMBIU = 'tembiu';

    /**
     * Empresas que puede ver el usuario (por defecto, el logueado): el administrador ve todas;
     * los demás, solo las que tienen asignadas. Sin usuario (consola, seeders) no hay restricción.
     *
     * @return string[]
     */
    public static function permitidas(?User $user = null): array
    {
        $user ??= auth()->user();

        if (! $user || $user->isAdmin()) {
            return array_keys(self::LISTA);
        }

        return $user->empresas();
    }

    /** La empresa elegida en la sesión, siempre dentro de las que el usuario puede ver. */
    public static function actual(): string
    {
        $slug = request()->hasSession() ? request()->session()->get('empresa') : null;
        $permitidas = self::permitidas();

        if (in_array($slug, $permitidas, true)) {
            return $slug;
        }

        // Sin empresas asignadas el middleware 'empresa.acceso' cierra la sesión antes de llegar acá.
        return $permitidas[0] ?? self::LA_RESERVA;
    }

    public static function cambiar(string $slug): void
    {
        request()->session()->put('empresa', $slug);
    }

    public static function es(string $slug): bool
    {
        return self::actual() === $slug;
    }

    public static function datos(?string $slug = null): array
    {
        $slug ??= self::actual();

        return ['slug' => $slug] + self::LISTA[$slug];
    }

    public static function nombre(?string $slug = null): string
    {
        return self::LISTA[$slug ?? self::actual()]['nombre'] ?? (string) $slug;
    }

    /** Grupo de clientes al que pertenece la empresa. */
    public static function grupo(?string $slug = null): string
    {
        return ($slug ?? self::actual()) === self::TEMBIU ? self::GRUPO_TEMBIU : self::GRUPO_GENERAL;
    }

    /** Empresas entre las que se puede repartir un cliente de la empresa dada. */
    public static function delGrupo(?string $slug = null): array
    {
        return self::grupo($slug) === self::GRUPO_TEMBIU ? [self::TEMBIU] : self::COMPARTEN_CLIENTES;
    }
}
