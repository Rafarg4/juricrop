<?php

namespace App\Services;

use App\Models\Cuota;
use App\Models\Pago;
use App\Models\User;
use App\Models\Venta;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Registra y anula pagos de una venta.
 * Un pago se aplica a las cuotas en orden (la más antigua con saldo primero).
 * En cada cuota se cubre primero su mora (si tiene) y después la cuota;
 * si no alcanza para cubrir una cuota, esa queda como 'parcial'.
 * El descuento de mora se aplica antes de aplicar el dinero.
 */
class RegistroDePagos
{
    public function __construct(private Mora $mora) {}

    /**
     * $data['monto'] es el total recibido (mora + cuotas); $data['condonar'] el descuento sobre la mora.
     */
    public function registrar(Venta $venta, array $data, ?User $user = null): Pago
    {
        return DB::transaction(function () use ($venta, $data, $user) {
            $dec = $venta->decimales();
            $cuotas = $venta->cuotas()->lockForUpdate()->get()->filter(fn (Cuota $c) => $c->saldo() > 0)->values();
            $cuotas->each->setRelation('venta', $venta);

            $recibido = round((float) $data['monto'], $dec);
            $condonar = round((float) ($data['condonar'] ?? 0), $dec);
            $saldoTotal = round($cuotas->sum(fn (Cuota $c) => $c->saldo()), $dec);
            $moras = $this->mora->calcular($cuotas, Carbon::parse($data['fecha']));
            $moraTotal = round($moras->sum('mora'), $dec);

            if ($saldoTotal <= 0) {
                throw ValidationException::withMessages(['monto' => 'Esta venta no tiene saldo pendiente.']);
            }
            if ($condonar < 0 || $condonar > $moraTotal) {
                throw ValidationException::withMessages([
                    'condonar' => 'El descuento no puede superar la mora pendiente ('.$venta->dinero($moraTotal).').',
                ]);
            }
            $maximo = round($saldoTotal + $moraTotal - $condonar, $dec);
            if ($recibido > $maximo) {
                throw ValidationException::withMessages([
                    'monto' => 'El monto supera lo adeudado de la venta ('.$venta->dinero($maximo).($moraTotal > 0 ? ', mora incluida' : '').').',
                ]);
            }

            // Reparto: por cuota, primero condonación, luego mora, luego la cuota.
            $restante = $recibido;
            $porCondonar = $condonar;
            $aplicaciones = [];
            foreach ($cuotas as $cuota) {
                if ($restante <= 0 && $porCondonar <= 0) {
                    break;
                }
                $moraCuota = (float) ($moras[$cuota->id]['mora'] ?? 0);
                $cond = round(min($moraCuota, $porCondonar), $dec);
                $porCondonar = round($porCondonar - $cond, $dec);
                $moraCuota = round($moraCuota - $cond, $dec);

                $paga = round(min($moraCuota, $restante), $dec);
                $restante = round($restante - $paga, $dec);

                $aplica = 0.0;
                if ($paga >= $moraCuota) { // la mora de esta cuota quedó saldada
                    $aplica = round(min($cuota->saldo(), $restante), $dec);
                    $restante = round($restante - $aplica, $dec);
                }

                if ($cond > 0 || $paga > 0 || $aplica > 0) {
                    $aplicaciones[$cuota->id] = [
                        'cuota' => $cuota, 'monto' => $aplica, 'mora' => $paga, 'mora_condonada' => $cond,
                        'punitorio' => Mora::partePunitoria($paga, (float) $venta->mora_punitorio, $dec),
                    ];
                }
            }

            $pago = $venta->pagos()->create([
                ...Arr::except($data, ['condonar']),
                'monto' => round(array_sum(array_column($aplicaciones, 'monto')), $dec),
                'mora' => round(array_sum(array_column($aplicaciones, 'mora')), $dec),
                'punitorio' => round(array_sum(array_column($aplicaciones, 'punitorio')), $dec),
                'mora_condonada' => $condonar,
                'motivo_condonacion' => $condonar > 0 ? ($data['motivo_condonacion'] ?? null) : null,
                'user_id' => $user?->id,
            ]);

            foreach ($aplicaciones as $id => $a) {
                $pago->cuotas()->attach($id, Arr::only($a, ['monto', 'mora', 'mora_condonada', 'punitorio']));
                $this->recalcularCuota($a['cuota']);
            }

            return $pago;
        });
    }

    public function anular(Pago $pago, ?User $user = null, ?string $motivo = null): void
    {
        DB::transaction(function () use ($pago, $user, $motivo) {
            $pago->update([
                'anulado_at' => now(),
                'anulado_por' => $user?->id,
                'motivo_anulacion' => $motivo,
            ]);

            foreach ($pago->cuotas()->lockForUpdate()->get() as $cuota) {
                $this->recalcularCuota($cuota);
            }
        });
    }

    /** Recalcula monto pagado, estado y fecha de pago de una cuota a partir de los pagos activos. */
    public function recalcularCuota(Cuota $cuota): void
    {
        $aplicado = DB::table('pago_cuota')
            ->join('pagos', 'pagos.id', '=', 'pago_cuota.pago_id')
            ->where('pago_cuota.cuota_id', $cuota->id)
            ->whereNull('pagos.anulado_at')
            ->selectRaw('COALESCE(SUM(pago_cuota.monto), 0) as total, MAX(pagos.fecha) as ultima')
            ->first();

        $pagado = round((float) $aplicado->total, 2);

        $cuota->update([
            'monto_pagado' => $pagado,
            'estado' => match (true) {
                $pagado <= 0 => Cuota::PENDIENTE,
                $pagado >= (float) $cuota->monto => Cuota::PAGADA,
                default => Cuota::PARCIAL,
            },
            'fecha_pago' => $pagado > 0 ? $aplicado->ultima : null,
        ]);

        $cuota->venta->actualizarEstado();
    }
}
