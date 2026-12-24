<?php

namespace App\Services;

use App\Models\Cuota;
use App\Models\Venta;
use App\Support\Moneda;
use Illuminate\Support\Carbon;

/**
 * Liquidación por decaimiento de plazos: todas las cuotas impagas se consideran vencidas.
 *
 *   total capital     = importe nominal de todas las cuotas de la venta (y refuerzos)
 *   pagos             = pagos registrados en el sistema (parte imputada a cuotas) + otros pagos cargados a mano
 *   capital pendiente = total capital − pagos
 *   interés moratorio = capital pendiente × tasa anual × días / 365   (desde el vencimiento de la primera cuota impaga)
 *   interés punitorio = interés moratorio × % punitorio
 *   saldo total       = capital pendiente + moratorio + punitorio
 */
class Liquidador
{
    /** Cuotas impagas de la venta, en orden de pago. */
    public function pendientes(Venta $venta)
    {
        return $venta->cuotas()->where('estado', '!=', Cuota::PAGADA)->orderBy('numero')->get();
    }

    /** Inicio sugerido del período: vencimiento de la primera cuota impaga. */
    public function fechaDesde(Venta $venta): ?Carbon
    {
        return $this->pendientes($venta)->first()?->fecha_vencimiento;
    }

    /**
     * Líneas de capital: todas las cuotas de la venta por su importe nominal; las consecutivas
     * con el mismo importe van juntas ("Capital – cuotas N.º 1 a 60 (60 × US$ 721,30)"); cada refuerzo va aparte.
     *
     * @return array<int, array{concepto: string, importe: float}>
     */
    public function lineasCapital(Venta $venta): array
    {
        $dec = $venta->decimales();
        $grupos = [];

        foreach ($venta->cuotas()->orderBy('numero')->get() as $c) {
            $saldo = round((float) $c->monto, $dec);
            $ultimo = array_key_last($grupos);
            if (! $c->esRefuerzo() && $ultimo !== null && ! $grupos[$ultimo]['refuerzo'] && $grupos[$ultimo]['saldo'] === $saldo) {
                $grupos[$ultimo]['hasta'] = $c->orden;
                $grupos[$ultimo]['n']++;

                continue;
            }
            $grupos[] = ['refuerzo' => $c->esRefuerzo(), 'etiqueta' => $c->etiqueta(), 'desde' => $c->orden, 'hasta' => $c->orden, 'n' => 1, 'saldo' => $saldo];
        }

        return array_map(fn ($g) => [
            'concepto' => match (true) {
                $g['refuerzo'] => 'Capital – '.$g['etiqueta'],
                $g['n'] === 1 => "Capital – cuota N.º {$g['desde']}",
                default => "Capital – cuotas N.º {$g['desde']} a {$g['hasta']} ({$g['n']} × ".$venta->dinero($g['saldo']).')',
            },
            'importe' => round($g['saldo'] * $g['n'], $dec),
        ], $grupos);
    }

    /** "Total capital – cuotas N.º 1 a 60" (con "y refuerzos" si los hay). */
    public static function tituloCapital(Venta $venta): string
    {
        $cuotas = $venta->cuotas;
        $regulares = $cuotas->reject->esRefuerzo();
        $titulo = 'Total capital';
        if ($regulares->isNotEmpty()) {
            $desde = $regulares->min('orden');
            $hasta = $regulares->max('orden');
            $titulo .= $desde === $hasta ? " – cuota N.º $desde" : " – cuotas N.º $desde a $hasta";
        }

        return $titulo.($cuotas->contains->esRefuerzo() ? ' y refuerzos' : '');
    }

    /**
     * Pagos registrados en el sistema para la venta (no anulados), con la parte imputada a cuotas.
     * La mora cobrada no se cuenta: no descuenta capital.
     *
     * @return array<int, array{concepto: string, moneda: string, importe: float, tipo_cambio: null, equivalente: float, origen: string}>
     */
    public function pagosSistema(Venta $venta): array
    {
        $dec = $venta->decimales();

        return $venta->pagos()->activos()->with('cuotas')->orderBy('fecha')->orderBy('id')->get()
            ->map(function ($p) use ($venta, $dec) {
                $importe = round((float) $p->cuotas->sum('pivot.monto'), $dec);

                return [
                    'concepto' => 'Pago del '.$p->fecha->format('d/m/Y').' – '.$p->medioNombre().' (recibo N.º '.$p->numeroRecibo().')',
                    'moneda' => $venta->moneda,
                    'importe' => $importe,
                    'tipo_cambio' => null,
                    'equivalente' => $importe,
                    'origen' => 'sistema',
                ];
            })
            ->filter(fn ($p) => $p['importe'] > 0)
            ->values()->all();
    }

    /** Equivalente en la moneda de la venta de un pago recibido (tipo de cambio = guaraníes por dólar). */
    public static function equivalente(float $importe, string $monedaPago, string $monedaVenta, ?float $tipoCambio): float
    {
        $dec = Moneda::decimales($monedaVenta);
        if ($monedaPago === $monedaVenta) {
            return round($importe, $dec);
        }
        if (! $tipoCambio || $tipoCambio <= 0) {
            return 0.0;
        }

        return round($monedaVenta === 'PYG' ? $importe * $tipoCambio : $importe / $tipoCambio, $dec);
    }

    /**
     * @param  array<int, array{concepto?: string, moneda: string, importe: float|string, tipo_cambio?: float|string|null}>  $pagos
     */
    public function calcular(Venta $venta, Carbon $fecha, Carbon $desde, float $tasa, float $punitorio, array $pagos = []): array
    {
        $dec = $venta->decimales();
        $capital = $this->lineasCapital($venta);
        $capitalTotal = round(array_sum(array_column($capital, 'importe')), $dec);

        $pagos = array_values(array_map(function ($p) use ($venta) {
            $moneda = $p['moneda'] ?? $venta->moneda;
            $tc = isset($p['tipo_cambio']) && $p['tipo_cambio'] !== '' ? (float) $p['tipo_cambio'] : null;

            return [
                'concepto' => trim((string) ($p['concepto'] ?? '')) ?: 'Pago recibido',
                'moneda' => $moneda,
                'importe' => round((float) $p['importe'], Moneda::decimales($moneda)),
                'tipo_cambio' => $moneda === $venta->moneda ? null : $tc,
                'equivalente' => self::equivalente((float) $p['importe'], $moneda, $venta->moneda, $tc),
                'origen' => 'manual',
            ];
        }, $pagos));
        $pagos = [...$this->pagosSistema($venta), ...$pagos];
        $pagosTotal = round(array_sum(array_column($pagos, 'equivalente')), $dec);

        $capitalPendiente = round(max($capitalTotal - $pagosTotal, 0), $dec);
        $dias = max((int) $desde->diffInDays($fecha, false), 0);
        $moratorio = round($capitalPendiente * $tasa / 100 * $dias / 365, $dec);
        $punit = round($moratorio * $punitorio / 100, $dec);

        return [
            'fecha' => $fecha->toDateString(),
            'fecha_desde' => $desde->toDateString(),
            'dias' => $dias,
            'moneda' => $venta->moneda,
            'capital' => $capital,
            'capital_total' => $capitalTotal,
            'pagos' => $pagos,
            'pagos_total' => $pagosTotal,
            'capital_pendiente' => $capitalPendiente,
            'tasa_moratorio' => $tasa,
            'interes_moratorio' => $moratorio,
            'tasa_punitorio' => $punitorio,
            'interes_punitorio' => $punit,
            'saldo_total' => round($capitalPendiente + $moratorio + $punit, $dec),
        ];
    }
}
