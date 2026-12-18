@props(['paginator'])
@if ($paginator->hasPages())
    @php
        $actual = $paginator->currentPage();
        $ultima = $paginator->lastPage();
        // 1 … 4 5 6 … 12
        $paginas = collect(range(1, $ultima))->filter(fn ($p) => $p === 1 || $p === $ultima || abs($p - $actual) <= 1)->values();
    @endphp
    <div class="pagination-wrap">
        <nav aria-label="Paginación">
            <span>Mostrando {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} de {{ $paginator->total() }}</span>
            <span class="paginas">
                @if ($paginator->onFirstPage())
                    <button type="button" class="btn btn-sm" disabled title="Anterior">‹</button>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" class="btn btn-sm" title="Anterior" rel="prev">‹</a>
                @endif

                @foreach ($paginas as $i => $p)
                    @if ($i > 0 && $p - $paginas[$i - 1] > 1)<span class="puntos">…</span>@endif
                    <a href="{{ $paginator->url($p) }}" @class(['btn', 'btn-sm', 'activo' => $p === $actual]) @if ($p === $actual) aria-current="page" @endif>{{ $p }}</a>
                @endforeach

                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" class="btn btn-sm" title="Siguiente" rel="next">›</a>
                @else
                    <button type="button" class="btn btn-sm" disabled title="Siguiente">›</button>
                @endif
            </span>
        </nav>
    </div>
@endif
