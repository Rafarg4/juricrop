<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use InvalidArgumentException;

/**
 * Genera el cronograma de cuotas.
 *
 * - Cuotas mensuales de monto fijo: sistema francés con la tasa anual (con tasa 0, monto / cantidad),
 *   o la "cuota pactada" si se indica (el interés es la diferencia entre lo pactado y el capital).
 * - Refuerzos opcionales: pagos extra de monto fijo (sin interés) cada N meses desde una fecha.
 *   Su capital se descuenta del monto financiado antes de calcular las cuotas.
 * - El cronograma queda en orden de vencimiento ("numero" = posición); un refuerzo que vence el
 *   mismo día que una cuota va después de ella. "tipo" y "orden" identifican cuota 12, 1° refuerzo, etc.
 * - La última cuota absorbe las diferencias de redondeo.
 */
class PlanDePagos
{
    /**
     * @param  array{cantidad?:int, monto?:float, primera?:?string, cada_meses?:int}  $refuerzos
     * @return array<int, array{numero:int, tipo:string, orden:int, fecha_vencimiento:string, capital:float, interes:float, monto:float, saldo_capital:float}>
     */
    public static function generar(
        float $montoFinanciado,
        float $tasaAnual,
        int $cantidadCuotas,
        string $primerVencimiento,
        int $decimales = 2,
        array $refuerzos = [],
        ?float $cuotaPactada = null,
    ): array {
        $cantRef = (int) ($refuerzos['cantidad'] ?? 0);
        $montoRef = round((float) ($refuerzos['monto'] ?? 0), $decimales);
        if ($cantRef <= 0 || $montoRef <= 0 || empty($refuerzos['primera'])) {
            $cantRef = 0;
        }

        $financiado = round($montoFinanciado, $decimales);
        $capitalCuotas = round($financiado - $cantRef * $montoRef, $decimales);
        if ($capitalCuotas <= 0) {
            throw new InvalidArgumentException('Los refuerzos no pueden cubrir todo el monto a financiar.');
        }

        $items = [];
        $inicio = CarbonImmutable::parse($primerVencimiento);

        if ($cuotaPactada !== null && $cuotaPactada > 0) {
            // Cuota pactada: capital en partes iguales; el resto de cada cuota es interés.
            $cuotaFija = round($cuotaPactada, $decimales);
            $capitalFijo = round($capitalCuotas / $cantidadCuotas, $decimales);
            $saldo = $capitalCuotas;
            for ($n = 1; $n <= $cantidadCuotas; $n++) {
                $capital = $n === $cantidadCuotas ? $saldo : $capitalFijo;
                $saldo = round($saldo - $capital, $decimales);
                $items[] = self::item('cuota', $n, $inicio->addMonthsNoOverflow($n - 1), $capital, round($cuotaFija - $capital, $decimales), $cuotaFija);
            }
        } else {
            $i = $tasaAnual / 12 / 100;
            $cuotaFija = $i > 0
                ? $capitalCuotas * $i / (1 - (1 + $i) ** -$cantidadCuotas)
                : $capitalCuotas / $cantidadCuotas;
            $cuotaFija = round($cuotaFija, $decimales);
            $saldo = $capitalCuotas;

            for ($n = 1; $n <= $cantidadCuotas; $n++) {
                $interes = round($saldo * $i, $decimales);
                $ultima = $n === $cantidadCuotas;
                $capital = $ultima ? $saldo : round($cuotaFija - $interes, $decimales);
                $saldo = round($saldo - $capital, $decimales);
                $items[] = self::item('cuota', $n, $inicio->addMonthsNoOverflow($n - 1), $capital, $interes, $ultima ? round($capital + $interes, $decimales) : $cuotaFija);
            }
        }

        if ($cantRef > 0) {
            $primera = CarbonImmutable::parse($refuerzos['primera']);
            $cada = max((int) ($refuerzos['cada_meses'] ?? 12), 1);
            for ($r = 1; $r <= $cantRef; $r++) {
                $items[] = self::item('refuerzo', $r, $primera->addMonthsNoOverflow(($r - 1) * $cada), $montoRef, 0, $montoRef);
            }
        }

        // Orden de pago: por vencimiento; a igual fecha, la cuota antes que el refuerzo.
        usort($items, fn ($a, $b) => [$a['fecha_vencimiento'], $a['tipo'] === 'refuerzo', $a['orden']]
            <=> [$b['fecha_vencimiento'], $b['tipo'] === 'refuerzo', $b['orden']]);

        $saldo = $financiado;
        foreach ($items as $k => &$item) {
            $item['numero'] = $k + 1;
            $saldo = round($saldo - $item['capital'], $decimales);
            $item['saldo_capital'] = max($saldo, 0);
        }
        unset($item);

        return $items;
    }

    /** Monto de la cuota mensual (la primera que no es refuerzo). */
    public static function montoCuota(array $plan): float
    {
        foreach ($plan as $item) {
            if (($item['tipo'] ?? 'cuota') === 'cuota') {
                return (float) $item['monto'];
            }
        }

        return 0.0;
    }

    private static function item(string $tipo, int $orden, CarbonImmutable $fecha, float $capital, float $interes, float $monto): array
    {
        return [
            'numero' => 0,
            'tipo' => $tipo,
            'orden' => $orden,
            'fecha_vencimiento' => $fecha->toDateString(),
            'capital' => $capital,
            'interes' => $interes,
            'monto' => $monto,
            'saldo_capital' => 0,
        ];
    }
}
