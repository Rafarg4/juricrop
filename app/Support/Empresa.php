<?php

namespace App\Support;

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
        self::TEMBIU => ['nombre' => 'Tembiu', 'descripcion' => 'Clientes propios', 'color' => '#db2777', 'icon' => 'sparkles'],
    ];

    /** Empresas que comparten clientes entre sí. */
    public const COMPARTEN_CLIENTES = [self::LA_RESERVA, self::LOS_OLIVOS, self::JURIDICO];

    public const GRUPO_GENERAL = 'general';

    public const GRUPO_TEMBIU = 'tembiu';

    public static function actual(): string
    {
        $slug = request()->hasSession() ? request()->session()->get('empresa') : null;

        return isset(self::LISTA[$slug]) ? $slug : self::LA_RESERVA;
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
