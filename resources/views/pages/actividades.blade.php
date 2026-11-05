@extends('layouts.app')

@section('title', 'Red de Integridad - Actividades')

@section('meta_description', 'Próximas actividades y eventos pasados de la Red de Integridad Lambayeque.')

@push('styles')
    @vite('resources/css/pages/style-actividades.css')
@endpush

@section('content')
    <div class="container" style="padding-top: 50px;">
        <div class="section-header">
            <h2 class="actividades-title">
                ACTIVIDADES
            </h2>
            <p>Entérate de nuestras próximas iniciativas y revisa nuestras actividades realizadas</p>
        </div>

        {{-- FILTROS --}}
        <div class="filters-section">
            <div class="category-filters">
                <button class="filter-btn active" data-filter="all">
                    <i class="fas fa-calendar-alt"></i>
                    Todas
                </button>
                <button class="filter-btn" data-filter="actividad-nueva">
                    <i class="fas fa-star"></i>
                    Nuevas
                </button>
                <button class="filter-btn" data-filter="actividad-pasada">
                    <i class="fas fa-history"></i>
                    Pasadas
                </button>
                <button class="filter-btn" data-filter="actividad-actual">
                    <i class="fas fa-spinner fa-spin"></i>
                    En curso
                </button>
            </div>
        </div>

        {{-- GRID DE ACTIVIDADES --}}
        <div class="actividades-grid" id="actividadesGrid">
            @foreach($actividades as $actividad)
                @php
                    $filterClass = '';
                    if($actividad->status_class == 'status-new') $filterClass = 'actividad-nueva';
                    elseif($actividad->status_class == 'status-past') $filterClass = 'actividad-pasada';
                    else $filterClass = 'actividad-actual';
                @endphp
                <div class="actividad-card" data-status="{{ $filterClass }}">
                    <div class="actividad-flyer" onclick="abrirFlyer('{{ asset($actividad->image_path) }}', '{{ $actividad->title }}')"
                     style="cursor: pointer;" title="Click para ampliar">
                    <img src="{{ asset($actividad->image_path) }}" alt="{{ $actividad->title ?? 'Actividad' }}" loading="lazy">
                    <div class="actividad-overlay">
                        <span class="status-badge {{ $actividad->status_class }}">
                            {{ $actividad->status_text }}
                        </span>
                    </div>
                </div>
                    <div class="actividad-content">
                        <div class="actividad-meta">
                            <i class="far fa-calendar-alt"></i>
                            <span>{{ $actividad->activity_date->format('d M, Y') }}</span>
                        </div>
                        @if($actividad->title)
                            <h3 class="actividad-title">{{ $actividad->title }}</h3>
                        @endif
                        <p class="actividad-description">
                            {{ $actividad->description }}
                        </p>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Paginación --}}
        @if($actividades->hasPages())
            {{ $actividades->links('pagination::publications-like') }}
        @endif

        {{-- No Resultados --}}
        <div id="noResults" class="no-results" style="display: none;">
            <i class="fas fa-search"></i>
            <h3>No se encontraron actividades</h3>
            <p>Vuelve a revisar pronto para nuevas actualizaciones</p>
        </div>

    {{-- MODAL FLYER --}}
    <div id="flyerModal" class="image-modal">
        <div class="image-modal-content">
            <span class="image-close" onclick="cerrarFlyer()">&times;</span>
            <div class="image-container">
                <img id="flyerModalImg" src="" alt="">
                <div class="image-caption">
                    <h3 id="flyerModalTitle"></h3>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    @vite('resources/js/pages/actividades.js')
@endpush
