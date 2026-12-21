@extends('layouts.panel')

@php
    use App\Models\Loteamiento;
    $tieneMapa = is_numeric($lote->latitud) && is_numeric($lote->longitud);
@endphp

@section('title', $lote->titulo)

@section('breadcrumb')
    <a href="{{ route('loteamientos.index') }}">Loteamiento</a>
    <x-icon name="chevron-right" :size="14" />
    <span class="current">{{ $lote->titulo }}</span>
@endsection

@if ($tieneMapa)
    @push('styles')
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
    @endpush
@endif

@section('content')
    <div class="page-header">
        <div>
            <h1>{{ $lote->titulo }}</h1>
            <p>#{{ $lote->id }} · {{ ucfirst($lote->ubicacion) }} · actualizado {{ $lote->updated_at?->format('d/m/Y H:i') }}</p>
        </div>
        <div class="actions">
            <a href="{{ route('loteamientos.index') }}" class="btn"><x-icon name="arrow-left" :size="16" /> Volver</a>
            @if (auth()->user()->puedeEditar())
                <a href="{{ route('loteamientos.edit', $lote) }}" class="btn"><x-icon name="pencil" :size="16" /> Editar</a>
                <form method="POST" action="{{ route('loteamientos.destroy', $lote) }}" data-confirm="¿Eliminar el lote «{{ $lote->titulo }}»?">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger-soft"><x-icon name="trash" :size="16" /> Eliminar</button>
                </form>
            @endif
        </div>
    </div>

    <div class="card" style="margin-bottom:14px">
        <div class="card-body">
            <div class="ficha-head">
                <div><div class="k">Precio</div><div class="v">{{ $lote->precio_formateado }}</div></div>
                <div><div class="k">Estado</div><div class="v">@include('loteamientos._estado')</div></div>
                <div><div class="k">Ubicación</div><div class="v">{{ ucfirst($lote->ubicacion) }}</div></div>
                <div><div class="k">Coordenadas</div><div class="v">{{ $lote->latitud }}, {{ $lote->longitud }}</div></div>
                <div><div class="k">Galería</div><div class="v">{{ $lote->imagenes->count() }} {{ $lote->imagenes->count() === 1 ? 'imagen' : 'imágenes' }}</div></div>
            </div>
        </div>
    </div>

    <div class="grid grid-2">
        <div class="card">
            <div class="card-head">
                <span class="icon-chip sm"><x-icon name="file-text" :size="16" /></span>
                <div><h2>Descripción</h2></div>
            </div>
            <div class="card-body">
                @if ($lote->imagen_principal)
                    <a href="{{ $lote->urlArchivo($lote->imagen_principal) }}" target="_blank" rel="noopener">
                        <img src="{{ $lote->urlArchivo($lote->imagen_principal) }}" alt="{{ $lote->titulo }}" class="lote-portada" style="margin-bottom:14px" onerror="this.style.display='none'">
                    </a>
                @endif
                <p class="lote-descripcion">{{ trim($lote->descripcion) }}</p>
            </div>
        </div>

        <div style="display:flex;flex-direction:column;gap:14px">
            <div class="card">
                <div class="card-head">
                    <span class="icon-chip sm sky"><x-icon name="list" :size="16" /></span>
                    <div><h2>Comodidades</h2></div>
                </div>
                <div class="card-body">
                    @if ($lote->amenities)
                        <div style="display:flex;flex-wrap:wrap;gap:6px">
                            @foreach ($lote->amenities as $c)
                                <span class="pill"><x-icon name="check" :size="13" /> {{ $c }}</span>
                            @endforeach
                        </div>
                    @else
                        <p class="muted" style="margin:0">Sin comodidades cargadas.</p>
                    @endif
                </div>
            </div>

            <div class="card">
                <div class="card-head">
                    <span class="icon-chip sm amber"><x-icon name="map-pin" :size="16" /></span>
                    <div><h2>Ubicación en el mapa</h2></div>
                    @if ($tieneMapa)
                        <div class="right"><a href="https://www.google.com/maps?q={{ $lote->latitud }},{{ $lote->longitud }}" target="_blank" rel="noopener" class="btn btn-sm"><x-icon name="map" :size="14" /> Google Maps</a></div>
                    @endif
                </div>
                <div class="card-body">
                    @if ($tieneMapa)
                        <div id="mapa-lote" class="lote-mapa" data-punto="{{ json_encode([(float) $lote->latitud, (float) $lote->longitud]) }}"></div>
                    @else
                        <p class="muted" style="margin:0">Sin coordenadas cargadas.</p>
                    @endif
                </div>
            </div>

            @if ($lote->video)
                <div class="card">
                    <div class="card-head">
                        <span class="icon-chip sm"><x-icon name="eye" :size="16" /></span>
                        <div><h2>Video</h2></div>
                    </div>
                    <div class="card-body">
                        <video src="{{ $lote->urlArchivo($lote->video) }}" controls preload="metadata" style="width:100%;border-radius:12px;background:#000"></video>
                    </div>
                </div>
            @endif
        </div>
    </div>

    <div class="card" style="margin-top:14px">
        <div class="card-head">
            <span class="icon-chip sm green"><x-icon name="eye" :size="16" /></span>
            <div><h2>Galería</h2><p>{{ $lote->imagenes->count() }} {{ $lote->imagenes->count() === 1 ? 'imagen' : 'imágenes' }}. Hacé clic para verla en grande.</p></div>
        </div>
        <div class="card-body">
            @if ($lote->imagenes->isEmpty())
                <p class="muted" style="margin:0">Este lote todavía no tiene imágenes en la galería.</p>
            @else
                <div class="lote-galeria-ver">
                    @foreach ($lote->imagenes as $img)
                        <a href="{{ $img->url }}" target="_blank" rel="noopener"><img src="{{ $img->url }}" alt="" loading="lazy" onerror="this.style.visibility='hidden'"></a>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
@endsection

@if ($tieneMapa)
    @push('scripts')
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
        <script>
            (function () {
                const div = document.getElementById('mapa-lote');
                if (!window.L || !div) return;
                const punto = JSON.parse(div.dataset.punto);
                const mapa = L.map(div, { scrollWheelZoom: false }).setView(punto, 16);
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 19,
                    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
                }).addTo(mapa);
                L.marker(punto).addTo(mapa);
                setTimeout(() => mapa.invalidateSize(), 200);
            })();
        </script>
    @endpush
@endif
