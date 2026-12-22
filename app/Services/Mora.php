<?php

namespace App\Services;

use App\Models\Ajuste;
use App\Models\Cuota;
use App\Models\Venta;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Cálculo de la mora por atraso.
 *
 * - Tasa mensual de la venta, cobrada por día (tasa / 30 por cada día).
 * - Corre desde el vencimiento + días de gracia, sobre el saldo impago de la cuota
 *   (si hubo pagos parciales, cada tramo se calcula con el saldo que había en ese momento).
 * - Tope opcional: el interés moratorio de una cuota no supera ese % del monto de la cuota.
 * - Interés punitorio: un % del moratorio (30% por defecto) que se suma al recargo.
 *   "mora" es el recargo total (moratorio + punitorio); "punitorio" es la parte punitoria.
 * - Lo ya cobrado o condonado en pagos activos se descuenta; si se anula un pago, la mora vuelve.
 * - Interruptor general en los parámetros: si está apagado, no se calcula mora en ninguna venta.
 */
class Mora
{
    private ?array $config = null;

    public function config(): array
    {
        if ($this->config === null) {
            $a = Ajuste::todos();
            $this->config = [
                'activa' => (bool) ($a['mora_activa'] ?? false),
                'tasa' => (float) ($a['mora_tasa_mensual'] ?? 0),
                'gracia' => (int) ($a['mora_dias_gracia'] ?? 0),
                'tope' => isset($a['mora_tope']) && $a['mora_tope'] !== '' ? (float) $a['mora_tope'] : null,
                'punitorio' => (float) ($a['mora_punitorio'] ?? 30),
            ];
        }

        return $this->config;
    }

    public function olvidarConfig(): void
    {
        $this->config = null;
    }

    public function activa(): bool
    {
        return $this->config()['activa'];
    }

    public function aplica(Venta $venta): bool
    {
        return $this->activa() && (float) $venta->mora_tasa > 0;
    }

    /**
     * Mora pendiente de cada cuota a una fecha.
     *
     * @param  Collection<int, Cuota>  $cuotas  (con la relación venta cargada o cargable)
     * @return Collection<int, array{mora: float, punitorio: float, dias: int}> indexado por id de cuota; solo cuotas con mora > 0
     *         (mora = recargo total pendiente; punitorio = la parte punitoria incluida en mora)
     */
    public function calcular(Collection $cuotas, ?Carbon $fecha = null): Collection
    {
        $fecha = ($fecha ?? today())->copy()->startOfDay();

        if (! $this->activa() || $cuotas->isEmpty()) {
            return collect();
        }

        $cuotas->loadMissing('venta');
        $candidatas = $cuotas->filter(fn (Cuota $c) => $this->aplica($c->venta)
            && $c->saldo() > 0
            && $c->fecha_vencimiento->copy()->addDays((int) $c->venta->mora_dias_gracia)->lt($fecha));

        if ($candidatas->isEmpty()) {
            return collect();
        }

        // Pagos activos aplicados a esas cuotas, en orden cronológico.
        $aplicaciones = DB::table('pago_cuota')
            ->join('pagos', 'pagos.id', '=', 'pago_cuota.pago_id')
            ->whereNull('pagos.anulado_at')
            ->whereIn('pago_cuota.cuota_id', $candidatas->pluck('id'))
            ->orderBy('pagos.fecha')
            ->orderBy('pagos.id')
            ->get(['pago_cuota.cuota_id', 'pagos.fecha', 'pago_cuota.monto', 'pago_cuota.mora', 'pago_cuota.mora_condonada'])
            ->groupBy('cuota_id');

        $resultado = collect();
        foreach ($candidatas as $cuota) {
            $mora = $this->pendiente($cuota, $aplicaciones->get($cuota->id, collect()), $fecha);
            if ($mora > 0) {
                $resultado->put($cuota->id, [
                    'mora' => $mora,
                    'punitorio' => self::partePunitoria($mora, (float) $cuota->venta->mora_punitorio, $cuota->venta->decimales()),
                    'dias' => (int) $cuota->fecha_vencimiento->diffInDays($fecha),
                ]);
            }
        }

        return $resultado;
    }

    /** Mora pendiente de todas las cuotas de una venta. */
    public function deVenta(Venta $venta, ?Carbon $fecha = null): Collection
    {
        $cuotas = $venta->relationLoaded('cuotas') ? $venta->cuotas : $venta->cuotas()->get();
        $cuotas->each->setRelation('venta', $venta);

        return $this->calcular($cuotas, $fecha);
    }

    public function totalDeVenta(Venta $venta, ?Carbon $fecha = null): float
    {
        return round($this->deVenta($venta, $fecha)->sum('mora'), $venta->decimales());
    }

    /** Parte punitoria de un recargo total (moratorio + punitorio), dado el % punitorio de la venta. */
    public static function partePunitoria(float $recargo, float $porcentaje, int $decimales = 2): float
    {
        return $porcentaje > 0 ? round($recargo * $porcentaje / (100 + $porcentaje), $decimales) : 0.0;
    }

    private function pendiente(Cuota $cuota, Collection $aplicaciones, Carbon $fecha): float
    {
        $venta = $cuota->venta;
        $dec = $venta->decimales();
        $porDia = (float) $venta->mora_tasa / 100 / 30;
        $desde = $cuota->fecha_vencimiento->copy()->addDays((int) $venta->mora_dias_gracia)->startOfDay();

        $saldo = (float) $cuota->monto;
        $devengada = 0.0;
        $liquidada = 0.0;

        foreach ($aplicaciones as $a) {
            $f = Carbon::parse($a->fecha)->startOfDay();
            if ($f->gt($fecha)) {
                continue;
            }
            if ($f->gt($desde)) {
                $devengada += max($saldo, 0) * $porDia * $desde->diffInDays($f);
                $desde = $f;
            }
            $saldo -= (float) $a->monto;
            $liquidada += (float) $a->mora + (float) $a->mora_condonada;
        }

        if ($fecha->gt($desde)) {
            $devengada += max($saldo, 0) * $porDia * $desde->diffInDays($fecha);
        }

        if ($venta->mora_tope !== null && (float) $venta->mora_tope > 0) {
            $devengada = min($devengada, (float) $cuota->monto * (float) $venta->mora_tope / 100);
        }

        // Punitorio: un % del moratorio, que se suma al recargo.
        $devengada *= 1 + (float) $venta->mora_punitorio / 100;

        return max(round(round($devengada, $dec) - $liquidada, $dec), 0);
    }
}
