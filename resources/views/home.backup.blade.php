@extends('layouts.app')

@section('title', 'Red de Integridad Lambayeque | Transparencia y Participación Ciudadana')

@section('meta_description', 'Red de Integridad Lambayeque - Plataforma multiactor para la transparencia en obras públicas. 22 obras monitoreadas, S/. 147M supervisados, 55 estándares verificados. Únete a promover la integridad en Lambayeque.')

@push('styles')
    {{-- Preload imagen LCP para renderizado más rápido --}}
    <link rel="preload" as="image" href="{{ asset('images/Carrusel01.webp') }}" fetchpriority="high">
    @vite('resources/css/pages/style-home.css')
    @vite('resources/css/partials/style-carruseles.css')
    @vite('resources/css/partials/style-navar.css')
@endpush

@section('content')
    {{-- Buscador de Obras Públicas - INFOBRAS --}}
    @include('partials.buscador-infobras')

    <!-- Hero Section -->
    <section class="hero" id="hero">
        <div class="hero-carousel" aria-hidden="true">
            <div class="carousel-slide is-active" style="background-image: url('{{ asset('images/Carrusel01.webp') }}')"></div>
            <div class="carousel-slide" style="background-image: url('{{ asset('images/Carrusel02.webp') }}')"></div>
            <div class="carousel-slide" style="background-image: url('{{ asset('images/Carrusel03.webp') }}')"></div>
        </div>

        <div class="hero-inner">
            <div class="hero-content">
                <h1 class="hero-title">Un esfuerzo multiactor para la transparencia en las obras públicas</h1>
                <p class="hero-subtitle">Espacio de colaboración de organizaciones sociales, públicas y privadas
                    comprometidas con la transparencia, el gobierno abierto y la rendición de cuentas en obras
                    públicos en Lambayeque.</p>
                <div class="hero-buttons">
                    <a href="#impacto" class="btn btn-hero-primary">Conoce Nuestro Impacto</a>
                    <a href="#metodologia" class="btn btn-secondary">Metodología: Estándares de Integridad</a>
                </div>
            </div>
        </div>

        <div class="carousel-controls">
            <button class="carousel-button" id="carouselPrev" aria-label="Imagen anterior" title="Anterior">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                    stroke-linejoin="round">
                    <polyline points="15 18 9 12 15 6"></polyline>
                </svg>
            </button>
            <button class="carousel-button" id="carouselNext" aria-label="Imagen siguiente" title="Siguiente">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                    stroke-linejoin="round">
                    <polyline points="9 18 15 12 9 6"></polyline>
                </svg>
            </button>
        </div>

        <!-- Indicadores del carrusel -->
        <div class="carousel-indicators">
            <button class="carousel-indicator active" data-slide="0" aria-label="Ir a imagen 1"></button>
            <button class="carousel-indicator" data-slide="1" aria-label="Ir a imagen 2"></button>
            <button class="carousel-indicator" data-slide="2" aria-label="Ir a imagen 3"></button>
        </div>
    </section>

    <!-- Sección de Impacto -->
    <section id="impacto" class="impact-section">
        <div class="container-impacto">
            <h2 class="section-title">Red de Integridad Lambayeque</h2>
            <div class="impact-intro-wrapper">
                <div class="impact-intro-text">
                    <p class="section-intro">
                        La Red de Integridad Lambayeque impulsa acciones de veeduría
                        multiactor en los procesos de contratación e inversión de obras públicas, aplicando
                        la metodología de Estándares de Integridad. Este proceso ha permitido fortalecer las
                        capacidades de sus integrantes, quienes han desarrollado diversas veedurías orientadas
                        a promover la transparencia y la rendición de cuentas en la gestión pública. A través de
                        estas
                        acciones, la Red contribuye activamente a restablecer
                        la confianza ciudadana en las instituciones públicas y en el sector privado, especialmente
                        en
                        lo relacionado con la ejecución de obras de infraestructura.
                        Asimismo, la Red de Integridad Lambayeque realiza la verificación del
                        cumplimiento de los Estándares de Integridad en las obras públicas, mediante la ejecución de
                        veedurías y visitas técnicas. El cumplimiento de estos estándares representa una disminución
                        de
                        los riesgos de corrupción y de ineficiencia en la inversión pública, promoviendo así una
                        gestión
                        más ética, eficiente y orientada al bienestar ciudadano.
                    </p>
                </div>
                <div class="impact-intro-image">
                    <img src="{{ asset('images/imagen-section-intro.svg') }}" alt="Imagen ilustrativa de impacto" width="400" height="300" loading="lazy">
                </div>
            </div>

            <div class="impact-grid">
                <div class="impact-card">
                    <div class="impact-number">22</div>
                    <div class="impact-label">Obras Públicas Monitoreadas</div>
                    <div class="impact-note">
                        Supervisadas mediante veeduría multiactor para promover la transparencia en la gestión
                        pública.
                    </div>
                </div>
                <div class="impact-card">
                    <div class="impact-number">S/. 147 M</div>
                    <div class="impact-label">Monto de Inversión</div>
                    <div class="impact-note">
                        Recursos públicos acompañados y observados para asegurar un uso eficiente y responsable.
                    </div>
                </div>
                <div class="impact-card">
                    <div class="impact-number">55</div>
                    <div class="impact-label">Estándares Verificados</div>
                    <div class="impact-note">
                        El cumplimiento de los estándares reduce los riesgos de corrupción y mejora la eficiencia en
                        la inversión.
                    </div>
                </div>
                <div class="impact-card">
                    <div class="impact-number">133,309</div>
                    <div class="impact-label">Beneficiarios Esperados</div>
                    <div class="impact-note">
                        Ciudadanas y ciudadanos beneficiados con obras públicas más transparentes y de mayor
                        calidad.
                    </div>
                </div>
            </div>
        </div>

        <p class="impact-conclusion">El resultado de estas acciones ha contribuido a restablecer la confianza de los
            ciudadanos en las entidades públicas y en el sector privado, especialmente en el proceso de contratación
            de las obras.</p>
        </div>
    </section>

    <!-- Sección de Metodología - VERSIÓN ULTRA PROFESIONAL -->
    <section id="metodologia" class="methodology-section">
        <div class="container-metodologia">
            <!-- Header con efecto de partículas -->
            <div class="methodology-header">
                <div class="title-wrapper">
                    <div class="title-decoration">
                        <div class="decoration-line"></div>
                        <div class="decoration-dot"></div>
                    </div>
                    <h2 class="section-title">Ejes Estratégicos de Acción</h2>
                    <p class="section-subtitle">Un enfoque integral para la transparencia y gobernanza en Lambayeque
                    </p>
                </div>
            </div>

            <!-- Grid de Ejes Estratégicos -->
            <div class="methodology-grid">
                <!-- Eje 1 -->
                <div class="methodology-card" data-aos="fade-up">
                    <div class="card-header">
                        <div class="card-number">01</div>
                        <div class="card-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                                <circle cx="9" cy="7" r="4"></circle>
                                <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                                <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                            </svg>
                        </div>
                    </div>
                    <h3>Veeduría Multiactor</h3>
                    <p class="card-description">
                        Sistema colaborativo de supervisión que integra diversos actores sociales en el monitoreo de
                        obras públicas con metodologías internacionales validadas.
                    </p>
                    <div class="card-features">
                        <div class="feature-item">
                            <span class="feature-dot"></span>
                            <span>Supervisión colaborativa</span>
                        </div>
                        <div class="feature-item">
                            <span class="feature-dot"></span>
                            <span>Estándares internacionales</span>
                        </div>
                        <div class="feature-item">
                            <span class="feature-dot"></span>
                            <span>Identificación de riesgos</span>
                        </div>
                        <div class="feature-item">
                            <span class="feature-dot"></span>
                            <span>Transparencia total</span>
                        </div>
                    </div>
                    <div class="card-cta" data-modal-id="eje1">
                        <span>Más información</span>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M5 12h14M12 5l7 7-7 7" />
                        </svg>
                    </div>
                </div>

                <!-- Eje 2 -->
                <div class="methodology-card" data-aos="fade-up" data-aos-delay="100">
                    <div class="card-header">
                        <div class="card-number">02</div>
                        <div class="card-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                <path d="M12 19l7-7 3 3-7 7-3-3z"></path>
                                <path d="M18 13l-1.5-7.5L2 2l3.5 14.5L13 18l5-5z"></path>
                                <path d="M2 2l7.586 7.586"></path>
                                <circle cx="11" cy="11" r="2"></circle>
                            </svg>
                        </div>
                    </div>
                    <h3>Comunidad de Aprendizaje</h3>
                    <p class="card-description">
                        Red interdisciplinaria de especialistas que comparten conocimientos y desarrollan
                        capacidades para la implementación de sistemas de integridad.
                    </p>
                    <div class="card-features">
                        <div class="feature-item">
                            <span class="feature-dot"></span>
                            <span>Red de especialistas</span>
                        </div>
                        <div class="feature-item">
                            <span class="feature-dot"></span>
                            <span>Intercambio continuo</span>
                        </div>
                        <div class="feature-item">
                            <span class="feature-dot"></span>
                            <span>Desarrollo de capacidades</span>
                        </div>
                        <div class="feature-item">
                            <span class="feature-dot"></span>
                            <span>Perspectivas multidisciplinarias</span>
                        </div>
                    </div>
                    <div class="card-cta" data-modal-id="eje2">
                        <span>Más información</span>
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M5 12h14M12 5l7 7-7 7" />
                        </svg>
                    </div>
                </div>

                <!-- Eje 3 -->
                <div class="methodology-card" data-aos="fade-up" data-aos-delay="200">
                    <div class="card-header">
                        <div class="card-number">03</div>
                        <div class="card-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                <path d="M12 20h9"></path>
                                <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path>
                            </svg>
                        </div>
                    </div>
                    <h3>Desarrollo de Capacidades</h3>
                    <p class="card-description">
                        Fortalecimiento sistemático de competencias técnicas para implementar sistemas de
                        integridad, transparencia y rendición de cuentas.
                    </p>
                    <div class="card-features">
                        <div class="feature-item">
                            <span class="feature-dot"></span>
                            <span>Capacitación especializada</span>
                        </div>
                        <div class="feature-item">
                            <span class="feature-dot"></span>
                            <span>Herramientas prácticas</span>
                        </div>
                        <div class="feature-item">
                            <span class="feature-dot"></span>
                            <span>Asesoría técnica</span>
                        </div>
                        <div class="feature-item">
                            <span class="feature-dot"></span>
                            <span>Cultura de integridad</span>
                        </div>
                    </div>
                    <div class="card-cta" data-modal-id="eje3">
                        <span>Más información</span>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M5 12h14M12 5l7 7-7 7" />
                        </svg>
                    </div>
                </div>
            </div>

            <!-- Call to Action -->
            <div class="methodology-cta">
                <div class="cta-content">
                    <h3>¿Listo para implementar estándares de integridad?</h3>
                    <p>Descarga nuestra guía completa y comienza a transformar la gestión pública en tu
                        organización.</p>
                    <a href="{{ asset('pdf/Guia-Estandares-Integridad.pdf') }}"
                        class="btn btn-primary" download="Guia-Estandares-Integridad.pdf">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                            <polyline points="7 10 12 15 17 10"></polyline>
                            <line x1="12" y1="15" x2="12" y2="3"></line>
                        </svg>
                        Descargar Guía Completa
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Modales de Información Detallada -->
    <div class="modal-overlay" id="modalOverlay">
        <!-- Modal Eje 1 - Veeduría Multiactor -->
        <div class="modal" id="modalEje1" data-phase="blue">
            <div class="modal-header">
                <div class="modal-badge">
                    <span class="badge-number">01</span>
                    <div class="badge-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                            <circle cx="9" cy="7" r="4"></circle>
                            <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                            <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                        </svg>
                    </div>
                    <h2>Veeduría Multiactor con Estándares de Integridad</h2>
                </div>
                <button class="modal-close" data-action="close-modal">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M18 6L6 18M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="modal-content">

                <div class="modal-section">
                    <h3>¿Qué es?</h3>
                    <p>La Veeduría Multiactor es un sistema colaborativo de supervisión que integra a diversos
                        actores sociales (sociedad civil, sector privado, academia y entidades públicas) en el
                        monitoreo de obras públicas, aplicando la metodología de Estándares de Integridad validada
                        internacionalmente.</p>
                </div>

                <div class="modal-section">
                    <h3>Objetivos Principales</h3>
                    <ul class="modal-list">
                        <li>Fortalecer la transparencia en la gestión de obras públicas</li>
                        <li>Identificar y mitigar riesgos de corrupción e ineficiencia</li>
                        <li>Promover la participación ciudadana informada</li>
                        <li>Garantizar el cumplimiento de estándares de calidad</li>
                        <li>Mejorar la rendición de cuentas en la inversión pública</li>
                    </ul>
                </div>

                <div class="modal-section">
                    <h3>Metodología Aplicada</h3>
                    <div class="methodology-steps">
                        <div class="step">
                            <div class="step-number">1</div>
                            <div class="step-content">
                                <h4>Selección de Obras</h4>
                                <p>Identificación de proyectos prioritarios basada en criterios de impacto social,
                                    monto de inversión y riesgo de corrupción.</p>
                            </div>
                        </div>
                        <div class="step">
                            <div class="step-number">2</div>
                            <div class="step-content">
                                <h4>Análisis de Expedientes</h4>
                                <p>Revisión exhaustiva de documentación técnica, estudios de preinversión y procesos
                                    de contratación.</p>
                            </div>
                        </div>
                        <div class="step">
                            <div class="step-number">3</div>
                            <div class="step-content">
                                <h4>Visitas de Campo</h4>
                                <p>Supervisión in situ del avance de obras, calidad de materiales y cumplimiento de
                                    especificaciones técnicas.</p>
                            </div>
                        </div>
                        <div class="step">
                            <div class="step-number">4</div>
                            <div class="step-content">
                                <h4>Informes y Recomendaciones</h4>
                                <p>Elaboración de reportes técnicos con hallazgos y propuestas de mejora para las
                                    entidades ejecutoras.</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-stats">
                    <div class="modal-stat">
                        <div class="stat-value">22</div>
                        <div class="stat-label">Obras Monitoreadas</div>
                    </div>
                    <div class="modal-stat">
                        <div class="stat-value">85%</div>
                        <div class="stat-label">Cumplimiento de Estándares</div>
                    </div>
                    <div class="modal-stat">
                        <div class="stat-value">S/. 147M</div>
                        <div class="stat-label">Inversión Supervisada</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Eje 2 - Comunidad de Aprendizaje -->
        <div class="modal" id="modalEje2" data-phase="red">
            <div class="modal-header">
                <div class="modal-badge">
                    <span class="badge-number">02</span>
                    <div class="badge-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                            <path d="M12 19l7-7 3 3-7 7-3-3z"></path>
                            <path d="M18 13l-1.5-7.5L2 2l3.5 14.5L13 18l5-5z"></path>
                            <path d="M2 2l7.586 7.586"></path>
                            <circle cx="11" cy="11" r="2"></circle>
                        </svg>
                    </div>
                    <h2>Comunidad de Aprendizaje y Defensores de Estándares</h2>
                </div>
                <button class="modal-close" data-action="close-modal">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M18 6L6 18M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="modal-content">

                <div class="modal-section">
                    <h3>¿Qué es?</h3>
                    <p>Una red interdisciplinaria de especialistas comprometidos con la integridad pública que
                        comparten conocimientos, desarrollan capacidades y promueven buenas prácticas en la gestión
                        de inversiones a través del intercambio continuo de experiencias.</p>
                </div>

                <div class="modal-section">
                    <h3>Componentes Clave</h3>
                    <div class="features-grid">
                        <div class="feature-card">
                            <div class="feature-icon">👥</div>
                            <h4>Red de Especialistas</h4>
                            <p>Integración de profesionales de diversas disciplinas (ingeniería, derecho, economía,
                                ciencias sociales) comprometidos con la integridad.</p>
                        </div>
                        <div class="feature-card">
                            <div class="feature-icon">📚</div>
                            <h4>Intercambio de Conocimientos</h4>
                            <p>Espacios de diálogo, seminarios y talleres para compartir experiencias y mejores
                                prácticas en supervisión de obras públicas.</p>
                        </div>
                        <div class="feature-card">
                            <div class="feature-icon">🛠️</div>
                            <h4>Herramientas Técnicas</h4>
                            <p>Desarrollo y socialización de metodologías, guías y instrumentos para la veeduría
                                ciudadana y control social.</p>
                        </div>
                    </div>
                </div>

                <div class="modal-section">
                    <h3>Perfil de los Defensores de Estándares</h3>
                    <ul class="modal-list">
                        <li>Profesionales con experiencia en sus respectivas áreas</li>
                        <li>Compromiso demostrado con la transparencia y ética pública</li>
                        <li>Capacidad de análisis técnico y crítico</li>
                        <li>Disposición para el trabajo colaborativo multiactor</li>
                        <li>Experiencia en procesos de veeduría y control social</li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Modal Eje 3 - Desarrollo de Capacidades -->
        <div class="modal" id="modalEje3" data-phase="green">
            <div class="modal-header">
                <div class="modal-badge">
                    <span class="badge-number">03</span>
                    <div class="badge-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                            <path d="M12 20h9"></path>
                            <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path>
                        </svg>
                    </div>
                    <h2>Desarrollo de Capacidades para la Integridad</h2>
                </div>
                <button class="modal-close" data-action="close-modal">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M18 6L6 18M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="modal-content">

                <div class="modal-section">
                    <h3>Enfoque Estratégico</h3>
                    <p>Programa integral de fortalecimiento de competencias técnicas e institucionales para la
                        implementación efectiva de sistemas de integridad, transparencia y rendición de cuentas en
                        la gestión pública regional.</p>
                </div>

                <div class="modal-section">
                    <h3>Programas de Capacitación</h3>
                    <div class="training-programs">
                        <div class="program">
                            <h4>🛡️ Sistema de Integridad</h4>
                            <ul>
                                <li>Gestión de riesgos de corrupción</li>
                                <li>Implementación de controles internos</li>
                                <li>Ética y compliance público</li>
                            </ul>
                        </div>
                        <div class="program">
                            <h4>📊 Veeduría Ciudadana</h4>
                            <ul>
                                <li>Metodología de Estándares de Integridad</li>
                                <li>Técnicas de supervisión de obras</li>
                                <li>Elaboración de informes técnicos</li>
                            </ul>
                        </div>
                        <div class="program">
                            <h4>🔍 Control Social</h4>
                            <ul>
                                <li>Acceso a información pública</li>
                                <li>Mecanismos de rendición de cuentas</li>
                                <li>Participación ciudadana efectiva</li>
                            </ul>
                        </div>
                    </div>
                </div>

                <div class="modal-section">
                    <h3>Beneficios del Programa</h3>
                    <div class="benefits-grid">
                        <div class="benefit">
                            <strong>Para Entidades Públicas:</strong>
                            <p>Mejora en la gestión de proyectos, reducción de riesgos y fortalecimiento de la
                                confianza ciudadana.</p>
                        </div>
                        <div class="benefit">
                            <strong>Para Sociedad Civil:</strong>
                            <p>Capacidades técnicas para ejercer veeduría efectiva y participación informada en la
                                gestión pública.</p>
                        </div>
                        <div class="benefit">
                            <strong>Para el Sector Privado:</strong>
                            <p>Herramientas para implementar prácticas de integridad en contrataciones con el
                                Estado.</p>
                        </div>
                    </div>
                </div>

                <div class="modal-stats">
                    <div class="modal-stat">
                        <div class="stat-value">150+</div>
                        <div class="stat-label">Personas Capacitadas</div>
                    </div>
                    <div class="modal-stat">
                        <div class="stat-value">25</div>
                        <div class="stat-label">Talleres Realizados</div>
                    </div>
                    <div class="modal-stat">
                        <div class="stat-value">95%</div>
                        <div class="stat-label">Satisfacción de Participantes</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Sección de Colaboración -->
    <section id="colaboracion" class="collaboration-section">
        <div class="container-colaboracion">
            <h2 class="section-title">Nuestra Estructura y Red de Colaboración</h2>
            <p>
                La <strong>Red de Integridad Lambayeque</strong> es un espacio de colaboración entre organizaciones
                sociales,
                públicas y privadas comprometidas con la <strong>transparencia</strong>, el <strong>gobierno
                    abierto</strong> y la
                <strong>rendición de cuentas</strong> en obras públicas de la región.
            </p>
            <p>
                Desde su creación en <strong>2020</strong>, la Red trabaja para reducir los riesgos de corrupción y
                fortalecer
                una cultura de integridad en la gestión pública. Está conformada por <strong>14 organizaciones y 27
                    integrantes</strong>,
                coordinados a través de una <strong>Secretaría Técnica</strong> elegida por sus miembros.
            </p>
            <p>
                Entre sus integrantes destacan la <em>Mesa de Concertación para la Lucha contra la Pobreza</em>, el
                <em>Colegio de Ingenieros</em>, la <em>Oficina Regional de Integridad Institucional</em>, la
                <em>Mancomunidad del Valle La Leche</em>, la <em>Universidad Señor de Sipán</em> y diversas
                asociaciones civiles y redes juveniles comprometidas con la integridad.
            </p>
        </div>
    </section>

    <!-- Sección de Aliados -->
    <div class="collab-section">
        <div class="collab-strip" aria-label="Colaboradores">
            <div class="collab-track">
                <a href="#" target="_blank">
                    <img class="collab-logo" src="{{ asset('images/ACIL.webp') }}" alt="ACIL" loading="lazy">
                </a>
                <a href="https://www.cip.org.pe/" target="_blank">
                    <img class="collab-logo" src="{{ asset('images/COL-DE-ING-DEL-PERU.webp') }}" alt="Colegio de Ingenieros del Perú" loading="lazy">
                </a>
                <a href="https://www.gob.pe/institucion/regionlambayeque-grps/noticias/968065-gore-lambayeque-entrego-credenciales-a-jovenes-integrantes-del-coreju" target="_blank">
                    <img class="collab-logo" src="{{ asset('images/COREJU-NUEVO.webp') }}" alt="COREJU" loading="lazy">
                </a>
                <a href="https://www.facebook.com/COVAG.JLO/?locale=es_LA" target="_blank">
                    <img class="collab-logo" src="{{ asset('images/COVAG.webp') }}" alt="COVAG" loading="lazy">
                </a>
                <a href="https://www.facebook.com/EMSOLAMpcd/" target="_blank">
                    <img class="collab-logo" src="{{ asset('images/EMSOLAM.webp') }}" alt="EMSOLAM" loading="lazy">
                </a>
                <a href="https://www.regionlambayeque.gob.pe" target="_blank">
                    <img class="collab-logo" src="{{ asset('images/GOBIERNO-REGIONAL-DE-LAMBAYEQUE.webp') }}" alt="Gobierno Regional de Lambayeque" loading="lazy">
                </a>
                <a href="https://www.facebook.com/jovenesdelmileniolambayeque/" target="_blank">
                    <img class="collab-logo" src="{{ asset('images/JM.webp') }}" alt="JM" loading="lazy">
                </a>
                <a href="https://cefoprohsantaangela.org/" target="_blank">
                    <img class="collab-logo" src="{{ asset('images/LOGO-SANTA-ANGELA.webp') }}" alt="Santa Ángela" loading="lazy">
                </a>
                <a href="https://www.mesadeconcertacion.org.pe/mesas/lambayeque" target="_blank">
                    <img class="collab-logo" src="{{ asset('images/MESA-DE-CONCERTACION.webp') }}" alt="Mesa de Concertación" loading="lazy">
                </a>
                <a href="https://www.facebook.com/mancomunidad.mmuvall/?locale=es_LA" target="_blank">
                    <img class="collab-logo" src="{{ asset('images/MMUVAL.webp') }}" alt="MMUVAL" loading="lazy">
                </a>
                <a href="https://www.facebook.com/p/Red-de-Mujeres-Lideresas-de-la-Regi%C3%B3n-Lambayeque-100070311271331/" target="_blank">
                    <img class="collab-logo" src="{{ asset('images/RED-DE-MUJERES-LIDERESAS-DE-LAMBAYEQUE.webp') }}" alt="Red de Mujeres Líderes" loading="lazy">
                </a>
                <a href="https://www.uss.edu.pe/uss/Inicio" target="_blank">
                    <img class="collab-logo" src="{{ asset('images/USS.webp') }}" alt="USS" loading="lazy">
                </a>
                <a href="https://www.facebook.com/p/Veedores-Ciudadanos-por-la-Integridad-61575084145985/" target="_blank">
                    <img class="collab-logo" src="{{ asset('images/VEEDORES-CIUDADANOS-POR-LA-INTEGRIDAD.webp') }}" alt="Veedores Ciudadanos" loading="lazy">
                </a>

                <!-- duplicado para loop continuo -->
                <a href="#" target="_blank">
                    <img class="collab-logo" src="{{ asset('images/ACIL.webp') }}" alt="ACIL" loading="lazy">
                </a>
                <a href="https://www.cip.org.pe/" target="_blank">
                    <img class="collab-logo" src="{{ asset('images/COL-DE-ING-DEL-PERU.webp') }}" alt="Colegio de Ingenieros del Perú" loading="lazy">
                </a>
                <a href="https://www.gob.pe/institucion/regionlambayeque-grps/noticias/968065-gore-lambayeque-entrego-credenciales-a-jovenes-integrantes-del-coreju" target="_blank">
                    <img class="collab-logo" src="{{ asset('images/COREJU-NUEVO.webp') }}" alt="COREJU" loading="lazy">
                </a>
                <a href="https://www.facebook.com/COVAG.JLO/?locale=es_LA" target="_blank">
                    <img class="collab-logo" src="{{ asset('images/COVAG.webp') }}" alt="COVAG" loading="lazy">
                </a>
                <a href="https://www.facebook.com/EMSOLAMpcd/" target="_blank">
                    <img class="collab-logo" src="{{ asset('images/EMSOLAM.webp') }}" alt="EMSOLAM" loading="lazy">
                </a>
                <a href="https://www.regionlambayeque.gob.pe" target="_blank">
                    <img class="collab-logo" src="{{ asset('images/GOBIERNO-REGIONAL-DE-LAMBAYEQUE.webp') }}" alt="Gobierno Regional de Lambayeque" loading="lazy">
                </a>
                <a href="https://www.facebook.com/jovenesdelmileniolambayeque/" target="_blank">
                    <img class="collab-logo" src="{{ asset('images/JM.webp') }}" alt="JM" loading="lazy">
                </a>
                <a href="https://cefoprohsantaangela.org/" target="_blank">
                    <img class="collab-logo" src="{{ asset('images/LOGO-SANTA-ANGELA.webp') }}" alt="Santa Ángela" loading="lazy">
                </a>
                <a href="https://www.mesadeconcertacion.org.pe/mesas/lambayeque" target="_blank">
                    <img class="collab-logo" src="{{ asset('images/MESA-DE-CONCERTACION.webp') }}" alt="Mesa de Concertación" loading="lazy">
                </a>
                <a href="https://www.facebook.com/mancomunidad.mmuvall/?locale=es_LA" target="_blank">
                    <img class="collab-logo" src="{{ asset('images/MMUVAL.webp') }}" alt="MMUVAL" loading="lazy">
                </a>
                <a href="https://www.facebook.com/p/Red-de-Mujeres-Lideresas-de-la-Regi%C3%B3n-Lambayeque-100070311271331/" target="_blank">
                    <img class="collab-logo" src="{{ asset('images/RED-DE-MUJERES-LIDERESAS-DE-LAMBAYEQUE.webp') }}" alt="Red de Mujeres Líderes" loading="lazy">
                </a>
                <a href="https://www.uss.edu.pe/uss/Inicio" target="_blank">
                    <img class="collab-logo" src="{{ asset('images/USS.webp') }}" alt="USS" loading="lazy">
                </a>
                <a href="https://www.facebook.com/p/Veedores-Ciudadanos-por-la-Integridad-61575084145985/" target="_blank">
                    <img class="collab-logo" src="{{ asset('images/VEEDORES-CIUDADANOS-POR-LA-INTEGRIDAD.webp') }}" alt="Veedores Ciudadanos" loading="lazy">
                </a>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    @vite('resources/js/pages/main.js')
    @vite('resources/js/pages/carruseles.js')
    @vite('resources/js/pages/home.js')
@endpush
