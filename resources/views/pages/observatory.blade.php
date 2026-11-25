@extends('layouts.app')

@section('title', 'Red de Integridad - Observatorio')

@section('meta_description', 'Observatorio de la Red de Integridad Lambayeque: información, estadísticas y recursos para el seguimiento a la agenda de buen gobierno, integridad y lucha contra la corrupción.')

@push('styles')
    @vite('resources/css/pages/style-observatory.css')
@endpush

@section('content')
    <div class="observatorio-container">
        <!-- Header -->
        <div class="observatorio-header">
            <h1><i class="fas fa-chart-line"></i> OBSERVATORIO</h1>
            <p class="subtitle">
                Información y estadísticas para el seguimiento a la agenda de buen gobierno, integridad,
                transparencia y lucha contra la corrupción
            </p>
            <a href="{{ route('declaraciones') }}" class="btn btn-secondary observatorio-declaraciones">Declaraciones de intereses y mapa de obras</a>
        </div>

        <!-- Filtros -->
        <div class="filters-section">
            <div class="search-box">
                <i class="fas fa-search"></i>
                <input type="text" id="searchInput" placeholder="Buscar enlaces, instituciones...">
                <button class="search-clear" id="clearSearch" style="display: none;">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <line x1="18" y1="6" x2="6" y2="18"></line>
                        <line x1="6" y1="6" x2="18" y2="18"></line>
                    </svg>
                </button>
            </div>
            <div class="category-filters">
                <button class="filter-btn active" data-filter="all">
                    Todos
                    <span class="filter-count" id="count-all">10</span>
                </button>
                <button class="filter-btn" data-filter="estadisticas">
                    <i class="fas fa-chart-bar"></i> Estadísticas
                    <span class="filter-count" id="count-estadisticas">1</span>
                </button>
                <button class="filter-btn" data-filter="fiscalizacion">
                    <i class="fas fa-search"></i> Fiscalización
                    <span class="filter-count" id="count-fiscalizacion">2</span>
                </button>
                <button class="filter-btn" data-filter="legal">
                    <i class="fas fa-gavel"></i> Marco Legal
                    <span class="filter-count" id="count-legal">2</span>
                </button>
                <button class="filter-btn" data-filter="instituciones">
                    <i class="fas fa-landmark"></i> Instituciones
                    <span class="filter-count" id="count-instituciones">2</span>
                </button>
                <button class="filter-btn" data-filter="denuncias">
                    <i class="fas fa-exclamation-circle"></i> Denuncias
                    <span class="filter-count" id="count-denuncias">1</span>
                </button>
                <button class="filter-btn" data-filter="sociedad-civil">
                    <i class="fas fa-users"></i> Sociedad Civil
                    <span class="filter-count" id="count-sociedad-civil">1</span>
                </button>
                <button class="filter-btn" data-filter="regional">
                    <i class="fas fa-map-marker-alt"></i> Regional
                    <span class="filter-count" id="count-regional">1</span>
                </button>
            </div>
        </div>

        {{-- Grid de Tarjetas --}}
        <div class="cards-grid" id="cardsGrid">
            @foreach($observatorios as $obs)
                <div class="card" data-category="{{ $obs->tipo }}">
                    <div class="card-imagen">
                        <img src="{{ asset('observatorio_Img/' . $obs->imagen) }}" alt="{{ $obs->titulo }}">
                        <div class="card-icon">
                            <i class="fas {{ $obs->tipo_icono }}"></i>
                        </div>
                    </div>
                    <div class="card-contenido">
                        <div class="card-header">
                            <h3>{{ $obs->titulo }}</h3>
                            <p>{{ $obs->descripcion }}</p>
                        </div>
                        <div class="card-link">
                            <a href="{{ $obs->url }}" target="_blank">
                                <i class="fas fa-external-link-alt"></i> Acceder
                            </a>
                        </div>
                    </div>
                    <span class="card-tag">{{ $obs->tipo_nombre }}</span>
                </div>
            @endforeach
        </div>

        <!-- Contador de resultados -->
        {{-- <div class="results-counter">
            <span id="resultsCount">0</span> recursos encontrados
        </div> --}}

        <!-- Paginación -->
        @if($observatorios->hasPages())
            {{ $observatorios->links('pagination::publications-like') }}
        @endif

        <!-- Mensaje de no resultados -->
        <div class="no-results" id="noResults" style="display: none;">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="11" cy="11" r="8"></circle>
                <path d="m21 21-4.35-4.35"></path>
            </svg>
            <h3>No se encontraron recursos</h3>
            <p>Intenta con otros términos de búsqueda o selecciona otra categoría</p>
        </div>
    </div>
@endsection

@push('scripts')
    @vite('resources/js/pages/observatory.js')
@endpush
