@extends('layouts.app')

@section('title', 'Red de Integridad - ¿Quiénes somos?')

@section('meta_description', 'Conoce la Red de Integridad Lambayeque: 14 organizaciones y 27 integrantes trabajando desde 2020 por la transparencia y lucha contra la corrupción en obras públicas de la región.')

@push('styles')
    {{-- Preload imagen LCP para renderizado más rápido --}}
    <link rel="preload" as="image" href="{{ asset('images/Carrusel02.webp') }}" fetchpriority="high">
    @vite('resources/css/pages/style-about.css')
    @vite('resources/css/partials/style-pastSecretarios.css')
@endpush

@section('content')
    <!-- Hero / Encabezado -->
    <section class="hero-quienes-somos">
        <img src="{{ asset('images/Carrusel02.webp') }}" alt="Imagen de fondo Red de Integridad" class="hero-quienes-somos-bg" fetchpriority="high">
        <div class="hero-quienes-somos-inner">
            <h1 class="hero-quienes-somos-title" id="heroTitle">Sobre la Red de Integridad Lambayeque</h1>
            <p class="hero-quienes-somos-subtitle" id="heroSubtitle">Espacio de colaboración de organizaciones
                sociales, públicas y privadas para promover integridad y transparencia en obras públicas.</p>
            <div class="hero-quienes-somos-actions" id="heroCtas">
                <a href="{{ route('services') }}" class="btn btn-primary">Ver Estándares</a>
                <a href="{{ route('publications') }}" class="btn btn-secondary">Monitoreo ciudadano</a>
            </div>
        </div>
    </section>

    <!-- Quiénes somos -->
    <section class="section-quienes-somos">
        <div class="quienes-somos-title">
            <h2>¿QUIÉNES SOMOS?</h2>
        </div>
        <div class="quienes-somos-about">
            <p id="introParrafo">
                La <strong>Red de Integridad Lambayeque</strong> es un espacio de colaboración de organizaciones
                sociales, públicas y privadas comprometidas con la transparencia, el gobierno abierto y la rendición
                de cuentas en obras públicas en Lambayeque.
                Actualmente está conformada por <strong>14 organizaciones y 27 integrantes</strong>, entre los que
                se incluyen: Mesa de Concertación para la Lucha contra la Pobreza, Colegio de Ingenieros, Oficina
                Regional de Integridad Institucional, Mancomunidad de Municipalidades del Valle La Leche, Centro de
                Formación y Promoción Humana "Santa Ángela", Asociación Cívica Integración Lambayequecana, Comité de
                Vigilancia a los Acuerdos de Gobernabilidad JLO, Jóvenes del Milenio, Red Interquorum, Emprendedores
                Solidarios de Lambayeque, Red de Mujeres Lideresas, Veedores Ciudadanos por la Integridad, Consejo
                Regional de Juventudes y Universidad Señor de Sipán.
                Desde su creación en <strong>2020</strong>, la Red ha trabajado para reducir los riesgos de
                corrupción en la obra pública, así como para promover una cultura de integridad en la ejecución de
                proyectos de inversión.
            </p>
        </div>
    </section>

    <section class="section-historia">
        <div class="quienes-somos-title">
            <h2>Breve Historia</h2>
        </div>
        
        <div class="history-container">
            <div class="history-timeline">
                <!-- Hito 1 -->
                <div class="history-item">
                    <div class="history-dot">
                        <i class="fas fa-flag"></i>
                    </div>
                    <div class="history-date">9 de Diciembre, 2020</div>
                    <div class="history-content">
                        <h3>El Origen</h3>
                        <p>En el Día Internacional contra la Corrupción, surge la Red en una reunión extraordinaria de la Comisión Regional Anticorrupción. Paola Barragán (TPI-USAID) presentó el proyecto, marcando el inicio de nuestra puesta en marcha.</p>
                    </div>
                </div>

                <!-- Hito 2 -->
                <div class="history-item">
                    <div class="history-dot">
                        <i class="fas fa-handshake"></i>
                    </div>
                    <div class="history-date">2020 - Inicios</div>
                    <div class="history-content">
                        <h3>Primeros Aliados</h3>
                        <p>Comenzamos como un grupo sólido pero pequeño: La Oficina Regional de Integridad, la MCLCP-Lambayeque, la Contraloría de la República, el Colegio de Periodistas y ADOSCIL joven fueron los pilares fundacionales.</p>
                    </div>
                </div>

                <!-- Hito 3 -->
                <div class="history-item">
                    <div class="history-dot">
                        <i class="fas fa-certificate"></i>
                    </div>
                    <div class="history-date">2021</div>
                    <div class="history-content">
                        <h3>Institucionalización</h3>
                        <p>Consolidamos nuestra identidad: creamos nuestro logo, definimos el estatuto y co-creamos la ruta metodológica para el seguimiento a obras públicas.</p>
                    </div>
                </div>

                <!-- Hito 4 -->
                <div class="history-item">
                    <div class="history-dot">
                        <i class="fas fa-file-contract"></i>
                    </div>
                    <div class="history-date">2021 - Primer Logro</div>
                    <div class="history-content">
                        <h3>Primer Reporte</h3>
                        <p>Lanzamos nuestro primer reporte de seguimiento ciudadano en la obra de agua potable en Pacora, estableciendo un precedente para nuestras futuras líneas de trabajo.</p>
                    </div>
                </div>

                <!-- Hito 5 -->
                <div class="history-item">
                    <div class="history-dot">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div class="history-date">Actualidad</div>
                    <div class="history-content">
                        <h3>Crecimiento Continuo</h3>
                        <p>Desde entonces, hemos expandido nuestras alianzas y fortalecido nuestras líneas de trabajo, consolidándonos como un referente de integridad en Lambayeque.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Misión y Visión -->
    <section class="section-mv">
        <div class="section-mv-title">
            <h2>Misión y Visión</h2>
        </div>
        <div class="section-mv-grid">
            <article class="mv-card">
                <h2>Visión</h2>
                <p id="visionTexto">
                    La Red de Integridad Lambayeque es un referente en la promoción de una cultura de la integridad
                    y la transparencia a nivel regional, nacional e internacional.
                </p>
            </article>
            <article class="mv-card">
                <h2>Misión</h2>
                <p id="misionTexto">
                    Somos una red de instituciones y organizaciones sociales, públicas y privadas, conformada por
                    personas innovadoras, creativas y profundamente comprometidas con la integridad, la
                    transparencia y la lucha contra la corrupción en la región Lambayeque.
                </p>
            </article>
        </div>
    </section>

    <!-- Valores -->
    <section class="section-valores">
        <div class="section-valores-header">
            <h2>Valores que orientan su trabajo</h2>
        </div>

        <div class="valores-grid">
            <article class="valor-card">
                <div class="valor-imagen">
                    <img src="{{ asset('observatorio_Img/integridadd.webp') }}" alt="integridadd">
                </div>
                <div class="valor-contenido">
                    <h3>Integridad</h3>
                    <p>Las y los miembros participantes de la Red de Integridad Lambayeque desempeñan sus
                        actividades con honestidad, respeto a las personas, a las leyes y a la ética.</p>
                </div>
            </article>

            <article class="valor-card">
                <div class="valor-imagen">
                    <img src="{{ asset('images/autonomia.webp') }}" alt="autonomia">
                </div>
                <div class="valor-contenido">
                    <h3>Autonomía</h3>
                    <p>La Red de Integridad, como espacio de articulación, mantiene autonomía en su actuación
                        respecto de cualquier instancia de poder público o privado.</p>
                </div>
            </article>

            <article class="valor-card">
                <div class="valor-imagen">
                    <img src="{{ asset('observatorio_Img/reciprocidad.webp') }}" alt="reciprocidad">
                </div>
                <div class="valor-contenido">
                    <h3>Reciprocidad</h3>
                    <p>Las y los miembros participantes que conforman la Red de Integridad Lambayeque mantienen
                        relaciones en las que prima la apertura para compartir información, ideas y aprendizajes,
                        promoviendo su fortalecimiento organizacional y el de los propios actores de la Red.</p>
                </div>
            </article>
        </div>
    </section>
    <!-- Past Secretarios (tabla+timeline) -->
    <section class="section-past-secretarios" style="position: relative;">
        <div class="section-header">
            <h2>Secretarios</h2>
            <p>Conoce a las personas que han dirigido nuestra Red de Integridad a lo largo de los años</p>
        </div>

        <div class="view-toggle">
            <button class="btn btn-primary" id="togglePSSection">Ver en Línea de Tiempo</button>
        </div>

        <div id="tableViewPS" class="table-container">
            <table class="secretarios-table">
                <thead>
                    <tr>
                        <th>Periodo</th>
                        <th>Nombre</th>
                        <th>Organización</th>
                        <th>Cargo</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="year-cell">Desde el 9 de diciembre de 2020 hasta el 17 de abril de 2021</td>
                        <td class="name-cell">Elías Pinglo Risco</td>
                        <td class="name-cell">Jefe de la oficina regional de integridad-GORE-Lambayeque</td>
                        <td class="role-cell">Secretario Técnico</td>
                        </td>
                    </tr>
                    <tr>
                        <td class="year-cell"> Desde 17 de abril de 2021 hasta febrero de 2022 </td>
                        <td class="name-cell">Sonia Arteaga Muñoz</td>
                        <td class="name-cell">Mesa de Concertación para la Lucha contra la Pobreza</td>
                        <td class="role-cell">Secretaria Técnica</td>
                    </tr>
                    <tr>
                        <td class="year-cell"> Desde febrero de 2022 hasta 13 de septiembre de 2024. </td>
                        <td class="name-cell">Carlos Balarezo Mesones</td>
                        <td class="name-cell">Colegio de Ingenieros de Lambayeque</td>
                        <td class="role-cell">Secretario Técnico</td>
                    </tr>
                    <tr>
                        <td class="year-cell">Desde septiembre de 2024 hasta noviembre de 2025.</td>
                        <td class="name-cell">Pina Mundaca Esteves</td>
                        <td class="name-cell">Centro Santa Ángela</td>
                        <td class="role-cell">Secretaria Técnica</td>
                    </tr>
                    <tr>
                        <td class="year-cell">Desde noviembre de 2025 hasta la actualidad.</td>
                        <td class="name-cell">Diana Carolina Ticliahuanca Carrasco</td>
                        <td class="name-cell">Universidad Señor de Sipán</td>
                        <td class="role-cell">Secretario Técnica</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div id="timelineViewPS" class="timeline-container">
            <div class="horizontal-timeline">
                <div class="timeline-track">
                    <div class="timeline-item-horizontal">
                        <div class="timeline-year-horizontal">2020-21</div>
                        <div class="timeline-content-horizontal">
                            <h3>Elías Pinglo Risco</h3>
                            <p class="timeline-role-horizontal">Secretario Técnico</p>
                        </div>
                    </div>

                    <div class="timeline-item-horizontal">
                        <div class="timeline-year-horizontal">2021-22</div>
                        <div class="timeline-content-horizontal">
                            <h3>Sonia Arteaga Muñoz</h3>
                            <p class="timeline-role-horizontal">Secretaria Técnica</p>
                        </div>
                    </div>

                    <div class="timeline-item-horizontal">
                        <div class="timeline-year-horizontal">2022-24</div>
                        <div class="timeline-content-horizontal">
                            <h3>Carlos Balarezo Mesones</h3>
                            <p class="timeline-role-horizontal">Secretario Técnico</p>
                        </div>
                    </div>

                    <div class="timeline-item-horizontal">
                        <div class="timeline-year-horizontal">2024-25</div>
                        <div class="timeline-content-horizontal">
                            <h3>Pina Mundaca Esteves</h3>
                            <p class="timeline-role-horizontal">Secretaria Técnica</p>
                        </div>
                    </div>

                    <div class="timeline-item-horizontal">
                        <div class="timeline-year-horizontal">2025-27</div>
                        <div class="timeline-content-horizontal">
                            <h3>Diana Carolina Ticliahuanca Carrasco</h3>
                            <p class="timeline-role-horizontal">Secretaria Técnica</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Organización -->
    <section class="section-org">
        <div class="org-miembros">
            <div class="org-miembros-header">
                <h3>Miembros de la Red</h3>
                <p>La Red de Integridad Lambayeque está conformada por 14 organizaciones cuyos miembros participan
                    con voz y voto en las sesiones de la Red.</p>
            </div>

            <!-- Grid de logos -->
            <div class="miembros-grid" id="miembrosGrid" role="region">

                <a class="miembro" href="https://www.regionlambayeque.gob.pe" aria-label="Gobierno Regional de Lambayeque" target="_blank">
                    <img src="{{ asset('images/GOBIERNO-REGIONAL-DE-LAMBAYEQUE.webp') }}" alt="Gobierno Regional de Lambayeque" loading="lazy">
                </a>
                <a class="miembro" href="https://www.facebook.com/mancomunidad.mmuvall/?locale=es_LA" aria-label="MMUVALL" target="_blank">
                    <img src="{{ asset('images/MMUVAL.webp') }}" alt="MMUVAL" loading="lazy">
                </a>
                <a class="miembro" href="https://www.mesadeconcertacion.org.pe/mesas/lambayeque" aria-label="Mesa de Consertacion" target="_blank">
                    <img src="{{ asset('images/MESA-DE-CONCERTACION.webp') }}" alt="Mesa de Consertacion" loading="lazy">
                </a>
                <a class="miembro" href="https://cefoprohsantaangela.org/" aria-label="Centro Santa Ángela" target="_blank">
                    <img src="{{ asset('images/LOGO-SANTA-ANGELA.webp') }}" alt="Logo Santa Angela" loading="lazy">
                </a>
                <a class="miembro" href="https://redinterquorum.org/red-iq-lambayeque/" aria-label="Red Interquorum" target="_blank">
                    <img src="{{ asset('images/RED-INTERQUORUM-LAMBAYEQUE.webp') }}" alt="Red Interquorum" loading="lazy">
                </a>
                <a class="miembro" href="https://www.cip.org.pe/" aria-label="COL-DE-ING-DEL-PERU" target="_blank">
                    <img src="{{ asset('images/COL-DE-ING-DEL-PERU.webp') }}" alt="COL-DE-ING-DEL-PERU" loading="lazy">
                </a>
                <a class="miembro" href="https://www.gob.pe/28150-acil-laboratorio-de-innovacion-para-la-lucha-anticorrupcion" aria-label="ACIL" target="_blank">
                    <img src="{{ asset('images/ACIL.webp') }}" alt="ACIL" loading="lazy">
                </a>
                <a class="miembro" href="https://www.facebook.com/EMSOLAMpcd/" aria-label="EMSOLAM" target="_blank">
                    <img src="{{ asset('images/EMSOLAM.webp') }}" alt="EMSOLAM" loading="lazy">
                </a>
                <a class="miembro" href="https://www.facebook.com/COVAG.JLO/?locale=es_LA" aria-label="COVAG" target="_blank">
                    <img src="{{ asset('images/COVAG.webp') }}" alt="COVAG" loading="lazy">
                </a>
                <a class="miembro" href="https://www.facebook.com/jovenesdelmileniolambayeque/" aria-label="JM" target="_blank">
                    <img src="{{ asset('images/JM.webp') }}" alt="JM" loading="lazy">
                </a>
                <a class="miembro" href="https://www.facebook.com/p/Veedores-Ciudadanos-por-la-Integridad-61575084145985/" aria-label="VEEDORES-CIUDADANOS-POR-LA-INTEGRIDAD" target="_blank">
                    <img src="{{ asset('images/VEEDORES-CIUDADANOS-POR-LA-INTEGRIDAD.webp') }}" alt="VEEDORES-CIUDADANOS-POR-LA-INTEGRIDAD" loading="lazy">
                </a>
                <a class="miembro" href="https://www.gob.pe/institucion/regionlambayeque-grps/noticias/968065-gore-lambayeque-entrego-credenciales-a-jovenes-integrantes-del-coreju" aria-label="COREJU-NUEVO" target="_blank">
                    <img src="{{ asset('images/COREJU-NUEVO.webp') }}" alt="COREJU-NUEVO" loading="lazy">
                </a>
                <a class="miembro" href="https://www.uss.edu.pe/uss/Inicio" aria-label="USS" target="_blank">
                    <img src="{{ asset('images/USS.webp') }}" alt="USS" loading="lazy">
                </a>
                <a class="miembro" href="https://www.facebook.com/p/Red-de-Mujeres-Lideresas-de-la-Regi%C3%B3n-Lambayeque-100070311271331/" aria-label="RED-DE-MUJERES-LIDERESAS-DE-LAMBAYEQUE" target="_blank">
                    <img src="{{ asset('images/RED-DE-MUJERES-LIDERESAS-DE-LAMBAYEQUE.webp') }}" alt="RED-DE-MUJERES-LIDERESAS-DE-LAMBAYEQUE" loading="lazy">
                </a>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    @vite('resources/js/pages/about.js')
    @vite('resources/js/pages/pastSecretarios.js')
@endpush
