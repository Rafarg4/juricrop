{{-- Resultados de la búsqueda de ventas a liquidar (se recargan en vivo al escribir). --}}
        @if ($ventas === null)
            <div class="empty">
                <span class="icon-chip"><x-icon name="scale" /></span>
                <h3>Buscá la venta a liquidar</h3>
                <p>Escribí el apellido o nombre del cliente, su documento, el lote o la manzana.</p>
            </div>
        @elseif ($ventas->isEmpty())
            <div class="empty">
                <span class="icon-chip"><x-icon name="search" /></span>
                <h3>Sin resultados</h3>
                <p>No hay ventas activas con cuotas pendientes que coincidan con "{{ $search }}".</p>
            </div>
        @else
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Cliente</th><th>Lote</th><th class="hide-sm">Vencidas</th><th class="num">Saldo de cuotas</th><th></th></tr></thead>
                    <tbody>
                    @foreach ($ventas as $v)
                        <tr>
                            <td>
                                <div class="cell-main">
                                    <div class="avatar sky">{{ mb_strtoupper(mb_substr($v->cliente->nombre, 0, 1).mb_substr($v->cliente->apellido, 0, 1)) }}</div>
                                    <div>
                                        <div class="title">{{ $v->cliente->apellido }}, {{ $v->cliente->nombre }}</div>
                                        <div class="sub">Doc. {{ $v->cliente->documento }}</div>
                                    </div>
                                </div>
                            </td>
                            <td style="white-space:nowrap"><strong>Lote {{ $v->lote }} · Mz {{ $v->manzana }}</strong></td>
                            <td class="hide-sm">
                                @if ($v->cuotas_vencidas_count)
                                    <span class="badge badge-red">{{ $v->cuotas_vencidas_count }} {{ $v->cuotas_vencidas_count == 1 ? 'vencida' : 'vencidas' }}</span>
                                @else
                                    <span class="badge">Al día</span>
                                @endif
                            </td>
                            <td class="num"><strong>{{ $v->dinero($v->saldo_pendiente) }}</strong></td>
                            <td class="actions"><a href="{{ route('liquidaciones.create', ['venta' => $v->id]) }}" class="btn btn-sm btn-primary" data-cargando="Cargando la venta…"><x-icon name="scale" :size="14" /> Liquidar</a></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <x-pagination :paginator="$ventas" />
        @endif
