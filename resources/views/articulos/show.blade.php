@extends('layouts.panel')

@php use App\Models\ArticuloLey; @endphp

@section('title', \Illuminate\Support\Str::limit($articulo->nombre, 60))

@section('breadcrumb')
    <a href="{{ route('articulos.index') }}">Artículos</a>
    <x-icon name="chevron-right" :size="14" />
    <span class="current">{{ \Illuminate\Support\Str::limit($articulo->nombre, 50) }}</span>
@endsection

@section('content')
    <div class="page-header">
        <div style="min-width:0">
            <h1 style="line-height:1.3">{{ $articulo->nombre }}</h1>
            <p>{{ $articulo->abogado }} · publicado el {{ $articulo->fecha_creacion?->format('d/m/Y H:i') }}
                · <span class="badge {{ $articulo->estado === 'ACTIVO' ? 'badge-green' : 'badge-gray' }}">{{ ArticuloLey::ESTADOS[$articulo->estado] ?? $articulo->estado }}</span></p>
        </div>
        <div class="actions">
            <a href="{{ route('articulos.index') }}" class="btn"><x-icon name="arrow-left" :size="16" /> Volver</a>
            @if (auth()->user()->puedeEditar())
                <a href="{{ route('articulos.edit', $articulo) }}" class="btn"><x-icon name="pencil" :size="16" /> Editar</a>
                <form method="POST" action="{{ route('articulos.destroy', $articulo) }}" data-confirm="¿Eliminar este artículo, sus {{ $comentarios->count() }} comentarios y su documento?">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger-soft"><x-icon name="trash" :size="16" /> Eliminar</button>
                </form>
            @endif
        </div>
    </div>

    <div class="grid grid-2">
        <div class="card">
            <div class="card-head">
                <span class="icon-chip sm"><x-icon name="file-text" :size="16" /></span>
                <div><h2>Descripción</h2></div>
                @if ($articulo->documento)
                    <div class="right"><a href="{{ $articulo->documento_url }}" target="_blank" rel="noopener" class="btn btn-sm btn-primary"><x-icon name="download" :size="14" /> Documento ({{ strtoupper(pathinfo($articulo->documento, PATHINFO_EXTENSION)) }})</a></div>
                @endif
            </div>
            <div class="card-body">
                <p class="articulo-descripcion" data-ver-mas="320">{{ trim($articulo->descripcion) }}</p>
                @if (! $articulo->documento)
                    <p class="muted" style="margin:14px 0 0;font-size:13px">Este artículo no tiene documento adjunto.</p>
                @endif
            </div>
        </div>

        <div class="card">
            <div class="card-head">
                <span class="icon-chip sm amber"><x-icon name="sparkles" :size="16" /></span>
                <div><h2>Calificación del público</h2><p>{{ $comentarios->count() }} {{ $comentarios->count() === 1 ? 'comentario' : 'comentarios' }}</p></div>
            </div>
            <div class="card-body">
                <div class="rating-resumen">
                    <div style="text-align:center">
                        <div class="rating-num">{{ number_format($promedio, 1, ',', '') }}</div>
                        @include('articulos._estrellas', ['valor' => $promedio, 'clase' => 'estrellas-lg'])
                    </div>
                    <div class="rating-barras">
                        @foreach ($distribucion as $estrellas => $cantidad)
                            <div class="rating-barra">
                                <span>{{ $estrellas }} ★</span>
                                <span class="pista"><span style="width:{{ $comentarios->count() ? round($cantidad / $comentarios->count() * 100) : 0 }}%"></span></span>
                                <span style="text-align:right">{{ $cantidad }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card" style="margin-top:14px">
        <div class="card-head">
            <span class="icon-chip sm green"><x-icon name="message" :size="16" /></span>
            <div><h2>Comentarios</h2><p>Del más reciente al más antiguo. Los carga el público desde la web.</p></div>
        </div>
        <div class="card-body">
            @forelse ($comentarios as $c)
                <div class="comentario">
                    <div class="avatar sky" style="flex:none">{{ mb_strtoupper(mb_substr($c->autor, 0, 1)) }}</div>
                    <div class="comentario-cuerpo">
                        <div class="comentario-meta">
                            <strong>{{ $c->autor }}</strong>
                            @include('articulos._estrellas', ['valor' => $c->calificacion])
                            <span class="text-2">{{ $c->fecha_creacion?->format('d/m/Y H:i') }}</span>
                        </div>
                        <p class="comentario-texto" data-ver-mas="110">{{ $c->comentario }}</p>
                    </div>
                    @if (auth()->user()->puedeEditar())
                        <form method="POST" action="{{ route('comentarios.destroy', $c) }}" data-confirm="¿Eliminar el comentario de {{ $c->autor }}?">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn-icon danger" title="Eliminar comentario" aria-label="Eliminar comentario"><x-icon name="trash" :size="16" /></button>
                        </form>
                    @endif
                </div>
            @empty
                <div class="empty" style="padding:30px 24px">
                    <span class="icon-chip"><x-icon name="message" /></span>
                    <p style="margin:0">Todavía no hay comentarios en este artículo.</p>
                </div>
            @endforelse
        </div>
    </div>
@endsection

@push('scripts')
<script>
    // "Ver más": recorta los textos largos (altura máxima en data-ver-mas, en px) y agrega el botón para expandir.
    document.querySelectorAll('[data-ver-mas]').forEach((el) => {
        const max = Number(el.dataset.verMas);
        if (el.scrollHeight <= max + 40) return; // corto: se muestra entero
        el.style.setProperty('--max', max + 'px');
        el.classList.add('texto-recortado');
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'ver-mas-btn';
        btn.textContent = 'Ver más';
        btn.addEventListener('click', () => {
            const recortado = el.classList.toggle('texto-recortado');
            btn.textContent = recortado ? 'Ver más' : 'Ver menos';
        });
        el.after(btn);
    });
</script>
@endpush
