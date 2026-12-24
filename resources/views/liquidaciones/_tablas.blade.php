{{-- Tablas de la liquidación (pantalla e impresión). Requiere $l. --}}
@php use App\Models\Liquidacion; @endphp
<table class="liq-tabla">
    <thead><tr><th>Concepto</th><th class="num">Importe</th></tr></thead>
    <tbody>
    @foreach ($l->capital as $linea)
        <tr><td>{{ $linea['concepto'] }}</td><td class="num">{{ $l->dinero($linea['importe']) }}</td></tr>
    @endforeach
    <tr class="fuerte"><td>{{ mb_strtoupper($l->tituloCapital()) }}</td><td class="num">{{ $l->dinero($l->capital_total) }}</td></tr>
    <tr><td>Pagos recibidos e imputados</td><td class="num">{{ $l->dinero($l->pagos_total) }}</td></tr>
    <tr class="fuerte destacado"><td>CAPITAL PENDIENTE</td><td class="num">{{ $l->dinero($l->capital_pendiente) }}</td></tr>
    <tr><td>Interés moratorio ({{ Liquidacion::tasaTexto($l->tasa_moratorio) }}% anual, período {{ $l->fecha_desde->format('d/m/Y') }} al {{ $l->fecha->format('d/m/Y') }})</td><td class="num">{{ $l->dinero($l->interes_moratorio) }}</td></tr>
    <tr><td>Interés punitorio ({{ Liquidacion::tasaTexto($l->tasa_punitorio) }}% del moratorio)</td><td class="num">{{ $l->dinero($l->interes_punitorio) }}</td></tr>
    <tr class="fuerte"><td>TOTAL INTERESES</td><td class="num">{{ $l->dinero($l->totalIntereses()) }}</td></tr>
    </tbody>
    <tfoot><tr class="fuerte"><td>SALDO TOTAL PENDIENTE AL {{ $l->fecha->format('d/m/Y') }}</td><td class="num">{{ $l->dinero($l->saldo_total) }}</td></tr></tfoot>
</table>

<h3 class="liq-subtitulo">Pagos recibidos</h3>
@if (empty($l->pagos))
    <p class="liq-vacio">La venta no tiene pagos registrados.</p>
@else
    <table class="liq-tabla">
        <thead><tr><th>Concepto</th><th class="num">Importe recibido</th><th class="num">Tipo de cambio</th><th class="num">Equivalente {{ $l->moneda }}</th></tr></thead>
        <tbody>
        @foreach ($l->pagos as $p)
            <tr>
                <td>{{ $p['concepto'] }}</td>
                <td class="num">{{ \App\Support\Moneda::format($p['importe'], $p['moneda']) }}</td>
                <td class="num">{{ $p['tipo_cambio'] ? \App\Support\Moneda::format($p['tipo_cambio'], 'PYG') : '—' }}</td>
                <td class="num">{{ $l->dinero($p['equivalente']) }}</td>
            </tr>
        @endforeach
        </tbody>
        <tfoot><tr class="fuerte"><td colspan="3">TOTAL RECIBIDO</td><td class="num">{{ $l->dinero($l->pagos_total) }}</td></tr></tfoot>
    </table>
@endif
