<?php

namespace Database\Seeders;

use App\Models\Cliente;
use App\Models\User;
use App\Models\Venta;
use App\Services\PlanDePagos;
use App\Services\RegistroDePagos;
use App\Support\Moneda;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Datos de prueba para los reportes: tres clientes con distinto comportamiento de pago.
 *   php artisan db:seed --class=DemoReportesSeeder
 * Se puede correr más de una vez: si el cliente ya existe, no lo vuelve a crear.
 */
class DemoReportesSeeder extends Seeder
{
    public function run(RegistroDePagos $registro): void
    {
        $user = User::orderBy('id')->first();
        $hoy = CarbonImmutable::today();

        // 1) Paga bien: todas las cuotas vencidas pagadas, 2 días antes del vencimiento.
        $this->crear($registro, $user, [
            'cliente' => ['documento' => '4521873', 'nombre' => 'Carlos', 'apellido' => 'Fernández', 'telefono' => '0981 452 187', 'direccion' => 'Av. Mcal. López 1520, Asunción'],
            'venta' => ['lote' => '14', 'manzana' => 'B', 'superficie' => 360, 'moneda' => 'USD', 'precio_total' => 25000, 'entrega_inicial' => 4000,
                'tasa_interes' => 0, 'cantidad_cuotas' => 36, 'fecha_venta' => $hoy->subMonths(12)->day(1)],
            'pagar' => fn ($c) => $c->fecha_vencimiento->lte($hoy),
            'fecha_pago' => fn ($c) => $c->fecha_vencimiento->copy()->subDays(2),
            'medio' => 'transferencia', 'banco' => 'Banco Continental',
        ]);

        // 2) Medio atrasado: dejó de pagar hace ~2 meses (2 cuotas vencidas, una con pago parcial).
        $this->crear($registro, $user, [
            'cliente' => ['documento' => '3398412', 'nombre' => 'María', 'apellido' => 'Benítez', 'telefono' => '0972 339 841', 'direccion' => 'Calle Itá Ybaté 340, Luque'],
            'venta' => ['lote' => '7', 'manzana' => 'D', 'superficie' => 420, 'moneda' => 'PYG', 'precio_total' => 96000000, 'entrega_inicial' => 6000000,
                'tasa_interes' => 0, 'cantidad_cuotas' => 30, 'fecha_venta' => $hoy->subMonths(10)->day(1)],
            'pagar' => fn ($c) => $c->fecha_vencimiento->lte($hoy->subMonths(2)),
            'fecha_pago' => fn ($c) => $c->fecha_vencimiento->copy()->addDays(3),
            'medio' => 'efectivo', 'banco' => null,
            'extra' => [['dias_atras' => 20, 'monto' => 1000000, 'obs' => 'Entrega a cuenta, promete regularizar']],
        ]);

        // 3) Muy atrasado: pagó solo las 3 primeras cuotas y nunca más.
        $this->crear($registro, $user, [
            'cliente' => ['documento' => '2876045', 'nombre' => 'Ramón', 'apellido' => 'Giménez', 'telefono' => '0985 287 604', 'direccion' => 'Ruta 2 km 28, Capiatá'],
            'venta' => ['lote' => '22', 'manzana' => 'A', 'superficie' => 450, 'moneda' => 'USD', 'precio_total' => 30000, 'entrega_inicial' => 3000,
                'tasa_interes' => 8, 'cantidad_cuotas' => 48, 'fecha_venta' => $hoy->subMonths(14)->day(1)],
            'pagar' => fn ($c) => $c->numero <= 3,
            'fecha_pago' => fn ($c) => $c->fecha_vencimiento->copy()->addDays(10),
            'medio' => 'deposito', 'banco' => 'Banco Itaú',
        ]);
    }

    private function crear(RegistroDePagos $registro, User $user, array $d): void
    {
        if (Cliente::where('documento', $d['cliente']['documento'])->exists()) {
            $this->command?->warn("El cliente {$d['cliente']['documento']} ya existe: se omite.");

            return;
        }

        DB::transaction(function () use ($registro, $user, $d) {
            $cliente = Cliente::create($d['cliente']);

            $v = $d['venta'];
            $dec = Moneda::decimales($v['moneda']);
            $financiado = round($v['precio_total'] - $v['entrega_inicial'], $dec);
            $primerVenc = $v['fecha_venta']->addMonth()->day(10);
            $plan = PlanDePagos::generar($financiado, $v['tasa_interes'], $v['cantidad_cuotas'], $primerVenc->toDateString(), $dec);

            $venta = Venta::create([
                ...$v,
                'cliente_id' => $cliente->id,
                'user_id' => $user->id,
                'fecha_venta' => $v['fecha_venta']->toDateString(),
                'fecha_entrega' => $v['fecha_venta']->toDateString(),
                'fecha_primer_vencimiento' => $primerVenc->toDateString(),
                'monto_financiado' => $financiado,
                'monto_cuota' => $plan[0]['monto'],
                'total_intereses' => round(array_sum(array_column($plan, 'interes')), $dec),
                'mora_tasa' => 3,
                'mora_dias_gracia' => 5,
                'estado' => 'activa',
            ]);
            $venta->cuotas()->createMany($plan);

            $n = 0;
            foreach ($venta->cuotas()->get()->filter($d['pagar']) as $cuota) {
                $registro->registrar($venta, [
                    'fecha' => $d['fecha_pago']($cuota)->toDateString(),
                    'monto' => $cuota->monto,
                    'medio' => $d['medio'],
                    'banco' => $d['banco'],
                    'comprobante' => $d['medio'] === 'efectivo' ? null : (string) (100200 + $venta->id * 100 + ++$n),
                ], $user);
            }

            foreach ($d['extra'] ?? [] as $e) {
                $registro->registrar($venta, [
                    'fecha' => CarbonImmutable::today()->subDays($e['dias_atras'])->toDateString(),
                    'monto' => $e['monto'], 'medio' => $d['medio'], 'observacion' => $e['obs'],
                ], $user);
            }

            $this->command?->info("Creado: {$cliente->apellido}, {$cliente->nombre} — Lote {$venta->lote} Mz {$venta->manzana}");
        });
    }
}
