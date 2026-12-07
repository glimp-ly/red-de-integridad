@extends('layouts.app')

@section('title', 'Red de Integridad - Veeduría')

@section('meta_description', 'Veeduría ciudadana de la Red de Integridad Lambayeque: consulta obras e inversiones públicas por CUI en portales oficiales del MEF, INFOBRAS, OECE, SEACE y Contraloría.')

@push('styles')
    <link rel="stylesheet" href="{{ asset('integridad/leaflet.css') }}">
    @vite('resources/css/pages/style-veeduria.css')
@endpush

@section('content')
    <div class="veeduria-container">
        <!-- Encabezado -->
        <header class="veeduria-header">
            <h1><i class="fas fa-magnifying-glass-chart" aria-hidden="true"></i> VEEDURÍA</h1>
            <p class="subtitle">
                Consulta un Código Único de Inversión (CUI) de 7 dígitos para revisar el avance presupuestal,
                fichas de obra, contratistas y declaraciones públicas desde los portales oficiales del Estado.
            </p>
        </header>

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
                            placeholder="Ej. 2069706 o 2234270"
                            autocomplete="off"
                            required
                        >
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
                        <span>Actualizar en vivo (omitir caché de 24 h)</span>
                    </label>
                    <span class="veeduria-hint">Desmarcado usa caché de 24 h. Marcado consulta en vivo. El año fiscal se detecta automáticamente.</span>
                </div>
            </form>
        </section>

        <!-- Portales oficiales consultados -->
        @php
            $portales = [
                [
                    'nombre' => 'MEF · Consulta Amigable',
                    'detalle' => 'Ejecución presupuestal SIAF',
                    'icono' => 'fa-coins',
                    'accent' => '#7a9a4a',
                    'url' => config('proyectos.fuentes.presupuesto.url', 'https://apps5.mineco.gob.pe/transparencia/Navegador/default.aspx'),
                ],
                [
                    'nombre' => 'MEF · Invierte.pe (SSI)',
                    'detalle' => 'Seguimiento de inversiones',
                    'icono' => 'fa-landmark',
                    'accent' => '#7a9a4a',
                    'url' => config('proyectos.fuentes.mef.url', 'https://ofi5.mef.gob.pe/ssi/'),
                ],
                [
                    'nombre' => 'Contraloría · INFOBRAS',
                    'detalle' => 'Ejecución física de obras',
                    'icono' => 'fa-hard-hat',
                    'accent' => '#c04a1c',
                    'url' => config('proyectos.fuentes.infobras.url', 'https://infobras.contraloria.gob.pe/infobrasweb'),
                ],
                [
                    'nombre' => 'OECE · Perfil del Proveedor',
                    'detalle' => 'Habilitación y antecedentes',
                    'icono' => 'fa-building',
                    'accent' => '#bc9865',
                    'url' => config('proyectos.fuentes.proveedores.url', 'https://apps.oece.gob.pe/perfilprov-ui/'),
                ],
                [
                    'nombre' => 'SEACE · Contrataciones',
                    'detalle' => 'Contratos y adjudicaciones',
                    'icono' => 'fa-file-contract',
                    'accent' => '#7a9a4a',
                    'url' => config('proyectos.fuentes.seace.url', 'https://prod2.seace.gob.pe/seacebus-uiwd-pub/buscadorPublico/buscadorPublico.xhtml'),
                ],
                [
                    'nombre' => 'Contraloría · Declaraciones Juradas',
                    'detalle' => 'Intereses de funcionarios (DJI)',
                    'icono' => 'fa-user-check',
                    'accent' => '#2f6fe0',
                    'url' => config('proyectos.fuentes.dji.url', 'https://appdji.contraloria.gob.pe/djic/'),
                ],
                [
                    'nombre' => 'Contraloría · Informes de Control',
                    'detalle' => 'Alertas y situaciones adversas',
                    'icono' => 'fa-shield-alt',
                    'accent' => '#c04a1c',
                    'url' => config('proyectos.fuentes.control.url', 'https://appbp.contraloria.gob.pe/BuscadorCGR/Informes/Avanzado.html'),
                ],
                [
                    'nombre' => 'SBS · Cartas Fianza Autorizadas',
                    'detalle' => 'Verificación de garantías (E4 / E10)',
                    'icono' => 'fa-building-columns',
                    'accent' => '#1f3864',
                    'url' => 'https://www.sbs.gob.pe/sistema-financiero/relacion-de-empresas-que-se-encuentran-autorizadas-a-emitir-cartas-fianza',
                ],
            ];
        @endphp

        <section id="veeduriaPortales" class="veeduria-portals-section" aria-label="Fuentes oficiales consultadas">
            <div class="veeduria-portals-head">
                <h2>Fuentes oficiales consultadas</h2>
                <span>Acceso directo a cada portal público</span>
            </div>
            <div class="veeduria-portals-grid">
                @foreach ($portales as $portal)
                    <a
                        class="veeduria-portal-card"
                        href="{{ $portal['url'] }}"
                        target="_blank"
                        rel="noopener noreferrer"
                    >
                        <div class="veeduria-portal-main">
                            <span class="veeduria-portal-icon" style="--portal-accent: {{ $portal['accent'] }};">
                                <i class="fas {{ $portal['icono'] }}" aria-hidden="true"></i>
                            </span>
                            <div class="veeduria-portal-info">
                                <strong>{{ $portal['nombre'] }}</strong>
                                <span>{{ $portal['detalle'] }}</span>
                            </div>
                        </div>
                        <i class="fas fa-arrow-up-right-from-square" aria-hidden="true"></i>
                    </a>
                @endforeach
            </div>
        </section>

        <!-- Estado general de consulta -->
        <div id="veeduriaEstado" class="veeduria-status" aria-live="polite" hidden></div>

        <!-- Resumen general del proyecto -->
        <section id="veeduriaProyecto" class="veeduria-panel" hidden></section>

        <!-- Resultados por franjas independientes -->
        <div id="veeduriaFranjas" class="veeduria-franjas" hidden>
            <section id="franja-proyectos" class="veeduria-franja franja-mef" aria-labelledby="title-franja-proyectos">
                <header class="veeduria-franja-head">
                    <div class="veeduria-franja-title-group">
                        <span class="veeduria-franja-icon"><i class="fas fa-coins" aria-hidden="true"></i></span>
                        <div>
                            <span class="veeduria-franja-kicker">01 · Presupuesto e Inversión</span>
                            <h2 id="title-franja-proyectos">MEF — Consulta Amigable y SSI</h2>
                        </div>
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
                            <span class="veeduria-franja-kicker">02 · Ejecución Física</span>
                            <h2 id="title-franja-infobras">INFOBRAS — Obras Públicas (Contraloría)</h2>
                        </div>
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
                            <span class="veeduria-franja-kicker">03 · Proveedor Contratado</span>
                            <h2 id="title-franja-oece">OECE — Perfil del Proveedor y Antecedentes</h2>
                        </div>
                    </div>
                    <span id="status-franja-oece" class="veeduria-badge badge-loading">En espera</span>
                </header>
                <div id="body-franja-oece" class="veeduria-franja-body"></div>
            </section>

            <section id="franja-seace" class="veeduria-franja franja-seace" aria-labelledby="title-franja-seace">
                <header class="veeduria-franja-head">
                    <div class="veeduria-franja-title-group">
                        <span class="veeduria-franja-icon"><i class="fas fa-file-contract" aria-hidden="true"></i></span>
                        <div>
                            <span class="veeduria-franja-kicker">04 · Contrataciones del Estado</span>
                            <h2 id="title-franja-seace">SEACE — Procesos y Contratos Vinculados al CUI</h2>
                        </div>
                    </div>
                    <span id="status-franja-seace" class="veeduria-badge badge-loading">En espera</span>
                </header>
                <div id="body-franja-seace" class="veeduria-franja-body"></div>
            </section>

            <section id="franja-declaraciones" class="veeduria-franja franja-dji" aria-labelledby="title-franja-declaraciones">
                <header class="veeduria-franja-head">
                    <div class="veeduria-franja-title-group">
                        <span class="veeduria-franja-icon"><i class="fas fa-user-check" aria-hidden="true"></i></span>
                        <div>
                            <span class="veeduria-franja-kicker">05 · Integridad</span>
                            <h2 id="title-franja-declaraciones">Contraloría — Declaraciones Juradas de Intereses (DJI)</h2>
                        </div>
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
                            <span class="veeduria-franja-kicker">06 · Datos Abiertos</span>
                            <h2 id="title-franja-mef-api">MEF Datos Abiertos — Expedientes y Riesgos F12B</h2>
                        </div>
                    </div>
                    <span id="status-franja-mef-api" class="veeduria-badge badge-loading">En espera</span>
                </header>
                <div id="body-franja-mef-api" class="veeduria-franja-body"></div>
            </section>

            <section id="franja-estandares" class="veeduria-franja franja-estandares" aria-labelledby="title-franja-estandares">
                <header class="veeduria-franja-head">
                    <div class="veeduria-franja-title-group">
                        <span class="veeduria-franja-icon"><i class="fas fa-universal-access" aria-hidden="true"></i></span>
                        <div>
                            <span class="veeduria-franja-kicker">07 · Matriz de Seguimiento (Ley 32069 / A.120)</span>
                            <h2 id="title-franja-estandares">Estándares de Integridad y Accesibilidad</h2>
                        </div>
                    </div>
                    <span id="status-franja-estandares" class="veeduria-badge badge-loading">En espera</span>
                </header>
                <div id="body-franja-estandares" class="veeduria-franja-body"></div>
            </section>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('integridad/leaflet.js') }}"></script>
    @vite('resources/js/pages/veeduria.js')
@endpush
