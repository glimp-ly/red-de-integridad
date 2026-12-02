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
            <div class="standard-card" data-standard="1" data-phase="preparatorios" tabindex="0" role="button">
                <div class="standard-header">
                    <div class="standard-number">1</div>
                    <div class="standard-title">El proyecto de inversión pública cierra brechas y es de interés público</div>
                </div>
                <div class="standard-content">
                    <div class="standard-detail">
                        <h4>Riesgos</h4>
                        <p>El proyecto seleccionado no cierra brechas de servicios o infraestructura a favor de la población beneficiaria.</p>
                    </div>
                    <div class="standard-detail">
                        <h4>Indicadores</h4>
                        <p>Contribución a brechas priorizadas para la región con aporte mayor a 0 % en el Formato 7-A (SSI-MEF).</p>
                    </div>
                    <div class="standard-detail">
                        <h4>Acciones para Veedores</h4>
                        <p>Verificar el registro del proyecto en el SSI del MEF y su contribución al cierre de brechas.</p>
                    </div>
                </div>
            </div>

            <div class="standard-card" data-standard="2" data-phase="preparatorios" tabindex="0" role="button">
                <div class="standard-header">
                    <div class="standard-number">2</div>
                    <div class="standard-title">Gestión integral de riesgos durante la ejecución de la inversión pública</div>
                </div>
                <div class="standard-content">
                    <div class="standard-detail">
                        <h4>Riesgos</h4>
                        <p>Falta de identificación y mitigación de riesgos previsibles, afectando la continuidad de la obra.</p>
                    </div>
                    <div class="standard-detail">
                        <h4>Indicadores</h4>
                        <p>Matriz de riesgos incluida en el ETO y avance mayor o igual al 50 % en su plan de mitigación.</p>
                    </div>
                    <div class="standard-detail">
                        <h4>Acciones para Veedores</h4>
                        <p>Revisar el Estudio de Riesgos del ETO en el SEACE y solicitar el avance del plan de mitigación vía SAIP.</p>
                    </div>
                </div>
            </div>

            <div class="standard-card" data-standard="3" data-phase="preparatorios" tabindex="0" role="button">
                <div class="standard-header">
                    <div class="standard-number">3</div>
                    <div class="standard-title">Presentación oportuna de la Declaración Jurada de Intereses (DJI)</div>
                </div>
                <div class="standard-content">
                    <div class="standard-detail">
                        <h4>Riesgos</h4>
                        <p>Conflicto de intereses entre funcionarios vinculados a la contratación y los postores o contratistas.</p>
                    </div>
                    <div class="standard-detail">
                        <h4>Indicadores</h4>
                        <p>Al menos 50 % de los 14 cargos clave con DJI presentada y sin conflicto de intereses con el ganador.</p>
                    </div>
                    <div class="standard-detail">
                        <h4>Acciones para Veedores</h4>
                        <p>Cruzar las DJI del portal de la CGR con socios y representantes en la Ficha OECE del contratista.</p>
                    </div>
                </div>
            </div>

            <div class="standard-card" data-standard="4" data-phase="preparatorios" tabindex="0" role="button">
                <div class="standard-header">
                    <div class="standard-number">4</div>
                    <div class="standard-title">Calidad del Expediente Técnico de Obra (ETO)</div>
                </div>
                <div class="standard-content">
                    <div class="standard-detail">
                        <h4>Riesgos</h4>
                        <p>Deficiencias técnicas, interferencias no identificadas o falta de disponibilidad de terreno que paralizan la obra.</p>
                    </div>
                    <div class="standard-detail">
                        <h4>Indicadores</h4>
                        <p>Identificación de interferencias, libre disponibilidad de terreno, SSI actualizado (F12-B) y checklist mínimo.</p>
                    </div>
                    <div class="standard-detail">
                        <h4>Acciones para Veedores</h4>
                        <p>Corroborar disponibilidad de terreno, actualización en SSI-MEF y socialización con la población beneficiaria.</p>
                    </div>
                </div>
            </div>

            <div class="standard-card" data-standard="5" data-phase="preparatorios" tabindex="0" role="button">
                <div class="standard-header">
                    <div class="standard-number">5</div>
                    <div class="standard-title">Acuerdos de colaboración público-privada</div>
                </div>
                <div class="standard-content">
                    <div class="standard-detail">
                        <h4>Riesgos</h4>
                        <p>Limitados espacios técnicos público-privados para recoger aportes tempranos y evitar retrasos contractuales.</p>
                    </div>
                    <div class="standard-detail">
                        <h4>Indicadores</h4>
                        <p>Mesas técnicas público-privadas, compromisos de veeduría multiactor y socialización abierta del proyecto.</p>
                    </div>
                    <div class="standard-detail">
                        <h4>Acciones para Veedores</h4>
                        <p>Verificar actas de mesas técnicas, convocatorias abiertas y publicación informativa con proveedores.</p>
                    </div>
                </div>
            </div>

            <div class="standard-card" data-standard="6" data-phase="seleccion" tabindex="0" role="button">
                <div class="standard-header">
                    <div class="standard-number">6</div>
                    <div class="standard-title">La convocatoria contiene reglas de juego transparentes</div>
                </div>
                <div class="standard-content">
                    <div class="standard-detail">
                        <h4>Riesgos</h4>
                        <p>Información parcial o incoherente en la convocatoria que restringe la participación y competencia.</p>
                    </div>
                    <div class="standard-detail">
                        <h4>Indicadores</h4>
                        <p>Convocatoria ≤ 9 meses tras aprobar ETO, publicación íntegra en SEACE, sin nulidades e implementación de observaciones OSCE.</p>
                    </div>
                    <div class="standard-detail">
                        <h4>Acciones para Veedores</h4>
                        <p>Auditar la ficha del procedimiento en el SEACE, resolución de ETO y oficios de supervisión del OSCE/OECE.</p>
                    </div>
                </div>
            </div>

            <div class="standard-card" data-standard="7" data-phase="seleccion" tabindex="0" role="button">
                <div class="standard-header">
                    <div class="standard-number">7</div>
                    <div class="standard-title">Absolución motivada de consultas y observaciones</div>
                </div>
                <div class="standard-content">
                    <div class="standard-detail">
                        <h4>Riesgos</h4>
                        <p>Respuestas sin sustento técnico o contrarias a la normativa que limitan la pluralidad de postores.</p>
                    </div>
                    <div class="standard-detail">
                        <h4>Indicadores</h4>
                        <p>Área usuaria y comité de selección responden motivadamente todas las consultas y observaciones.</p>
                    </div>
                    <div class="standard-detail">
                        <h4>Acciones para Veedores</h4>
                        <p>Revisar el pliego de absolución de consultas y observaciones publicado en el SEACE.</p>
                    </div>
                </div>
            </div>

            <div class="standard-card" data-standard="8" data-phase="seleccion" tabindex="0" role="button">
                <div class="standard-header">
                    <div class="standard-number">8</div>
                    <div class="standard-title">Pluralidad de propuestas y trato igualitario</div>
                </div>
                <div class="standard-content">
                    <div class="standard-detail">
                        <h4>Riesgos</h4>
                        <p>Procesos con un único postor por bases deficientes, valores desajustados o indicios de direccionamiento.</p>
                    </div>
                    <div class="standard-detail">
                        <h4>Indicadores</h4>
                        <p>Número de propuestas válidas presentadas en el procedimiento de selección mayor o igual a 2.</p>
                    </div>
                    <div class="standard-detail">
                        <h4>Acciones para Veedores</h4>
                        <p>Comprobar el acta de presentación y evaluación de propuestas suscrita por el comité en el SEACE.</p>
                    </div>
                </div>
            </div>

            <div class="standard-card" data-standard="9" data-phase="seleccion" tabindex="0" role="button">
                <div class="standard-header">
                    <div class="standard-number">9</div>
                    <div class="standard-title">Fiscalización posterior oportuna de la propuesta ganadora</div>
                </div>
                <div class="standard-content">
                    <div class="standard-detail">
                        <h4>Riesgos</h4>
                        <p>Adjudicación con documentación falsa o inexacta que acarrea nulidad del contrato y paralización.</p>
                    </div>
                    <div class="standard-detail">
                        <h4>Indicadores</h4>
                        <p>Fiscalización posterior tras buena pro consentida, 0 documentos falsos y notificación al TCE si corresponde.</p>
                    </div>
                    <div class="standard-detail">
                        <h4>Acciones para Veedores</h4>
                        <p>Solicitar el oficio de fiscalización posterior y su informe de resultados emitido por Logística/OEC.</p>
                    </div>
                </div>
            </div>

            <div class="standard-card" data-standard="10" data-phase="ejecucion" tabindex="0" role="button">
                <div class="standard-header">
                    <div class="standard-number">10</div>
                    <div class="standard-title">Suscripción de contrato de acuerdo a requisitos legales</div>
                </div>
                <div class="standard-content">
                    <div class="standard-detail">
                        <h4>Riesgos</h4>
                        <p>Dilación injustificada o cartas fianza de entidades no autorizadas que ponen en riesgo la obra.</p>
                    </div>
                    <div class="standard-detail">
                        <h4>Indicadores</h4>
                        <p>Publicación en SEACE en ≤ 10 días hábiles, garantía autorizada por SBS y cláusula de JPRD.</p>
                    </div>
                    <div class="standard-detail">
                        <h4>Acciones para Veedores</h4>
                        <p>Verificar el contrato en SEACE y validar la entidad emisora de la carta fianza en el portal de la SBS.</p>
                    </div>
                </div>
            </div>

            <div class="standard-card" data-standard="11" data-phase="ejecucion" tabindex="0" role="button">
                <div class="standard-header">
                    <div class="standard-number">11</div>
                    <div class="standard-title">Supervisión de obra permanente y preventiva</div>
                </div>
                <div class="standard-content">
                    <div class="standard-detail">
                        <h4>Riesgos</h4>
                        <p>Ausencia de supervisión permanente o falta de control de calidad conforme al ETO y normas técnicas.</p>
                    </div>
                    <div class="standard-detail">
                        <h4>Indicadores</h4>
                        <p>Supervisor vigente, cuaderno de obra físico/digital actualizado y sin quejas ni causales de penalidad.</p>
                    </div>
                    <div class="standard-detail">
                        <h4>Acciones para Veedores</h4>
                        <p>Verificar el Cuaderno de Obra del OECE, anotaciones en SSI, informes CGR y realizar visitas de campo.</p>
                    </div>
                </div>
            </div>

            <div class="standard-card" data-standard="12" data-phase="ejecucion" tabindex="0" role="button">
                <div class="standard-header">
                    <div class="standard-number">12</div>
                    <div class="standard-title">Adicionales y ampliaciones de plazo motivados</div>
                </div>
                <div class="standard-content">
                    <div class="standard-detail">
                        <h4>Riesgos</h4>
                        <p>Aprobaciones fuera de plazo legal o adicionales injustificados que encarecen y retrasan el proyecto.</p>
                    </div>
                    <div class="standard-detail">
                        <h4>Indicadores</h4>
                        <p>Comunicación oportuna dentro de plazos legales y absolución de situaciones adversas de la CGR.</p>
                    </div>
                    <div class="standard-detail">
                        <h4>Acciones para Veedores</h4>
                        <p>Revisar resoluciones, cédulas de notificación al contratista e informes de control concurrente de la CGR.</p>
                    </div>
                </div>
            </div>

            <div class="standard-card" data-standard="13" data-phase="ejecucion" tabindex="0" role="button">
                <div class="standard-header">
                    <div class="standard-number">13</div>
                    <div class="standard-title">Valorización de obra y pago oportuno y transparente</div>
                </div>
                <div class="standard-content">
                    <div class="standard-detail">
                        <h4>Riesgos</h4>
                        <p>Demoras en pagos que propician espacios irregulares o suspensión de la obra por falta de pago.</p>
                    </div>
                    <div class="standard-detail">
                        <h4>Indicadores</h4>
                        <p>Devengado &gt; 70 % de lo programado (F12-B), sin suspensión por falta de pago y valorizaciones en SEACE.</p>
                    </div>
                    <div class="standard-detail">
                        <h4>Acciones para Veedores</h4>
                        <p>Contrastar Consulta Amigable y Formato 12-B del SSI-MEF con la plataforma de valorizaciones del SEACE.</p>
                    </div>
                </div>
            </div>

            <div class="standard-card" data-standard="14" data-phase="ejecucion" tabindex="0" role="button">
                <div class="standard-header">
                    <div class="standard-number">14</div>
                    <div class="standard-title">Entidad absuelve las situaciones adversas de la CGR oportunamente</div>
                </div>
                <div class="standard-content">
                    <div class="standard-detail">
                        <h4>Riesgos</h4>
                        <p>Falta de acciones correctivas frente a alertas de Contraloría, generando responsabilidades legales.</p>
                    </div>
                    <div class="standard-detail">
                        <h4>Indicadores</h4>
                        <p>Notificación a CGR ≤ 3 meses, ≥ 50 % de situaciones adversas corregidas y sin presuntos responsables.</p>
                    </div>
                    <div class="standard-detail">
                        <h4>Acciones para Veedores</h4>
                        <p>Consultar el Buscador en Línea de Informes de Control de la CGR y monitorear respuestas de la entidad.</p>
                    </div>
                </div>
            </div>

            <div class="standard-card" data-standard="15" data-phase="ejecucion" tabindex="0" role="button">
                <div class="standard-header">
                    <div class="standard-number">15</div>
                    <div class="standard-title">Recepción de obra de acuerdo con el ETO</div>
                </div>
                <div class="standard-content">
                    <div class="standard-detail">
                        <h4>Riesgos</h4>
                        <p>Demoras en instalar el comité de recepción o levantamiento incompleto de observaciones para su uso.</p>
                    </div>
                    <div class="standard-detail">
                        <h4>Indicadores</h4>
                        <p>Comité instalado en ≤ 20 días hábiles, acta suscrita y participación de veedores (CIP, CAP, OCI o beneficiarios).</p>
                    </div>
                    <div class="standard-detail">
                        <h4>Acciones para Veedores</h4>
                        <p>Verificar resolución de comité, acta de recepción y constancia de participación ciudadana como veedor.</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Guía Actualizada: 8 Estándares con Enfoque de Accesibilidad (Ley 32069 y Norma Técnica A.120) -->
        <section class="accessibility-guide-section" aria-labelledby="accGuideTitle">
            <div class="acc-guide-header">
                <span class="acc-guide-kicker">Guía Actualizada · Instituto Buen Gobierno e Integridad, EMSOLAM y Red de Integridad</span>
                <h2 id="accGuideTitle">8 Estándares de Integridad con Enfoque de Accesibilidad</h2>
                <p>
                    Marco actualizado a la <strong>Ley General de Contrataciones Públicas (Ley N.° 32069)</strong> y la
                    <strong>Norma Técnica Peruana A.120</strong> (Accesibilidad Universal en Edificaciones) para que las
                    personas con discapacidad (PCD) puedan ejercer veeduría virtual y presencial y las obras culminadas
                    garanticen acceso pleno.
                </p>
            </div>

            @php
                $estandaresAccesibilidad = [
                    ['num' => 1, 'fase' => 'Actos preparatorios', 'titulo' => 'Elaboración del ETO con criterios de calidad, eficiencia y costo razonable', 'legal' => 'Art. 44 Ley 32069 · DS 009-2025-EF · Norma Técnica A.120', 'criterio' => 'Ingresos y servicios higiénicos accesibles (A.120), símbolos y áreas de refugio accesible, y socialización del ETO con gremios de PCD antes de aprobarse.', 'eval' => 'SI-TOTAL / SI-PARCIAL / NO'],
                    ['num' => 2, 'fase' => 'Proceso de selección', 'titulo' => 'Publicación oportuna y completa de la convocatoria en plataformas públicas', 'legal' => 'Art. 63 Reglamento Ley 32069 (DS 015-2025-EF) · Norma A.120', 'criterio' => 'ETO íntegro en SEACE, sin nulidades, levantamiento de observaciones del OSCE/OECE y bases que incorporen la Norma Técnica A.120.', 'eval' => 'SI-TOTAL / SI-PARCIAL / NO'],
                    ['num' => 3, 'fase' => 'Proceso de selección', 'titulo' => 'Fomento de la competencia y transparencia en el procedimiento de selección', 'legal' => 'Art. 5 Ley 32069 (Integridad, Libertad de Concurrencia y Competencia)', 'criterio' => 'Al menos dos propuestas presentadas en el acta de presentación y evaluación publicada en SEACE.', 'eval' => 'SI / NO'],
                    ['num' => 4, 'fase' => 'Ejecución contractual', 'titulo' => 'Suscripción y publicación del contrato conforme a la normativa vigente', 'legal' => 'Arts. 76, 87-90 Reglamento Ley 32069', 'criterio' => 'Contrato publicado en ≤ 10 días hábiles, garantía emitida por entidad autorizada por la SBS y cláusula de Junta de Prevención y Resolución de Disputas (JPRD).', 'eval' => 'SI-TOTAL / SI-PARCIAL / NO'],
                    ['num' => 5, 'fase' => 'Ejecución contractual', 'titulo' => 'Supervisión permanente para garantizar la calidad y continuidad de la obra', 'legal' => 'Art. 62 Ley 32069 · Norma Técnica A.120', 'criterio' => 'Cuaderno de obra del OECE actualizado, materiales que no obstruyan el paso, ruta accesible provisional para PCD durante la obra y verificación continua de norma A.120.', 'eval' => 'SI-TOTAL / NO'],
                    ['num' => 6, 'fase' => 'Ejecución contractual', 'titulo' => 'Justificación oportuna de adicionales y/o ampliaciones para finalidad pública', 'legal' => 'Art. 64 Ley 30225 · Art. 210 Reglamento Ley 32069', 'criterio' => 'Notificación al ejecutor en ≤ 10 días hábiles (adicionales) y ≤ 12 días hábiles (ampliaciones) y absolución de alertas CGR.', 'eval' => 'SI-TOTAL / SI-PARCIAL / NO'],
                    ['num' => 7, 'fase' => 'Ejecución contractual', 'titulo' => 'Corrección de situaciones adversas identificadas en informes de control', 'legal' => 'Directiva N.° 013-2022-CG/NORM (Control Simultáneo)', 'criterio' => 'Respuesta a CGR en ≤ 3 meses (90 días), ≥ 50 % de situaciones adversas corregidas y cero responsabilidades identificadas en control posterior.', 'eval' => 'SI-TOTAL / SI-PARCIAL / NO'],
                    ['num' => 8, 'fase' => 'Ejecución contractual', 'titulo' => 'Recepción de la obra conforme al expediente técnico para su puesta en servicio', 'legal' => 'Art. 212 Reglamento Ley 30225 / Ley 32069', 'criterio' => 'Comité instalado dentro de 20 días hábiles, suscripción del acta tras levantar observaciones y firma de veedor (CIP, CAP, OCI o población beneficiaria).', 'eval' => 'SI-TOTAL / SI-PARCIAL / NO'],
                ];
            @endphp

            <div class="acc-standards-grid">
                @foreach ($estandaresAccesibilidad as $est)
                    <article class="acc-standard-card">
                        <div class="acc-card-top">
                            <span class="acc-num">{{ $est['num'] }}</span>
                            <span class="acc-phase-badge">{{ $est['fase'] }}</span>
                        </div>
                        <h3>{{ $est['titulo'] }}</h3>
                        <p class="acc-legal"><strong>Marco legal:</strong> {{ $est['legal'] }}</p>
                        <p class="acc-criterio">{{ $est['criterio'] }}</p>
                        <span class="acc-eval">Evaluación: {{ $est['eval'] }}</span>
                    </article>
                @endforeach
            </div>

            <div class="acc-bottom-row">
                <details class="dji-officials-details">
                    <summary>Lista de 14 funcionarios clave sujetos a verificación DJI (Estándar 3 · Ley N.° 31227)</summary>
                    <ol class="dji-officials-list">
                        <li>Gobernador de la región</li>
                        <li>Vicegobernador de la región</li>
                        <li>Gerente general de la región</li>
                        <li>Consejeros regionales</li>
                        <li>Área usuaria responsable del requerimiento (infraestructura, salud, transporte, etc.)</li>
                        <li>Jefe de la Oficina de Administración</li>
                        <li>Jefe de la Oficina de Logística o equivalente</li>
                        <li>Jefe de la Oficina de Contabilidad</li>
                        <li>Jefe de la Oficina de Presupuesto</li>
                        <li>Miembros titulares y suplentes del comité de selección</li>
                        <li>Jefe de la Oficina de Planeamiento y Presupuesto o equivalente</li>
                        <li>Jefe de la Oficina de Asesoría Jurídica</li>
                        <li>Jefe de la Oficina de Recursos Humanos</li>
                        <li>Jefe de la Oficina de Programación Multianual de Inversiones (OPMI)</li>
                    </ol>
                </details>

                <a href="{{ route('veeduria') }}" class="btn btn-primary acc-veeduria-cta">
                    <i class="fas fa-magnifying-glass-chart" aria-hidden="true"></i> Aplicar matriz en Veeduría por CUI
                </a>
            </div>
        </section>

        <!-- Modal Container -->
    <div id="modalContainer" class="modal-container">
        <div class="modal-overlay" id="modalOverlay"></div>
        <div class="modal" id="modal" role="dialog" aria-modal="true" aria-labelledby="modalStandardTitle">
            <button class="modal-close" id="modalClose" aria-label="Cerrar">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>

            <div class="modal-content-new" id="modalContentNew">
                <!-- Banda superior -->
                <div class="modal-header-new">
                    <span class="estandar-integridad-label">

                    </span>
                    <div class="modal-number-new"></div>
                    <h2 id="modalStandardTitle" class="modal-title-new"></h2>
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

