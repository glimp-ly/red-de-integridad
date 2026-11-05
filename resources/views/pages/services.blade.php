@extends('layouts.app')

@section('title', 'Red de Integridad - Servicios')

@section('meta_description', 'Descubre los 15 Estándares de Integridad que guían la veeduría multiactor en proyectos de inversión pública en Lambayeque. Metodología internacional para reducir riesgos de corrupción.')

@push('styles')
    @vite('resources/css/pages/style-services.css')
    @vite('resources/css/partials/style-servicesModal.css')
@endpush

@section('content')
    <!-- Hero / Encabezado -->
        <section class="hero-que-hacemos">
            <img src="{{ asset('images/corrupcion_2.webp') }}" alt="Imagen de fondo Red de Integridad" class="hero-que-hacemos-bg">
            <div class="hero-que-hacemos-inner">
                <h1 class="hero-que-hacemos-title" id="heroTitle">¿QUÉ HACEMOS?</h1>
                <p class="hero-que-hacemos-subtitle" id="heroSubtitle">Los 15 Estándares de Integridad son principios
                    fundamentales que guían la veeduría multiactor en proyectos de inversión pública.</p>
            </div>
        </section>
        <!-- Search and Filters -->
        <div class="search-filters-wrapper">
            <div class="search-box">
                <svg class="search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="11" cy="11" r="8"></circle>
                    <path d="m21 21-4.35-4.35"></path>
                </svg>
                <input type="text" id="searchInput" placeholder="Buscar estándar por nombre o contenido..."
                    class="search-input">
                <button class="search-clear" id="clearSearch" style="display: none;">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <line x1="18" y1="6" x2="6" y2="18"></line>
                        <line x1="6" y1="6" x2="18" y2="18"></line>
                    </svg>
                </button>
            </div>

            <div class="filters-container">
                <span class="filter-label">Filtrar por fase:</span>
                <div class="filter-buttons">
                    <button class="filter-btn active" data-filter="todos">
                        Todos
                        <span class="filter-count">15</span>
                    </button>
                    <button class="filter-btn" data-filter="preparatorios">
                        Actos preparatorios
                        <span class="filter-count">5</span>
                    </button>
                    <button class="filter-btn" data-filter="seleccion">
                        Proceso de selección
                        <span class="filter-count">4</span>
                    </button>
                    <button class="filter-btn" data-filter="ejecucion">
                        Ejecución contractual
                        <span class="filter-count">6</span>
                    </button>
                </div>
            </div>
        </div>

        <div class="standards-grid" id="standardsGrid">
            <div class="standard-card" data-standard="1" data-phase="preparatorios">
                <div class="standard-header">
                    <div class="standard-number">1</div>
                    <div class="standard-title">Participación Multiactor</div>
                </div>
                <div class="standard-content">
                    <div class="standard-detail">
                        <h4>Riesgos</h4>
                        <p>Falta de inclusión de actores relevantes en la toma de decisiones</p>
                    </div>
                    <div class="standard-detail">
                        <h4>Indicadores</h4>
                        <p>Número de actores participantes, frecuencia de reuniones, representatividad</p>
                    </div>
                    <div class="standard-detail">
                        <h4>Acciones para Veedores</h4>
                        <p>Establecer espacios de participación, documentar decisiones, garantizar transparencia</p>
                    </div>
                </div>
            </div>

            <div class="standard-card" data-standard="2" data-phase="preparatorios">
                <div class="standard-header">
                    <div class="standard-number">2</div>
                    <div class="standard-title">Transparencia en Procesos</div>
                </div>
                <div class="standard-content">
                    <div class="standard-detail">
                        <h4>Riesgos</h4>
                        <p>Información no accesible o incompleta sobre procesos de inversión</p>
                    </div>
                    <div class="standard-detail">
                        <h4>Indicadores</h4>
                        <p>Disponibilidad de información pública, acceso a documentos, claridad de procesos</p>
                    </div>
                    <div class="standard-detail">
                        <h4>Acciones para Veedores</h4>
                        <p>Publicar información, crear portales de transparencia, capacitar en acceso a información</p>
                    </div>
                </div>
            </div>

            <div class="standard-card" data-standard="3" data-phase="preparatorios">
                <div class="standard-header">
                    <div class="standard-number">3</div>
                    <div class="standard-title">Rendición de Cuentas</div>
                </div>
                <div class="standard-content">
                    <div class="standard-detail">
                        <h4>Riesgos</h4>
                        <p>Falta de responsabilidad en la ejecución de proyectos</p>
                    </div>
                    <div class="standard-detail">
                        <h4>Indicadores</h4>
                        <p>Reportes de avance, auditorías realizadas, respuesta a denuncias</p>
                    </div>
                    <div class="standard-detail">
                        <h4>Acciones para Veedores</h4>
                        <p>Establecer mecanismos de reporte, realizar auditorías periódicas, crear canales de denuncia
                        </p>
                    </div>
                </div>
            </div>

            <div class="standard-card" data-standard="4" data-phase="preparatorios">
                <div class="standard-header">
                    <div class="standard-number">4</div>
                    <div class="standard-title">Gestión de Conflictos de Interés</div>
                </div>
                <div class="standard-content">
                    <div class="standard-detail">
                        <h4>Riesgos</h4>
                        <p>Decisiones sesgadas por intereses particulares</p>
                    </div>
                    <div class="standard-detail">
                        <h4>Indicadores</h4>
                        <p>Declaraciones de interés, conflictos identificados, resoluciones documentadas</p>
                    </div>
                    <div class="standard-detail">
                        <h4>Acciones para Veedores</h4>
                        <p>Implementar políticas de conflicto de interés, capacitar funcionarios, documentar decisiones
                        </p>
                    </div>
                </div>
            </div>

            <div class="standard-card" data-standard="5" data-phase="preparatorios">
                <div class="standard-header">
                    <div class="standard-number">5</div>
                    <div class="standard-title">Selección Transparente de Contratistas</div>
                </div>
                <div class="standard-content">
                    <div class="standard-detail">
                        <h4>Riesgos</h4>
                        <p>Favoritismo en la selección de proveedores</p>
                    </div>
                    <div class="standard-detail">
                        <h4>Indicadores</h4>
                        <p>Procesos de selección documentados, criterios claros, participantes registrados</p>
                    </div>
                    <div class="standard-detail">
                        <h4>Acciones para Veedores</h4>
                        <p>Publicar convocatorias, establecer criterios objetivos, documentar evaluaciones</p>
                    </div>
                </div>
            </div>

            <div class="standard-card" data-standard="6" data-phase="seleccion">
                <div class="standard-header">
                    <div class="standard-number">6</div>
                    <div class="standard-title">Gestión de Presupuesto</div>
                </div>
                <div class="standard-content">
                    <div class="standard-detail">
                        <h4>Riesgos</h4>
                        <p>Desviación de recursos, gastos no justificados</p>
                    </div>
                    <div class="standard-detail">
                        <h4>Indicadores</h4>
                        <p>Presupuesto ejecutado vs. planificado, justificación de gastos, auditorías</p>
                    </div>
                    <div class="standard-detail">
                        <h4>Acciones para Veedores</h4>
                        <p>Establecer presupuestos detallados, realizar seguimiento, auditar gastos</p>
                    </div>
                </div>
            </div>

            <div class="standard-card" data-standard="7" data-phase="seleccion">
                <div class="standard-header">
                    <div class="standard-number">7</div>
                    <div class="standard-title">Monitoreo de Ejecución</div>
                </div>
                <div class="standard-content">
                    <div class="standard-detail">
                        <h4>Riesgos</h4>
                        <p>Proyectos no ejecutados según lo planificado</p>
                    </div>
                    <div class="standard-detail">
                        <h4>Indicadores</h4>
                        <p>Avance físico, cumplimiento de cronograma, calidad de obra</p>
                    </div>
                    <div class="standard-detail">
                        <h4>Acciones para Veedores</h4>
                        <p>Establecer indicadores, realizar inspecciones, documentar avances</p>
                    </div>
                </div>
            </div>

            <div class="standard-card" data-standard="8" data-phase="seleccion">
                <div class="standard-header">
                    <div class="standard-number">8</div>
                    <div class="standard-title">Gestión de Riesgos</div>
                </div>
                <div class="standard-content">
                    <div class="standard-detail">
                        <h4>Riesgos</h4>
                        <p>Identificación tardía de problemas en proyectos</p>
                    </div>
                    <div class="standard-detail">
                        <h4>Indicadores</h4>
                        <p>Riesgos identificados, planes de mitigación, seguimiento de riesgos</p>
                    </div>
                    <div class="standard-detail">
                        <h4>Acciones para Veedores</h4>
                        <p>Realizar análisis de riesgos, crear planes de contingencia, monitorear riesgos</p>
                    </div>
                </div>
            </div>

            <div class="standard-card" data-standard="9" data-phase="seleccion">
                <div class="standard-header">
                    <div class="standard-number">9</div>
                    <div class="standard-title">Protección de Denunciantes</div>
                </div>
                <div class="standard-content">
                    <div class="standard-detail">
                        <h4>Riesgos</h4>
                        <p>Represalias contra personas que denuncian irregularidades</p>
                    </div>
                    <div class="standard-detail">
                        <h4>Indicadores</h4>
                        <p>Denuncias recibidas, protección implementada, seguimiento de casos</p>
                    </div>
                    <div class="standard-detail">
                        <h4>Acciones para Veedores</h4>
                        <p>Crear canales seguros de denuncia, proteger identidad, investigar denuncias</p>
                    </div>
                </div>
            </div>

            <div class="standard-card" data-standard="10" data-phase="ejecucion">
                <div class="standard-header">
                    <div class="standard-number">10</div>
                    <div class="standard-title">Capacitación en Integridad</div>
                </div>
                <div class="standard-content">
                    <div class="standard-detail">
                        <h4>Riesgos</h4>
                        <p>Falta de conocimiento sobre estándares de integridad</p>
                    </div>
                    <div class="standard-detail">
                        <h4>Indicadores</h4>
                        <p>Personal capacitado, cobertura de capacitación, evaluación de conocimiento</p>
                    </div>
                    <div class="standard-detail">
                        <h4>Acciones para Veedores</h4>
                        <p>Diseñar programas de capacitación, capacitar regularmente, evaluar aprendizaje</p>
                    </div>
                </div>
            </div>

            <div class="standard-card" data-standard="11" data-phase="ejecucion">
                <div class="standard-header">
                    <div class="standard-number">11</div>
                    <div class="standard-title">Gestión de Información</div>
                </div>
                <div class="standard-content">
                    <div class="standard-detail">
                        <h4>Riesgos</h4>
                        <p>Pérdida o manipulación de información importante</p>
                    </div>
                    <div class="standard-detail">
                        <h4>Indicadores</h4>
                        <p>Sistemas de información implementados, acceso controlado, respaldos realizados</p>
                    </div>
                    <div class="standard-detail">
                        <h4>Acciones para Veedores</h4>
                        <p>Implementar sistemas seguros, controlar acceso, realizar respaldos periódicos</p>
                    </div>
                </div>
            </div>

            <div class="standard-card" data-standard="12" data-phase="ejecucion">
                <div class="standard-header">
                    <div class="standard-number">12</div>
                    <div class="standard-title">Evaluación de Impacto</div>
                </div>
                <div class="standard-content">
                    <div class="standard-detail">
                        <h4>Riesgos</h4>
                        <p>Proyectos que no generan impacto esperado</p>
                    </div>
                    <div class="standard-detail">
                        <h4>Indicadores</h4>
                        <p>Impacto medido, beneficiarios identificados, resultados documentados</p>
                    </div>
                    <div class="standard-detail">
                        <h4>Acciones para Veedores</h4>
                        <p>Establecer línea base, medir impacto, documentar resultados</p>
                    </div>
                </div>
            </div>

            <div class="standard-card" data-standard="13" data-phase="ejecucion">
                <div class="standard-header">
                    <div class="standard-number">13</div>
                    <div class="standard-title">Sostenibilidad</div>
                </div>
                <div class="standard-content">
                    <div class="standard-detail">
                        <h4>Riesgos</h4>
                        <p>Proyectos que no se mantienen en el tiempo</p>
                    </div>
                    <div class="standard-detail">
                        <h4>Indicadores</h4>
                        <p>Capacidad de mantenimiento, recursos asignados, planes de sostenibilidad</p>
                    </div>
                    <div class="standard-detail">
                        <h4>Acciones para Veedores</h4>
                        <p>Planificar sostenibilidad, asignar recursos, capacitar en mantenimiento</p>
                    </div>
                </div>
            </div>

            <div class="standard-card" data-standard="14" data-phase="ejecucion">
                <div class="standard-header">
                    <div class="standard-number">14</div>
                    <div class="standard-title">Equidad y Acceso</div>
                </div>
                <div class="standard-content">
                    <div class="standard-detail">
                        <h4>Riesgos</h4>
                        <p>Beneficios no llegan a poblaciones vulnerables</p>
                    </div>
                    <div class="standard-detail">
                        <h4>Indicadores</h4>
                        <p>Cobertura en poblaciones vulnerables, acceso equitativo, participación inclusiva</p>
                    </div>
                    <div class="standard-detail">
                        <h4>Acciones para Veedores</h4>
                        <p>Diseñar acciones inclusivas, monitorear cobertura, garantizar participación</p>
                    </div>
                </div>
            </div>

            <div class="standard-card" data-standard="15" data-phase="ejecucion">
                <div class="standard-header">
                    <div class="standard-number">15</div>
                    <div class="standard-title">Mejora Continua</div>
                </div>
                <div class="standard-content">
                    <div class="standard-detail">
                        <h4>Riesgos</h4>
                        <p>Falta de aprendizaje de experiencias previas</p>
                    </div>
                    <div class="standard-detail">
                        <h4>Indicadores</h4>
                        <p>Lecciones aprendidas documentadas, mejoras implementadas, retroalimentación</p>
                    </div>
                    <div class="standard-detail">
                        <h4>Acciones para Veedores</h4>
                        <p>Documentar lecciones, implementar mejoras, crear ciclos de retroalimentación</p>
                    </div>
                </div>
            </div>
        </div>
    
        <!-- Modal Container -->
    <div id="modalContainer" class="modal-container">
        <div class="modal-overlay" id="modalOverlay"></div>
        <div class="modal" id="modal">
            <button class="modal-close" id="modalClose" aria-label="Cerrar">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>

            <div class="modal-content-new" id="modalContentNew">
                <!-- Banda superior -->
                <!-- En la sección del modal header, cambia esto: -->
                <div class="modal-header-new">
                    <span class="estandar-integridad-label">

                    </span>
                    <div class="modal-number-new"></div>
                    <h2 class="modal-title-new"></h2>
                </div>

                <!-- Cuerpo: layout como la segunda imagen -->
                <div class="modal-body-grid">
                    <!-- Sección superior: Estándar + Riesgo lado a lado -->
                    <section class="top-section">
                        <article class="section-new" data-kind="estandar">
                            <h3 class="section-title-new">ESTÁNDAR</h3>
                            <p class="section-text"></p>
                        </article>

                        <article class="section-new" data-kind="riesgo">
                            <h3 class="section-title-new">RIESGO</h3>
                            <p class="section-text"></p>
                        </article>
                    </section>

                    <!-- Sección media: Indicadores + Ilustración -->
                    <section class="middle-section">
                        <div class="indicadores-col">
                            <article class="indicador-section-new">
                                <h3 class="indicador-title-new">INDICADOR DEL ESTÁNDAR DE INTEGRIDAD</h3>
                                <div class="indicadores-list">
                                    <!-- aquí se inyectan los indicadores -->
                                </div>
                            </article>
                        </div>

                        <aside class="illustration-col">
                            <div class="illustration-wrap">
                                <img id="modalIllustration" src="" alt="Ilustración Estándar" />
                                <div id="bubbleBox" class="speech-bubble"></div>
                            </div>
                        </aside>
                    </section>

                    <!-- Sección inferior: Medios de verificación -->
                    <section class="bottom-section">
                        <div class="verificacion-section-new">
                            <h3 class="verificacion-title-new">MEDIO DE VERIFICACIÓN</h3>
                            <div class="verificacion-grid">
                                <!-- aquí se inyectan los medios de verificación -->
                            </div>
                        </div>
                    </section>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    @vite('resources/js/pages/services.js')
    @vite('resources/js/pages/main.js')
@endpush

