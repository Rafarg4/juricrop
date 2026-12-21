@extends('layouts.panel')

@php
    use App\Models\Loteamiento;
    $editing = $lote->exists;
    $err = fn ($campo) => $errors->has($campo);
    $comodidades = old('amenities', $lote->amenities ?? []);
    // Comodidades del lote que no están en la lista fija (se conservan como opción marcada).
    $extras = array_values(array_diff($lote->amenities ?? [], Loteamiento::COMODIDADES));
@endphp

@section('title', $editing ? 'Editar lote' : 'Nuevo lote')

@section('breadcrumb')
    <a href="{{ route('loteamientos.index') }}">Loteamiento</a>
    <x-icon name="chevron-right" :size="14" />
    <span class="current">{{ $editing ? $lote->titulo : 'Nuevo lote' }}</span>
@endsection

@push('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
    <style>
        .lote-mapa { height: 380px; border-radius: 12px; border: 1px solid var(--border); z-index: 0; }
        .lote-dropzone { display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 6px; min-height: 96px; padding: 18px;
            border: 2px dashed var(--primary); border-radius: 12px; background: color-mix(in srgb, var(--primary) 4%, transparent);
            color: var(--text-2, #475569); font-size: 13px; text-align: center; cursor: pointer; transition: background .15s; }
        .lote-dropzone.over { background: color-mix(in srgb, var(--primary) 12%, transparent); }
        .lote-dropzone input { display: none; }
        .lote-galeria { display: grid; grid-template-columns: repeat(auto-fill, minmax(110px, 1fr)); gap: 10px; margin-top: 12px; }
        .lote-galeria:empty { display: none; }
        .lote-foto { position: relative; aspect-ratio: 4 / 3; border-radius: 10px; overflow: hidden; background: #f1f5f9; border: 1px solid var(--border); }
        .lote-foto img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .lote-foto .quitar { position: absolute; top: 5px; right: 5px; width: 26px; height: 26px; border-radius: 50%; border: 0; display: grid; place-items: center;
            background: rgba(15, 23, 42, .7); color: #fff; cursor: pointer; }
        .lote-foto .quitar:hover { background: var(--danger); }
        .lote-foto.marcada img { opacity: .3; }
        .lote-foto.marcada::after { content: 'Se quitará'; position: absolute; inset: auto 0 6px; text-align: center; font-size: 11px; font-weight: 600; color: var(--danger); }
        .lote-foto .nueva { position: absolute; left: 5px; top: 5px; font-size: 10px; font-weight: 700; padding: 2px 6px; border-radius: 6px; background: var(--success); color: #fff; }
        .lote-comodidades { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 10px 16px; }
    </style>
@endpush

@section('content')
    <div class="page-header">
        <div>
            <h1>{{ $editing ? 'Editar lote' : 'Nuevo lote' }}</h1>
            <p>{{ $editing ? 'Actualizá los datos del lote.' : 'Completá los datos para registrar un lote en Los Olivos.' }}</p>
        </div>
    </div>

    <form method="POST" action="{{ $editing ? route('loteamientos.update', $lote) : route('loteamientos.store') }}" class="card" enctype="multipart/form-data" id="form-lote">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="form-section">
            <h3 class="form-section-title"><span class="icon-chip sm"><x-icon name="file-text" :size="16" /></span> Datos del lote</h3>
            <div class="field">
                <label for="titulo">Título</label>
                <input type="text" id="titulo" name="titulo" value="{{ old('titulo', $lote->titulo) }}" required maxlength="255" autofocus placeholder="Ej.: LOTE 1: Casa a estrenar en Barrio Cerrado Los Olivos" @class(['is-invalid' => $err('titulo')])>
                @error('titulo')<div class="error"><x-icon name="alert-circle" :size="14" /> {{ $message }}</div>@enderror
            </div>
            <div class="field">
                <label for="descripcion">Descripción</label>
                <textarea id="descripcion" name="descripcion" rows="10" required @class(['is-invalid' => $err('descripcion')])>{{ old('descripcion', $lote->descripcion) }}</textarea>
                @error('descripcion')<div class="error"><x-icon name="alert-circle" :size="14" /> {{ $message }}</div>@enderror
            </div>
        </div>

        <div class="form-section">
            <h3 class="form-section-title"><span class="icon-chip sm green"><x-icon name="dollar" :size="16" /></span> Precio y disponibilidad</h3>
            <div class="form-row-3">
                <div class="field">
                    <label for="tipo_moneda">Moneda</label>
                    <select id="tipo_moneda" name="tipo_moneda" required @class(['is-invalid' => $err('tipo_moneda')])>
                        @foreach (\App\Support\Moneda::LISTA as $codigo => $m)
                            <option value="{{ $codigo }}" @selected(old('tipo_moneda', $lote->tipo_moneda) === $codigo)>{{ $m['nombre'] }} ({{ $m['simbolo'] }})</option>
                        @endforeach
                    </select>
                    @error('tipo_moneda')<div class="error"><x-icon name="alert-circle" :size="14" /> {{ $message }}</div>@enderror
                </div>
                <div class="field">
                    <label for="precio">Precio</label>
                    <input type="text" id="precio" name="precio" value="{{ old('precio', $lote->precio) }}" required maxlength="50" inputmode="decimal" placeholder="480000000" @class(['is-invalid' => $err('precio')])>
                    @error('precio')<div class="error"><x-icon name="alert-circle" :size="14" /> {{ $message }}</div>@enderror
                </div>
                <div class="field">
                    <label for="disponibilidad">Disponibilidad</label>
                    <select id="disponibilidad" name="disponibilidad" required @class(['is-invalid' => $err('disponibilidad')])>
                        @foreach (Loteamiento::DISPONIBILIDADES as $clave => $d)
                            <option value="{{ $clave }}" @selected(old('disponibilidad', $lote->disponibilidad) === $clave)>{{ $d['nombre'] }}</option>
                        @endforeach
                    </select>
                    @error('disponibilidad')<div class="error"><x-icon name="alert-circle" :size="14" /> {{ $message }}</div>@enderror
                </div>
            </div>
        </div>

        <div class="form-section">
            <h3 class="form-section-title"><span class="icon-chip sm amber"><x-icon name="map-pin" :size="16" /></span> Ubicación</h3>
            <div class="form-row-3">
                <div class="field">
                    <label for="ubicacion">Ubicación</label>
                    <input type="text" id="ubicacion" name="ubicacion" value="{{ old('ubicacion', $lote->ubicacion) }}" required maxlength="255" @class(['is-invalid' => $err('ubicacion')])>
                    @error('ubicacion')<div class="error"><x-icon name="alert-circle" :size="14" /> {{ $message }}</div>@enderror
                </div>
                <div class="field">
                    <label for="latitud">Latitud</label>
                    <input type="text" id="latitud" name="latitud" value="{{ old('latitud', $lote->latitud) }}" required maxlength="30" inputmode="decimal" placeholder="-27.331744" @class(['is-invalid' => $err('latitud')])>
                    @error('latitud')<div class="error"><x-icon name="alert-circle" :size="14" /> {{ $message }}</div>@enderror
                </div>
                <div class="field">
                    <label for="longitud">Longitud</label>
                    <input type="text" id="longitud" name="longitud" value="{{ old('longitud', $lote->longitud) }}" required maxlength="30" inputmode="decimal" placeholder="-55.841188" @class(['is-invalid' => $err('longitud')])>
                    @error('longitud')<div class="error"><x-icon name="alert-circle" :size="14" /> {{ $message }}</div>@enderror
                </div>
            </div>
            <div class="field">
                <label>Ubicación en el mapa</label>
                <div id="mapa-lote" class="lote-mapa" data-centro="{{ json_encode(Loteamiento::MAPA_CENTRO) }}"></div>
                <p class="form-hint" style="margin:6px 0 0">Hacé clic en el mapa o mové el marcador para definir la ubicación exacta. También podés escribir la latitud y longitud.</p>
            </div>
        </div>

        <div class="form-section">
            <h3 class="form-section-title"><span class="icon-chip sm sky"><x-icon name="list" :size="16" /></span> Comodidades</h3>
            <div class="lote-comodidades">
                @foreach (array_merge(Loteamiento::COMODIDADES, $extras) as $c)
                    <label class="checkbox"><input type="checkbox" name="amenities[]" value="{{ $c }}" @checked(in_array($c, $comodidades, true))> {{ $c }}</label>
                @endforeach
            </div>
            @error('amenities')<div class="error"><x-icon name="alert-circle" :size="14" /> {{ $message }}</div>@enderror
        </div>

        <div class="form-section">
            <h3 class="form-section-title"><span class="icon-chip sm"><x-icon name="eye" :size="16" /></span> Imágenes y video</h3>
            <div class="form-row">
                <div class="field">
                    <label for="imagen">Imagen principal <span class="optional">(máx. 8 MB)</span></label>
                    @if ($lote->imagen_principal)
                        <div style="display:flex;gap:10px;align-items:center;margin-bottom:8px">
                            <img src="{{ $lote->urlArchivo($lote->imagen_principal) }}" alt="" style="width:96px;height:72px;object-fit:cover;border-radius:8px;background:#f1f5f9" onerror="this.style.visibility='hidden'">
                            <div class="text-2" style="font-size:12px;word-break:break-all">{{ basename($lote->imagen_principal) }}
                                <label class="checkbox" style="margin-top:4px"><input type="checkbox" name="quitar_imagen" value="1"> Quitar imagen</label>
                            </div>
                        </div>
                    @endif
                    <input type="file" id="imagen" name="imagen" accept="image/*" @class(['is-invalid' => $err('imagen')])>
                    @error('imagen')<div class="error"><x-icon name="alert-circle" :size="14" /> {{ $message }}</div>@enderror
                </div>
                <div class="field">
                    <label for="video_archivo">Video del lote <span class="optional">(mp4/mov/webm, máx. 60 MB)</span></label>
                    @if ($lote->video)
                        <div class="text-2" style="font-size:12px;word-break:break-all;margin-bottom:8px">
                            <a href="{{ $lote->urlArchivo($lote->video) }}" target="_blank" rel="noopener">{{ basename($lote->video) }}</a>
                            <label class="checkbox" style="margin-top:4px"><input type="checkbox" name="quitar_video" value="1"> Quitar video</label>
                        </div>
                    @endif
                    <input type="file" id="video_archivo" name="video_archivo" accept="video/mp4,video/quicktime,video/webm" @class(['is-invalid' => $err('video_archivo')])>
                    @error('video_archivo')<div class="error"><x-icon name="alert-circle" :size="14" /> {{ $message }}</div>@enderror
                </div>
            </div>

            <div class="field">
                <label>Imágenes adicionales (galería) <span class="optional">(podés seleccionar varias, máx. 8 MB c/u)</span></label>
                <label class="lote-dropzone" id="dropzone">
                    <input type="file" name="galeria[]" id="galeria" accept="image/*" multiple>
                    <x-icon name="plus" :size="20" />
                    <span>Arrastrá tus imágenes aquí o hacé clic para seleccionarlas</span>
                </label>
                @if ($errors->has('galeria') || $errors->has('galeria.*'))
                    <div class="error"><x-icon name="alert-circle" :size="14" /> {{ $errors->first('galeria') ?: $errors->first('galeria.*') }}</div>
                @endif
                <div class="lote-galeria" id="galeria-nuevas"></div>

                @if ($editing && $lote->imagenes->isNotEmpty())
                    <p class="form-hint" style="margin:14px 0 0">{{ $lote->imagenes->count() }} {{ $lote->imagenes->count() === 1 ? 'imagen cargada' : 'imágenes cargadas' }}. Tocá la ✕ para quitar una (se aplica al guardar).</p>
                    <div class="lote-galeria">
                        @foreach ($lote->imagenes as $img)
                            <div class="lote-foto">
                                <a href="{{ $img->url }}" target="_blank" rel="noopener"><img src="{{ $img->url }}" alt="" loading="lazy" onerror="this.style.visibility='hidden'"></a>
                                <input type="checkbox" name="quitar_galeria[]" value="{{ $img->id }}" hidden>
                                <button type="button" class="quitar" title="Quitar" aria-label="Quitar imagen" data-quitar-existente><x-icon name="x" :size="14" /></button>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        <div class="card-foot">
            <a href="{{ route('loteamientos.index') }}" class="btn">Cancelar</a>
            <button type="submit" class="btn btn-primary"><x-icon name="save" :size="16" /> {{ $editing ? 'Guardar cambios' : 'Registrar lote' }}</button>
        </div>
    </form>
@endsection

@push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <script>
        (function () {
            // --- Mapa (Leaflet + OpenStreetMap) ---
            const lat = document.getElementById('latitud');
            const lng = document.getElementById('longitud');
            const div = document.getElementById('mapa-lote');
            const num = (v) => { const n = parseFloat(String(v).replace(',', '.')); return Number.isFinite(n) ? n : null; };

            if (window.L && div) {
                const centro = JSON.parse(div.dataset.centro);
                const inicial = num(lat.value) !== null && num(lng.value) !== null ? [num(lat.value), num(lng.value)] : centro;
                const mapa = L.map(div).setView(inicial, 16);
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 19,
                    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
                }).addTo(mapa);
                const marcador = L.marker(inicial, { draggable: true }).addTo(mapa);

                const fijar = (p) => { lat.value = p.lat.toFixed(6); lng.value = p.lng.toFixed(6); };
                marcador.on('dragend', () => fijar(marcador.getLatLng()));
                mapa.on('click', (e) => { marcador.setLatLng(e.latlng); fijar(e.latlng); });
                [lat, lng].forEach((input) => input.addEventListener('change', () => {
                    if (num(lat.value) !== null && num(lng.value) !== null) {
                        const p = [num(lat.value), num(lng.value)];
                        marcador.setLatLng(p);
                        mapa.panTo(p);
                    }
                }));
                // Si el formulario se dibuja antes de que el contenedor tenga tamaño final.
                setTimeout(() => mapa.invalidateSize(), 200);
            }

            // --- Galería: varias imágenes, arrastrar y soltar, con vista previa ---
            const input = document.getElementById('galeria');
            const zona = document.getElementById('dropzone');
            const lista = document.getElementById('galeria-nuevas');
            let archivos = [];

            const sincronizar = () => {
                const dt = new DataTransfer();
                archivos.forEach((f) => dt.items.add(f));
                input.files = dt.files;
                lista.innerHTML = '';
                archivos.forEach((f, i) => {
                    const item = document.createElement('div');
                    item.className = 'lote-foto';
                    const img = document.createElement('img');
                    img.src = URL.createObjectURL(f);
                    img.onload = () => URL.revokeObjectURL(img.src);
                    img.alt = f.name;
                    img.title = f.name;
                    const nueva = document.createElement('span');
                    nueva.className = 'nueva';
                    nueva.textContent = 'Nueva';
                    const quitar = document.createElement('button');
                    quitar.type = 'button';
                    quitar.className = 'quitar';
                    quitar.setAttribute('aria-label', 'Quitar');
                    quitar.textContent = '✕';
                    quitar.addEventListener('click', () => { archivos.splice(i, 1); sincronizar(); });
                    item.append(img, nueva, quitar);
                    lista.append(item);
                });
            };
            const agregar = (files) => {
                [...files].filter((f) => f.type.startsWith('image/')).forEach((f) => archivos.push(f));
                sincronizar();
            };

            input.addEventListener('change', () => agregar(input.files));
            ['dragenter', 'dragover'].forEach((ev) => zona.addEventListener(ev, (e) => { e.preventDefault(); zona.classList.add('over'); }));
            ['dragleave', 'drop'].forEach((ev) => zona.addEventListener(ev, (e) => { e.preventDefault(); zona.classList.remove('over'); }));
            zona.addEventListener('drop', (e) => agregar(e.dataTransfer.files));

            // Imágenes ya cargadas: marcar/desmarcar para quitar al guardar.
            document.querySelectorAll('[data-quitar-existente]').forEach((btn) => btn.addEventListener('click', () => {
                const foto = btn.closest('.lote-foto');
                const check = foto.querySelector('input[type=checkbox]');
                check.checked = !check.checked;
                foto.classList.toggle('marcada', check.checked);
            }));
        })();
    </script>
@endpush
