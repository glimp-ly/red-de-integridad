@extends('layouts.app')

@section('title', 'Red de Integridad - Veeduría')

@section('meta_description', 'Veeduría ciudadana de la Red de Integridad Lambayeque: consulta integral por CUI en todas las APIs integradas (MEF Consulta Amigable, SSI, INFOBRAS, OECE y Declaraciones Juradas de Intereses).')

@push('styles')
    @vite('resources/css/pages/style-veeduria.css')
@endpush

@section('content')
    <div class="veeduria-container">
        <!-- Header -->
        <div class="veeduria-header">
            <h1><i class="fas fa-magnifying-glass-chart" aria-hidden="true"></i> VEEDURÍA</h1>
            <p class="subtitle">
                Ingresa un Código Único de Inversión (CUI) de 7 dígitos para consultar en simultáneo todas las
                APIs integradas del proyecto y visualizar cada fuente en franjas independientes.
            </p>
        </div>

        <!-- Buscador por CUI -->
        <section class="veeduria-search-section" aria-label="Consulta de inversiones por CUI">
            <form
                id="veeduriaForm"
                class="veeduria-form"
                novalidate
                data-dji-entidades='@json(config("declaraciones.entidades", []))'
                data-mef-api-url="{{ config('services.mef_api.url') }}"
                data-declaraciones-url="{{ route('declaraciones') }}"
                data-oece-url="{{ route('oece.form') }}"
            >
                <div class="veeduria-form-grid">
                    <div class="veeduria-field">
                        <label for="veeduriaCui">Código Único de Inversión (7 dígitos)</label>
                        <input
                            id="veeduriaCui"
                            name="cui"
                            type="text"
                            inputmode="numeric"
                            pattern="[1-9][0-9]{6}"
                            maxlength="7"
                            placeholder="Ej. 2069706 o 2314930"
                            autocomplete="off"
                            required
                        >
                    </div>

                    <div class="veeduria-field">
                        <label for="veeduriaYear">Año fiscal</label>
                        <input
                            id="veeduriaYear"
                            name="year"
                            type="number"
                            min="1999"
                            max="{{ (int) now()->format('Y') + 1 }}"
                            value="{{ now()->format('Y') }}"
                        >
                    </div>

                    <div class="veeduria-field">
                        <label for="veeduriaSource">Origen presupuestal</label>
                        <select id="veeduriaSource" name="source">
                            <option value="auto">Automático (Consulta Amigable → MEF SSI)</option>
                            <option value="consulta_amigable">Solo Consulta Amigable</option>
                            <option value="mef">Solo MEF SSI</option>
                        </select>
                    </div>

                    <div class="veeduria-submit-wrap">
                        <button id="veeduriaSubmitBtn" type="submit" class="veeduria-submit-btn">
                            <i class="fas fa-search" aria-hidden="true"></i> Consultar CUI
                        </button>
                    </div>
                </div>

                <div class="veeduria-options-row">
                    <label class="veeduria-checkbox">
                        <input id="veeduriaRefresh" type="checkbox">
                        <span>Forzar actualización en vivo (omitir caché)</span>
                    </label>
                    <span class="veeduria-hint">CUI de 7 dígitos, sin espacios ni letras.</span>
                </div>
            </form>
        </section>

        <!-- Estado general de consulta -->
        <div id="veeduriaEstado" class="veeduria-status" aria-live="polite" hidden></div>

        <!-- Guía inicial antes de consultar -->
        <section id="veeduriaIntro" class="veeduria-guide-grid" aria-label="APIs integradas en Veeduría">
            <article class="veeduria-guide-card">
                <div class="veeduria-guide-icon"><i class="fas fa-coins" aria-hidden="true"></i></div>
                <h3>1. MEF: Consulta Amigable y SSI</h3>
                <p>Ejecución presupuestal anual (PIA, PIM, devengado, girado), cadenas funcionales, SEACE e informes CGR vía <code>/api/proyectos/{cui}</code>.</p>
            </article>
            <article class="veeduria-guide-card">
                <div class="veeduria-guide-icon" style="--guide-bg: linear-gradient(135deg, #c04a1c 0%, #9b3711 100%);"><i class="fas fa-hard-hat" aria-hidden="true"></i></div>
                <h3>2. INFOBRAS Contraloría</h3>
                <p>Fichas de obra pública por CUI: avance físico, contratista, modalidad de ejecución, ubicación y fechas vía <code>/api/infobras/cui/{cui}</code>.</p>
            </article>
            <article class="veeduria-guide-card">
                <div class="veeduria-guide-icon" style="--guide-bg: linear-gradient(135deg, #bc9865 0%, #9a794b 100%);"><i class="fas fa-building" aria-hidden="true"></i></div>
                <h3>3. OECE: Perfil del Proveedor</h3>
                <p>Habilitación RNP, aptitud para contratar, datos SUNAT y antecedentes de sanciones vía <code>/oece/proveedor/{id}</code>.</p>
            </article>
            <article class="veeduria-guide-card">
                <div class="veeduria-guide-icon" style="--guide-bg: linear-gradient(135deg, #2f6fe0 0%, #245bc0 100%);"><i class="fas fa-user-check" aria-hidden="true"></i></div>
                <h3>4. Declaraciones Juradas (DJI)</h3>
                <p>Cruce automático con la entidad ejecutora de Lambayeque registrada en Contraloría vía <code>/api/declaraciones</code>.</p>
            </article>
        </section>

        <!-- Resumen general del proyecto -->
        <section id="veeduriaProyecto" class="veeduria-panel" hidden></section>

        <!-- Resultados por franjas independientes -->
        <div id="veeduriaFranjas" class="veeduria-franjas" hidden>
            <section id="franja-proyectos" class="veeduria-franja franja-mef" aria-labelledby="title-franja-proyectos">
                <header class="veeduria-franja-head">
                    <div class="veeduria-franja-title-group">
                        <span class="veeduria-franja-icon"><i class="fas fa-coins" aria-hidden="true"></i></span>
                        <div>
                            <span class="veeduria-franja-kicker">Franja 1 · Presupuesto e Inversión</span>
                            <h2 id="title-franja-proyectos">API MEF — Consulta Amigable, SSI, SEACE y Contraloría</h2>
                        </div>
                        <code class="veeduria-endpoint-pill">GET /api/proyectos/{cui}</code>
                    </div>
                    <span id="status-franja-proyectos" class="veeduria-badge badge-loading">En espera</span>
                </header>
                <div id="body-franja-proyectos" class="veeduria-franja-body"></div>
            </section>

            <section id="franja-infobras" class="veeduria-franja franja-infobras" aria-labelledby="title-franja-infobras">
                <header class="veeduria-franja-head">
                    <div class="veeduria-franja-title-group">
                        <span class="veeduria-franja-icon"><i class="fas fa-hard-hat" aria-hidden="true"></i></span>
                        <div>
                            <span class="veeduria-franja-kicker">Franja 2 · Ejecución Física</span>
                            <h2 id="title-franja-infobras">API INFOBRAS — Obras Públicas (Contraloría)</h2>
                        </div>
                        <code class="veeduria-endpoint-pill">GET /api/infobras/cui/{cui}</code>
                    </div>
                    <span id="status-franja-infobras" class="veeduria-badge badge-loading">En espera</span>
                </header>
                <div id="body-franja-infobras" class="veeduria-franja-body"></div>
            </section>

            <section id="franja-oece" class="veeduria-franja franja-oece" aria-labelledby="title-franja-oece">
                <header class="veeduria-franja-head">
                    <div class="veeduria-franja-title-group">
                        <span class="veeduria-franja-icon"><i class="fas fa-building" aria-hidden="true"></i></span>
                        <div>
                            <span class="veeduria-franja-kicker">Franja 3 · Proveedor Contratado</span>
                            <h2 id="title-franja-oece">API OECE — Perfil del Proveedor, SUNAT y Antecedentes</h2>
                        </div>
                        <code class="veeduria-endpoint-pill">GET /oece/proveedor/{id}</code>
                    </div>
                    <span id="status-franja-oece" class="veeduria-badge badge-loading">En espera</span>
                </header>
                <div id="body-franja-oece" class="veeduria-franja-body"></div>
            </section>

            <section id="franja-declaraciones" class="veeduria-franja franja-dji" aria-labelledby="title-franja-declaraciones">
                <header class="veeduria-franja-head">
                    <div class="veeduria-franja-title-group">
                        <span class="veeduria-franja-icon"><i class="fas fa-user-check" aria-hidden="true"></i></span>
                        <div>
                            <span class="veeduria-franja-kicker">Franja 4 · Integridad y Declarantes</span>
                            <h2 id="title-franja-declaraciones">API Contraloría — Declaraciones Juradas de Intereses (DJI)</h2>
                        </div>
                        <code class="veeduria-endpoint-pill">GET /api/declaraciones</code>
                    </div>
                    <span id="status-franja-declaraciones" class="veeduria-badge badge-loading">En espera</span>
                </header>
                <div id="body-franja-declaraciones" class="veeduria-franja-body"></div>
            </section>

            <section id="franja-mef-api" class="veeduria-franja franja-mef-api" aria-labelledby="title-franja-mef-api" hidden>
                <header class="veeduria-franja-head">
                    <div class="veeduria-franja-title-group">
                        <span class="veeduria-franja-icon"><i class="fas fa-database" aria-hidden="true"></i></span>
                        <div>
                            <span class="veeduria-franja-kicker">Franja 5 · Microservicio Datos Abiertos</span>
                            <h2 id="title-franja-mef-api">MEF Datos Abiertos — Expedientes Técnicos y Situación F12B</h2>
                        </div>
                        <code class="veeduria-endpoint-pill">GET /api/v1/obra/{cui}</code>
                    </div>
                    <span id="status-franja-mef-api" class="veeduria-badge badge-loading">En espera</span>
                </header>
                <div id="body-franja-mef-api" class="veeduria-franja-body"></div>
            </section>
        </div>
    </div>
@endsection

@push('scripts')
    @vite('resources/js/pages/veeduria.js')
@endpush
