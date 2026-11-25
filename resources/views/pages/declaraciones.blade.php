@extends('layouts.app')

@section('title', 'Declaraciones de intereses | Red de Integridad Lambayeque')
@section('meta_description', 'Consulta las declaraciones juradas de intereses publicadas y explora proyectos de inversión en Lambayeque.')

@push('styles')
    <link rel="stylesheet" href="{{ asset('integridad/leaflet.css') }}">
    @vite('resources/css/pages/style-declaraciones.css')
@endpush

@section('content')
    <div class="dji-page" data-dji-api="{{ route('api.declaraciones', [], false) }}">
        <header class="dji-hero">
            <div>
                <p class="dji-eyebrow">Observatorio · Lambayeque</p>
                <h1>Declaraciones juradas<br> de intereses</h1>
                <p>Consulta las declaraciones públicas de autoridades y servidores de Lambayeque y explora la ubicación de obras en la región.</p>
            </div>
            <div class="dji-hero-art" aria-hidden="true"><span><i class="fa-solid fa-shield-halved"></i></span></div>
        </header>

        <div class="dji-grid">
            <section class="dji-panel" aria-labelledby="dji-lookup-heading">
                <div class="dji-panel-heading">
                    <span class="dji-icon"><i class="fa-solid fa-file-lines" aria-hidden="true"></i></span>
                    <div><h2 id="dji-lookup-heading">Buscar declaraciones</h2><p>Elige una entidad y filtra por año o declarante.</p></div>
                </div>
                <form id="dji-form" class="dji-form" role="search" aria-label="Declaraciones juradas">
                    <div class="dji-search-row">
                        <label for="dji-query" class="dji-field">
                            Buscar por nombre, cargo o código
                            <input id="dji-query" name="q" type="search" maxlength="120" placeholder="Ej. Ana Pérez">
                        </label>
                        <button type="submit" class="dji-button">Buscar</button>
                    </div>
                    <div class="dji-filter-row">
                        <label for="dji-entity" class="dji-field">Entidad pública
                            <select id="dji-entity" name="entidad">
                                @foreach (config('declaraciones.entidades') as $entidad)
                                    <option value="{{ $entidad }}">{{ mb_convert_case($entidad, MB_CASE_TITLE, 'UTF-8') }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label for="dji-year" class="dji-field">Año de presentación
                            <select id="dji-year" name="anio">
                                <option value="">Todos los años</option>
                                @for ($anio = min((int) now()->format('Y'), 2100); $anio >= 2018; $anio--)
                                    <option value="{{ $anio }}">{{ $anio }}</option>
                                @endfor
                            </select>
                        </label>
                    </div>
                </form>

                <p class="dji-results-label" id="dji-status" role="status">Cargando declaraciones…</p>
                <ul class="dji-results" id="dji-results" aria-label="Declaraciones encontradas"></ul>
                <div class="dji-pagination" id="dji-pagination" hidden>
                    <button type="button" class="dji-button dji-button-secondary" id="dji-previous">Anterior</button>
                    <span id="dji-page-label"></span>
                    <button type="button" class="dji-button dji-button-secondary" id="dji-next">Siguiente</button>
                </div>
                <p class="dji-source">
                    <a href="{{ config('declaraciones.catalogo') }}" target="_blank" rel="noopener noreferrer">Datos abiertos de la Contraloría</a>
                    <span id="dji-source-date"></span>
                </p>
                <noscript><p class="dji-source">Activa JavaScript para usar la consulta de declaraciones y el mapa.</p></noscript>
            </section>

            <section class="dji-panel" aria-labelledby="dji-map-heading">
                <div class="dji-panel-heading">
                    <span class="dji-icon"><i class="fa-solid fa-map-location-dot" aria-hidden="true"></i></span>
                    <div><h2 id="dji-map-heading">Mapa de obras</h2><p>Proyectos con ubicación documentada en Lambayeque.</p></div>
                </div>
                <div class="dji-form">
                    <label for="dji-project-query" class="dji-field">Buscar por obra, CUI o localidad
                        <input id="dji-project-query" type="search" placeholder="Ej. Puente La Zaranda">
                    </label>
                    <p id="dji-map-status" class="dji-map-status" role="status"></p>
                    <ul id="dji-projects" class="dji-projects" aria-label="Obras encontradas"></ul>
                </div>
                <div id="dji-map" class="dji-map" role="region" aria-label="Mapa interactivo de obras de Lambayeque"></div>
                <div id="dji-project-detail" class="dji-project-detail" aria-live="polite" hidden></div>
                <p class="dji-source">Selección de obras con coordenadas verificadas. <a href="https://www.gob.pe/institucion/contraloria/pages/10795-conocer-el-estado-de-las-obras-publicas-en-todo-el-peru-infobras" target="_blank" rel="noopener noreferrer">Consultar Infobras</a></p>
            </section>
        </div>

        <dialog id="dji-detail" class="dji-dialog" aria-labelledby="dji-detail-name">
            <form method="dialog">
                <button class="dji-dialog-close" aria-label="Cerrar ficha" autofocus>×</button>
            </form>
            <p class="dji-detail-kicker">Declaración jurada de intereses</p>
            <h2 id="dji-detail-name"></h2>
            <dl id="dji-detail-fields"></dl>
            <a class="dji-button dji-button-secondary" href="https://appdji.contraloria.gob.pe/djic/" target="_blank" rel="noopener noreferrer">Consultar en el SIDJI</a>
        </dialog>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('integridad/leaflet.js') }}" defer></script>
    @vite('resources/js/pages/declaraciones.js')
@endpush
