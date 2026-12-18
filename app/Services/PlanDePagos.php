<?php

namespace App\Services;

use Carbon\CarbonImmutable;

/**
 * Genera el cronograma de cuotas (sistema francés: cuota fija).
 * Con tasa 0 la cuota es simplemente monto / cantidad.
 * La última cuota absorbe las diferencias de redondeo.
 */
class PlanDePagos
{
    /**
     * @return array<int, array{numero:int, fecha_vencimiento:string, capital:float, interes:float, monto:float, saldo_capital:float}>
     */
    public static function generar(
        float $montoFinanciado,
        float $tasaAnual,
        int $cantidadCuotas,
        string $primerVencimiento,
        int $decimales = 2,
    ): array {
        $i = $tasaAnual / 12 / 100;
        $cuotaFija = $i > 0
            ? $montoFinanciado * $i / (1 - (1 + $i) ** -$cantidadCuotas)
            : $montoFinanciado / $cantidadCuotas;
        $cuotaFija = round($cuotaFija, $decimales);

        $inicio = CarbonImmutable::parse($primerVencimiento);
        $saldo = round($montoFinanciado, $decimales);
        $cuotas = [];

        for ($n = 1; $n <= $cantidadCuotas; $n++) {
            $interes = round($saldo * $i, $decimales);
            $ultima = $n === $cantidadCuotas;
            $capital = $ultima ? $saldo : round($cuotaFija - $interes, $decimales);
            $saldo = round($saldo - $capital, $decimales);

            $cuotas[] = [
                'numero' => $n,
                'fecha_vencimiento' => $inicio->addMonthsNoOverflow($n - 1)->toDateString(),
                'capital' => $capital,
                'interes' => $interes,
                'monto' => $ultima ? round($capital + $interes, $decimales) : $cuotaFija,
                'saldo_capital' => max($saldo, 0),
            ];
        }

        return $cuotas;
    }
}
