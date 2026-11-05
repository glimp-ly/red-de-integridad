@extends('layouts.app')

@section('title', 'Red de Integridad - Publicaciones')

@section('meta_description', 'Repositorio de documentos, boletines, informes, reportes y videos de la Red de Integridad Lambayeque sobre transparencia, veeduría ciudadana y lucha contra la corrupción.')

@push('styles')
    @vite('resources/css/pages/style-publications.css')
@endpush

@section('content')
    <div class="section-header">
        <h2 class="publicaciones-title">
            PUBLICACIONES
        </h2>
        <p>Repositorio de documentos, guías, reportes y multimedia de la Red de Integridad</p>
    </div>

    {{-- BÚSQUEDA --}}
    <div class="search-box">
        <input type="text" id="searchInput" class="search-input" placeholder="Buscar documentos, publicaciones...">
        <div class="search-icon">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
            </svg>
        </div>
        <button class="search-clear" id="clearSearch" style="display: none;">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M6 18L18 6M6 6l12 12">
                </path>
            </svg>
        </button>
    </div>

    {{-- FILTROS --}}
    <div class="filters-section">
        <div class="category-filters">
            <button class="filter-btn active" data-filter="all">
                <i class="fas fa-layer-group"></i>
                Todos
                <span class="filter-count">18</span>
            </button>
            <button class="filter-btn" data-filter="PDF">
                <i class="fas fa-file-pdf"></i>
                Boletín
                <span class="filter-count">1</span>
            </button>
            <button class="filter-btn" data-filter="Imagen">
                <i class="fas fa-image"></i>
                Imagen
                <span class="filter-count">2</span>
            </button>
            <button class="filter-btn" data-filter="Video">
                <i class="fas fa-video"></i>
                Video
                <span class="filter-count">5</span>
            </button>
            <button class="filter-btn" data-filter="Informe">
                <i class="fas fa-file-alt"></i>
                Informe
                <span class="filter-count">1</span>
            </button>
            <button class="filter-btn" data-filter="Reporte">
                <i class="fas fa-chart-bar"></i>
                Reportes
                <span class="filter-count">9</span>
            </button>
        </div>
    </div>

    {{-- GRID DE DOCUMENTOS --}}
    <div class="documents-grid" id="documentsGrid">

        {{-- PUBLICACIONES DE BD --}}
        @foreach($publications as $pub)
            <div class="document-card" data-type="{{ $pub->type }}">
                <div class="document-image" 
                     @if($pub->type === 'Imagen')
                        onclick="abrirImagen('{{ Storage::url($pub->file_path) }}', '{{ $pub->title }}')"
                        style="cursor: pointer;"
                        title="Click para ampliar"
                     @else
                        onclick="window.open('{{ Storage::url($pub->file_path) }}', '_blank')"
                        style="cursor: pointer;"
                        title="Click para abrir"
                     @endif
                >
                    {{-- Si es imagen, mostrarla. Si es PDF, intentar mostrar miniatura o icono --}}
                    @if($pub->type === 'Imagen')
                        <img src="{{ Storage::url($pub->file_path) }}" alt="{{ $pub->title }}">
                        <div class="document-overlay">
                            <div class="document-type">{{ $pub->type }}</div>
                        </div>
                    @else
                        {{-- Para PDFs y otros --}}
                        <div class="pdf-thumbnail-container" id="pdfThumb_{{ $pub->id }}" data-url="{{ Storage::url($pub->file_path) }}"></div>
                        <div class="document-overlay">
                            <div class="document-type">{{ $pub->type }}</div>
                        </div>
                    @endif
                </div>
                <div class="document-content">
                    <h3 class="document-title">{{ $pub->title }}</h3>
                    <p class="document-description">
                        {{ $pub->description }}
                    </p>
                    <div class="document-footer">
                        <div class="document-meta">
                            <span class="document-date">{{ $pub->published_at ? $pub->published_at->format('d M Y') : '' }}</span>
                            <span class="document-size">{{ $pub->file_size }}</span>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach

        {{-- VIDEOS DE YOUTUBE --}}
        @foreach($videos as $video)
            <div class="document-card" data-type="Video">
                <div class="document-image video-thumbnail"
                     onclick="abrirVideo('https://www.youtube.com/embed/{{ $video['videoId'] }}')"
                     style="cursor: pointer;"
                     title="Click para reproducir">
                    <img src="{{ $video['thumb'] }}" alt="{{ $video['title'] }}"
                         onerror="this.src='https://img.youtube.com/vi/{{ $video['videoId'] }}/hqdefault.jpg'">
                    <div class="video-play-overlay">
                        <div class="play-button">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <polygon points="5 3 19 12 5 21 5 3"></polygon>
                            </svg>
                        </div>
                    </div>
                    <div class="document-overlay">
                        <div class="document-type">Video</div>
                    </div>
                </div>
                <div class="document-content">
                    <h3 class="document-title">{{ $video['title'] }}</h3>
                    <p class="document-description">
                        Publicado el {{ $video['published']->format('d M Y') }}
                    </p>
                    <div class="document-footer">
                        <div class="document-meta">
                            <span class="document-date">{{ $video['published']->year }}</span>
                            <span class="document-size">YouTube</span>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach

    </div> {{-- /documents-grid --}}

    {{-- MODAL IMAGEN (uno para todas) --}}
    <div id="imageModal" class="image-modal">
        <div class="image-modal-content">
            <span class="image-close" onclick="cerrarImagen()">&times;</span>
            <div class="image-container">
                <img id="imageModalImg" src="" alt="">
                <div class="image-caption">
                    <h3 id="imageModalTitle"></h3>
                </div>
            </div>
        </div>
    </div>

    {{-- MODAL VIDEO (uno para todos los videos) --}}
    <div id="videoModal" class="video-modal">
        <div class="video-modal-content">
            <span class="video-close" onclick="cerrarVideo()">&times;</span>
            <div class="video-container">
                <iframe id="videoFrame" width="560" height="315" frameborder="0"
                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                        allowfullscreen></iframe>
            </div>
        </div>
    </div>

    {{-- PAGINACIÓN --}}
    <div class="pagination-container" id="paginationContainer">
        <div class="pagination">
            <button class="pagination-btn pagination-prev" id="prevBtn" disabled aria-label="Página anterior">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <polyline points="15 18 9 12 15 6"></polyline>
                </svg>
                <span>Anterior</span>
            </button>

            <div class="pagination-numbers" id="paginationNumbers">
                {{-- El JS reemplaza este contenido --}}
                <button class="pagination-number active" data-page="1">1</button>
            </div>

            <button class="pagination-btn pagination-next" id="nextBtn" aria-label="Página siguiente">
                <span>Siguiente</span>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <polyline points="9 18 15 12 9 6"></polyline>
                </svg>
            </button>
        </div>

        <div class="pagination-info">
            <span>Mostrando <strong id="showingFrom">1</strong> - <strong id="showingTo">18</strong> de
                <strong id="totalItems">18</strong> documentos</span>
        </div>
    </div>

    <div class="no-results" id="noResults" style="display: none;">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <circle cx="11" cy="11" r="8"></circle>
            <path d="m21 21-4.35-4.35"></path>
        </svg>
        <h3>No se encontraron documentos</h3>
        <p>Intenta con otros términos de búsqueda o filtros</p>
    </div>
@endsection

@push('scripts')
    {{-- PDF.js - Carga diferida para no bloquear renderizado --}}
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.4.120/pdf.min.js" defer></script>

    {{-- Tus scripts --}}
    @vite('resources/js/pages/publications.js')

    @vite('resources/js/pages/main.js')
@endpush
