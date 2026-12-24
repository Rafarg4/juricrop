<?php

namespace App\Console\Commands;

use App\Models\Cliente;
use App\Models\Cuota;
use App\Models\User;
use App\Models\Venta;
use App\Services\Mora;
use App\Services\PlanDePagos;
use App\Services\RegistroDePagos;
use App\Support\Empresa;
use App\Support\Moneda;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Migra a La Reserva una venta llevada fuera del sistema (planilla / PDF):
 * crea (o reutiliza) el cliente, genera el plan de cuotas igual que el formulario
 * y registra los pagos históricos, cada uno aplicado a la cuota que indica el archivo.
 * Los pagos históricos se cargan sin mora (la planilla no la cobró).
 *
 *   php artisan ventas:importar database/migraciones/archivo.json --dry-run
 */
class ImportarVenta extends Command
{
    protected $signature = 'ventas:importar
        {archivo : JSON con cliente, venta y pagos}
        {--usuario= : Email del usuario que figura como quien cargó la venta y los pagos}
        {--dry-run : Valida y muestra el resultado sin guardar nada}';

    protected $description = 'Importa una venta de La Reserva con sus cuotas y pagos desde un JSON';

    public function handle(Mora $mora, RegistroDePagos $registro): int
    {
        $ruta = $this->argument('archivo');
        if (! is_file($ruta)) {
            $this->error("No existe el archivo {$ruta}.");

            return self::FAILURE;
        }

        $datos = json_decode(file_get_contents($ruta), true);
        if (! is_array($datos) || ! isset($datos['cliente'], $datos['venta'])) {
            $this->error('El JSON debe tener las claves "cliente" y "venta" (y opcionalmente "pagos").');

            return self::FAILURE;
        }

        $user = null;
        if ($email = $this->option('usuario')) {
            $user = User::where('email', $email)->first();
            if (! $user) {
                $this->error("No existe el usuario {$email}.");

                return self::FAILURE;
            }
        }

        DB::beginTransaction();
        try {
            $venta = $this->importar($datos, $user, $mora, $registro);
            $this->resumen($venta);

            if ($this->option('dry-run')) {
                DB::rollBack();
                $this->warn('Dry run: no se guardó nada.');
            } else {
                DB::commit();
                $this->info("Venta #{$venta->id} importada.");
            }
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    private function importar(array $datos, ?User $user, Mora $mora, RegistroDePagos $registro): Venta
    {
        $c = $datos['cliente'];
        $v = $datos['venta'];

        // Cliente: se reutiliza si ya existe con ese documento y el mismo nombre.
        $cliente = Cliente::where('grupo', Empresa::GRUPO_GENERAL)->where('documento', (string) $c['documento'])->first();
        if ($cliente && mb_strtolower($cliente->nombre_completo) !== mb_strtolower(trim("{$c['nombre']} {$c['apellido']}"))) {
            throw new RuntimeException("El documento {$c['documento']} ya es de otro cliente: {$cliente->nombre_completo}.");
        }
        $cliente ??= Cliente::create([
            'grupo' => Empresa::GRUPO_GENERAL,
            'documento' => (string) $c['documento'],
            'nombre' => $c['nombre'],
            'apellido' => $c['apellido'],
            'telefono' => $c['telefono'] ?? null,
            'direccion' => $c['direccion'] ?? null,
        ]);
        $cliente->agregarAEmpresa(Empresa::LA_RESERVA);

        // No duplicar: un lote solo puede tener una venta activa.
        $existe = Venta::whereIn('estado', ['activa', 'cancelada'])->where('manzana', (string) $v['manzana'])->where('lote', (string) $v['lote'])->first();
        if ($existe) {
            throw new RuntimeException("Manzana {$v['manzana']} lote {$v['lote']} ya tiene la venta activa #{$existe->id}. No se importó nada.");
        }

        $moneda = $v['moneda'] ?? 'USD';
        $dec = Moneda::decimales($moneda);
        $entrega = (float) ($v['entrega_inicial'] ?? 0);
        $financiado = round((float) $v['precio_total'] - $entrega, $dec);
        // Refuerzos opcionales: "refuerzos": {"cantidad": 4, "monto": 5000, "primera": "2025-08-09", "cada_meses": 12}
        $ref = $v['refuerzos'] ?? [];
        $refuerzos = [
            'cantidad' => (int) ($ref['cantidad'] ?? 0),
            'monto' => (float) ($ref['monto'] ?? 0),
            'primera' => $ref['primera'] ?? null,
            'cada_meses' => (int) ($ref['cada_meses'] ?? 12),
        ];
        // Refuerzos de montos distintos: "montos": [6359, 6460]; el plan se arma con el promedio y luego se ajusta cada uno.
        $montosRef = array_map(fn ($m) => round((float) $m, $dec), $ref['montos'] ?? []);
        if ($montosRef) {
            if (count($montosRef) !== $refuerzos['cantidad']) {
                throw new RuntimeException('"refuerzos.montos" debe tener un monto por refuerzo.');
            }
            $refuerzos['monto'] = round(array_sum($montosRef) / count($montosRef), $dec + 2);
        }
        $tieneRef = $refuerzos['cantidad'] > 0 && $refuerzos['monto'] > 0 && $refuerzos['primera'];
        $pactada = isset($v['cuota_pactada']) ? (float) $v['cuota_pactada'] : null;
        $plan = PlanDePagos::generar($financiado, (float) ($v['tasa_interes'] ?? 0), (int) $v['cantidad_cuotas'], $v['fecha_primer_vencimiento'], $dec, $refuerzos, $pactada);
        if ($montosRef) {
            $saldo = $financiado;
            foreach ($plan as &$item) {
                if ($item['tipo'] === Cuota::REFUERZO) {
                    $item['capital'] = $item['monto'] = $montosRef[$item['orden'] - 1];
                }
                $saldo = round($saldo - $item['capital'], $dec);
                $item['saldo_capital'] = max($saldo, 0);
            }
            unset($item);
        }

        // Mora futura: la que indique el archivo o, si no, la configuración vigente (como el formulario).
        $config = $mora->config();
        $venta = Venta::create([
            'cliente_id' => $cliente->id,
            'user_id' => $user?->id,
            'lote' => (string) $v['lote'],
            'manzana' => (string) $v['manzana'],
            'superficie' => $v['superficie'] ?? null,
            'fecha_venta' => $v['fecha_venta'],
            'moneda' => $moneda,
            'precio_total' => $v['precio_total'],
            'entrega_inicial' => $entrega,
            'fecha_entrega' => $v['fecha_entrega'] ?? null,
            'monto_financiado' => $financiado,
            'tasa_interes' => $v['tasa_interes'] ?? 0,
            'cuota_pactada' => $pactada,
            'refuerzos_cantidad' => $tieneRef ? $refuerzos['cantidad'] : 0,
            'refuerzo_monto' => $tieneRef ? $refuerzos['monto'] : 0,
            'fecha_primer_refuerzo' => $tieneRef ? $refuerzos['primera'] : null,
            'refuerzo_cada_meses' => $refuerzos['cada_meses'] ?: 12,
            // array_key_exists: un null explícito en el archivo (p. ej. "mora_tope": null) se respeta.
            'mora_tasa' => array_key_exists('mora_tasa', $v) ? (float) $v['mora_tasa'] : ($config['activa'] ? $config['tasa'] : 0),
            'mora_dias_gracia' => array_key_exists('mora_dias_gracia', $v) ? (int) $v['mora_dias_gracia'] : $config['gracia'],
            'mora_tope' => array_key_exists('mora_tope', $v) ? $v['mora_tope'] : $config['tope'],
            'mora_punitorio' => array_key_exists('mora_punitorio', $v) ? (float) $v['mora_punitorio'] : ($config['activa'] ? $config['punitorio'] : 0),
            'cantidad_cuotas' => $v['cantidad_cuotas'],
            'monto_cuota' => PlanDePagos::montoCuota($plan),
            'total_intereses' => round(array_sum(array_column($plan, 'interes')), $dec),
            'fecha_primer_vencimiento' => $v['fecha_primer_vencimiento'],
            'estado' => 'activa',
            'migrado' => true,
            'observaciones' => $v['observaciones'] ?? null,
        ]);
        $venta->cuotas()->createMany($plan);

        // Si el archivo trae el monto de cada cuota, tiene que coincidir con el plan generado.
        $montoCuota = PlanDePagos::montoCuota($plan);
        if (isset($v['monto_cuota']) && abs((float) $v['monto_cuota'] - $montoCuota) > 0.009) {
            throw new RuntimeException("El plan generado da cuotas de {$montoCuota}, pero el archivo dice {$v['monto_cuota']}. Revisá precio, entrega, cantidad de cuotas y refuerzos.");
        }

        // Cada pago se aplica a las cuotas que indica el archivo: {"cuota": 3, "monto": 1640} (o {"refuerzo": 1, ...})
        // o, si cubrió varias, "cuotas": [{"cuota": 7, "monto": 1640, "mora": 0}, ...].
        // "mora" es el interés por atraso que se cobró en esa cuota (además del monto).
        foreach ($datos['pagos'] ?? [] as $i => $p) {
            $partes = $p['cuotas'] ?? [['cuota' => $p['cuota'] ?? null, 'refuerzo' => $p['refuerzo'] ?? null, 'monto' => $p['monto'] ?? 0, 'mora' => $p['mora'] ?? 0]];
            $aplicaciones = [];

            foreach ($partes as $parte) {
                $esRef = isset($parte['refuerzo']);
                $orden = $esRef ? $parte['refuerzo'] : ($parte['cuota'] ?? null);
                $cuota = $venta->cuotas()->where('tipo', $esRef ? Cuota::REFUERZO : Cuota::CUOTA)->where('orden', $orden)->first()
                    ?? throw new RuntimeException('Pago '.($i + 1).': la venta no tiene '.($esRef ? "el refuerzo {$orden}" : "la cuota {$orden}").'.');
                $monto = round((float) $parte['monto'], $dec);
                $moraCuota = round((float) ($parte['mora'] ?? 0), $dec);
                if ($monto < 0 || $moraCuota < 0 || ($monto <= 0 && $moraCuota <= 0) || $monto > round($cuota->saldo(), $dec)) {
                    throw new RuntimeException('Pago '.($i + 1).": el monto {$monto} no corresponde al saldo de {$cuota->etiqueta()} ({$cuota->saldo()}).");
                }
                $aplicaciones[] = ['cuota' => $cuota, 'monto' => $monto, 'mora' => $moraCuota];
                // Para validar bien si el mismo pago vuelve a nombrar la cuota.
                $cuota->monto_pagado = (float) $cuota->monto_pagado + $monto;
            }

            $pago = $venta->pagos()->create([
                'user_id' => $user?->id,
                'fecha' => $p['fecha'],
                'monto' => round(array_sum(array_column($aplicaciones, 'monto')), $dec),
                'mora' => round(array_sum(array_column($aplicaciones, 'mora')), $dec),
                'mora_condonada' => 0,
                'medio' => $p['medio'] ?? 'deposito',
                'banco' => $p['banco'] ?? null,
                'comprobante' => isset($p['comprobante']) ? (string) $p['comprobante'] : null,
                'observacion' => $p['observacion'] ?? null,
                'migrado' => true,
            ]);
            foreach ($aplicaciones as $a) {
                $pago->cuotas()->attach($a['cuota']->id, ['monto' => $a['monto'], 'mora' => $a['mora'], 'mora_condonada' => 0]);
                $registro->recalcularCuota($a['cuota']);
            }
        }

        return $venta->refresh();
    }

    private function resumen(Venta $venta): void
    {
        $venta->load(['cliente', 'cuotas']);
        $this->line("Cliente: {$venta->cliente->nombre_completo} (doc. {$venta->cliente->documento})");
        $this->line("Mz {$venta->manzana} · Lote {$venta->lote} · {$venta->dinero($venta->precio_total)} en {$venta->cantidad_cuotas} cuotas de {$venta->dinero($venta->monto_cuota)}");

        $this->table(
            ['Cuota', 'Vence', 'Monto', 'Pagado', 'Estado', 'Fecha pago'],
            $venta->cuotas->map(fn (Cuota $c) => [
                $c->etiquetaCorta(), $c->fecha_vencimiento->format('d/m/Y'), $venta->dinero($c->monto, false),
                $venta->dinero($c->monto_pagado, false), $c->estado, $c->fecha_pago?->format('d/m/Y') ?? '',
            ]),
        );
        $this->line('Saldo pendiente: '.$venta->dinero($venta->saldoPendiente()));
    }
}
