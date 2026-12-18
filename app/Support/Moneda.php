<?php

namespace App\Support;

/**
 * Monedas disponibles para las ventas. Para agregar una, sumarla aquí.
 */
class Moneda
{
    public const LISTA = [
        'USD' => ['nombre' => 'Dólares', 'simbolo' => 'US$', 'decimales' => 2],
        'PYG' => ['nombre' => 'Guaraníes', 'simbolo' => '₲', 'decimales' => 0],
    ];

    public static function codigos(): array
    {
        return array_keys(self::LISTA);
    }

    public static function decimales(string $codigo): int
    {
        return self::LISTA[$codigo]['decimales'] ?? 2;
    }

    public static function simbolo(string $codigo): string
    {
        return self::LISTA[$codigo]['simbolo'] ?? $codigo;
    }

    /** 1234.5 USD → "mil doscientos treinta y cuatro dólares con 50/100" */
    public static function enLetras(float|string $monto, string $codigo): string
    {
        $monto = round((float) $monto, self::decimales($codigo));
        $entero = (int) floor($monto);
        $nombre = mb_strtolower(self::LISTA[$codigo]['nombre'] ?? $codigo);
        $texto = \Illuminate\Support\Number::spell($entero, 'es').' '.$nombre;

        if (self::decimales($codigo) > 0) {
            $centavos = (int) round(($monto - $entero) * 100);
            $texto .= ' con '.str_pad((string) $centavos, 2, '0', STR_PAD_LEFT).'/100';
        }

        return $texto;
    }

    /** 1234.5 → "US$ 1.234,50" */
    public static function format(float|string|null $monto, string $codigo, bool $conSimbolo = true): string
    {
        $numero = number_format((float) $monto, self::decimales($codigo), ',', '.');

        return $conSimbolo ? self::simbolo($codigo).' '.$numero : $numero;
    }
}
