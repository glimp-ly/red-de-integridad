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

        <!-- =========================================================
             SECCIÓN: CONSULTA DE PROVEEDORES DEL ESTADO (OECE)
        ========================================================== -->
        <section class="oece-section" style="max-width:900px;margin:3.5rem auto 1.5rem;padding:2rem 1.5rem;border-top:2px solid #eaf2e0;">
            <div style="text-align:center;margin-bottom:1.2rem;">
                <h2 style="color:#1f3864;font-size:1.65rem;font-weight:700;margin:0;">
                    <i class="fas fa-building" style="color:#92b459;margin-right:.4rem;"></i>
                    Consulta de Proveedores del Estado (OECE)
                </h2>
                <p style="color:#5b6b81;font-size:.95rem;margin:.5rem auto 0;max-width:680px;">
                    Ingrese el CUI, RUC o identificador del proveedor para verificar su estado, antecedentes y conformación en OECE:
                </p>
            </div>

            <!-- Barra de búsqueda -->
            <div style="display:flex;justify-content:center;gap:.5rem;margin-bottom:1.2rem;">
                <input type="text" id="oeceCui" placeholder="Ej: 20606551488" style="width:320px;max-width:70%;padding:.7rem;border:1px solid #d7e3ff;border-radius:6px;font-size:1rem;">
                <button type="button" id="oeceBtn" style="padding:.7rem 1.4rem;background:#92b459;color:#fff;border:none;border-radius:6px;cursor:pointer;font-weight:600;">Consultar</button>
            </div>

            <div id="oeceMsg" style="text-align:center;margin-bottom:1rem;"></div>
            <div id="oeceResult"></div>
        </section>
    </div>
@endsection

@push('scripts')
    @vite('resources/js/pages/observatory.js')

    <script>
    (function(){
        const btn = document.getElementById('oeceBtn');
        const input = document.getElementById('oeceCui');
        const msg = document.getElementById('oeceMsg');
        const res = document.getElementById('oeceResult');
        if(!btn) return;

        function escapeHtml(val) {
            return String(val ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function safeOecePortalUrl(identifier) {
            const clean = String(identifier || '').trim();
            if (/^\d{11}$/.test(clean) || (/^[A-Za-z0-9\-]{8,30}$/.test(clean) && !/^\d{7}$/.test(clean))) {
                return 'https://apps.oece.gob.pe/perfilprov-ui/ficha/' + encodeURIComponent(clean);
            }
            return 'https://apps.oece.gob.pe/perfilprov-ui/';
        }

        async function consultarOece() {
            const cui = (input.value || '').trim();
            if(!cui){ msg.innerHTML = '<span style="color:#b00020;">Ingrese un identificador.</span>'; return; }
            msg.textContent = 'Consultando...';
            res.innerHTML = '';
            res.style.display = 'block';
            try {
                const r = await fetch('/oece/proveedor/' + encodeURIComponent(cui));
                const j = await r.json();
                if(!j.success){ msg.innerHTML = '<span style="color:#b00020;">' + escapeHtml(j.message || 'No encontrado') + '</span>'; return; }
                msg.innerHTML = '<span style="color:#7a9a4a;">Consulta realizada correctamente.</span>';
                const d = j.data;
                if (d.tipo_resultado === 'lista') {
                    const list = d.proveedores || [];
                    if (!list.length) { msg.innerHTML = '<span style="color:#b00020;">Sin resultados.</span>'; return; }
                    res.innerHTML = list.map((p, idx) => {
                        const code = p.codigo_proveedor || p.ruc || '';
                        const portalUrl = safeOecePortalUrl(p.ruc || p.codigo_proveedor);
                        return `
                        <div style="background:#f9fdf5;padding:1.2rem;border-radius:10px;border:1px solid #eaf2e0;box-shadow:0 2px 6px rgba(146,180,89,.12);margin-bottom:1rem;">
                            <h3 style="margin:0 0 .6rem;color:#1f3864;font-size:1.15rem;font-weight:700;">${escapeHtml(p.razon_social || '-')}</h3>
                            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:.4rem .8rem;color:#334155;">
                                <div><strong style="color:#7a9a4a;">RUC:</strong> ${escapeHtml(p.ruc || '-')}</div>
                                <div><strong>Código:</strong> ${escapeHtml(p.codigo_proveedor || '-')}</div>
                                <div><strong>Habilitado:</strong> ${p.habilitado ? 'Sí' : 'No'}</div>
                                <div><strong>Apto a contratar:</strong> ${p.apto_contratar ? 'Sí' : 'No'}</div>
                                ${p.entidad_contratante ? `<div><strong>Entidad:</strong> ${escapeHtml(p.entidad_contratante)}</div>` : ''}
                                ${p.monto ? `<div><strong>Monto:</strong> ${escapeHtml(p.monto)}</div>` : ''}
                            </div>
                            <div style="margin-top:.9rem;display:flex;gap:.75rem;flex-wrap:wrap;align-items:center;">
                                <button type="button" data-idx="${Number(idx)}" data-code="${escapeHtml(code)}" onclick="toggleProv(this)" style="padding:.5rem 1.1rem;background:#92b459;color:#fff;border:none;border-radius:6px;cursor:pointer;font-weight:600;">Ver más</button>
                                <a href="${escapeHtml(portalUrl)}" target="_blank" rel="noopener noreferrer" style="color:#1f3864;font-weight:600;text-decoration:none;">Ir al portal oficial OECE</a>
                            </div>
                            <div id="prov-detail-${Number(idx)}" style="margin-top:.8rem;display:none;"></div>
                        </div>`;
                    }).join('');
                    return;
                }
                const p = d.proveedor || {};
                const s = d.sunat || {};
                const a = d.antecedentes || {};
                const c = d.conformacion || {};
                const portalUrl = safeOecePortalUrl(p.ruc || p.codigo || d.cui);
                res.innerHTML = `
                    <div style="background:#f9fdf5;padding:1.4rem;border-radius:10px;border:1px solid #eaf2e0;box-shadow:0 2px 6px rgba(146,180,89,.12);">
                        <h3 style="margin:0 0 .8rem;color:#1f3864;font-size:1.3rem;font-weight:700;">${escapeHtml(p.razon_social || '-')}</h3>
                        <div style="display:grid;grid-template-columns:160px 1fr;gap:.35rem .8rem;max-width:720px;color:#334155;">
                            <div style="font-weight:600;color:#7a9a4a;">RUC/CUI</div><div>${escapeHtml(p.ruc || d.cui)}</div>
                            <div style="font-weight:600;color:#7a9a4a;">Habilitado</div><div>${p.habilitado ? 'Sí' : 'No'}</div>
                            <div style="font-weight:600;color:#7a9a4a;">Apto a contratar</div><div>${p.apto_contratar ? 'Sí' : 'No'}</div>
                            <div style="font-weight:600;color:#7a9a4a;">Emails</div><div>${escapeHtml((p.emails||[]).join(', ') || '-')}</div>
                            <div style="font-weight:600;color:#7a9a4a;">Teléfonos</div><div>${escapeHtml((p.telefonos||[]).join(', ') || '-')}</div>
                        </div>
                        <h4 style="margin:1.2rem 0 .5rem;color:#1f3864;font-size:1.05rem;">Datos SUNAT</h4>
                        <div style="display:grid;grid-template-columns:160px 1fr;gap:.35rem .8rem;max-width:720px;color:#334155;">
                            <div style="font-weight:600;color:#7a9a4a;">Estado</div><div>${escapeHtml(s.estado || '-')}</div>
                            <div style="font-weight:600;color:#7a9a4a;">Condición</div><div>${escapeHtml(s.condicion || '-')}</div>
                            <div style="font-weight:600;color:#7a9a4a;">Tipo empresa</div><div>${escapeHtml(s.tipo_empresa || '-')}</div>
                            <div style="font-weight:600;color:#7a9a4a;">Ubicación</div><div>${escapeHtml([s.departamento,s.provincia,s.distrito].filter(Boolean).join(' / ') || '-')}</div>
                        </div>
                        <h4 style="margin:1.2rem 0 .5rem;color:#1f3864;font-size:1.05rem;">Antecedentes</h4>
                        <div style="display:grid;grid-template-columns:160px 1fr;gap:.35rem .8rem;max-width:720px;color:#334155;">
                            <div style="font-weight:600;color:#7a9a4a;">Sanciones</div><div>${(a.sanciones||[]).length}</div>
                            <div style="font-weight:600;color:#7a9a4a;">Medidas cautelares</div><div>${(a.medidas_cautelares||[]).length}</div>
                            <div style="font-weight:600;color:#7a9a4a;">Inhab. judiciales</div><div>${(a.inhabilitaciones_judiciales||[]).length}</div>
                            <div style="font-weight:600;color:#7a9a4a;">Inhab. administrativas</div><div>${(a.inhabilitaciones_administrativas||[]).length}</div>
                            <div style="font-weight:600;color:#7a9a4a;">Penalidades</div><div>${(a.penalidades||[]).length}</div>
                        </div>
                        <h4 style="margin:1.2rem 0 .5rem;color:#1f3864;font-size:1.05rem;">Conformación</h4>
                        <div style="display:grid;grid-template-columns:160px 1fr;gap:.35rem .8rem;max-width:720px;color:#334155;">
                            <div style="font-weight:600;color:#7a9a4a;">Código registro</div><div>${escapeHtml(c.codigo_registro || '-')}</div>
                            <div style="font-weight:600;color:#7a9a4a;">Socios</div><div>${(c.socios||[]).length}</div>
                            <div style="font-weight:600;color:#7a9a4a;">Representantes</div><div>${(c.representantes||[]).length}</div>
                            <div style="font-weight:600;color:#7a9a4a;">Órganos admin.</div><div>${(c.organos_administracion||[]).length}</div>
                        </div>
                        <div style="margin-top:1rem;">
                            <a href="${escapeHtml(portalUrl)}" target="_blank" rel="noopener noreferrer" style="color:#1f3864;font-weight:600;text-decoration:none;">Ir al portal oficial OECE</a>
                        </div>
                    </div>`;
            } catch(e){ msg.innerHTML = '<span style="color:#b00020;">Error de conexión.</span>'; }
        }

        btn.addEventListener('click', consultarOece);
        input.addEventListener('keydown', function(e){
            if (e.key === 'Enter') {
                e.preventDefault();
                consultarOece();
            }
        });
    })();

    function escOece(val) {
        return String(val ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    async function toggleProv(btn) {
        const idx = btn.getAttribute('data-idx');
        const code = btn.getAttribute('data-code');
        const box = document.getElementById('prov-detail-' + idx);
        if (!box) return;
        if (box.style.display === 'block') {
            box.style.display = 'none';
            btn.textContent = 'Ver más';
            return;
        }
        box.style.display = 'block';
        box.textContent = 'Cargando...';
        btn.textContent = 'Ver menos';
        try {
            const r = await fetch('/oece/proveedor/' + encodeURIComponent(code));
            const j = await r.json();
            if (!j.success) { box.innerHTML = '<span style="color:#b00020;">' + escOece(j.message || 'No encontrado') + '</span>'; return; }
            const d = j.data;
            const s = d.sunat || {};
            const a = d.antecedentes || {};
            const c = d.conformacion || {};
            box.innerHTML = `
                <div style="background:#fff;padding:.8rem;border-radius:6px;border:1px solid #eaf2e0;margin-top:.6rem;">
                    <h4 style="margin:0 0 .4rem;color:#1f3864;">Datos SUNAT</h4>
                    <div style="display:grid;grid-template-columns:140px 1fr;gap:.25rem .6rem;color:#334155;">
                        <div style="font-weight:600;color:#7a9a4a;">Estado</div><div>${escOece(s.estado || '-')}</div>
                        <div style="font-weight:600;color:#7a9a4a;">Condición</div><div>${escOece(s.condicion || '-')}</div>
                        <div style="font-weight:600;color:#7a9a4a;">Tipo empresa</div><div>${escOece(s.tipo_empresa || '-')}</div>
                        <div style="font-weight:600;color:#7a9a4a;">Ubicación</div><div>${escOece([s.departamento,s.provincia,s.distrito].filter(Boolean).join(' / ') || '-')}</div>
                    </div>
                    <h4 style="margin:.8rem 0 .4rem;color:#1f3864;">Antecedentes</h4>
                    <div style="display:grid;grid-template-columns:140px 1fr;gap:.25rem .6rem;color:#334155;">
                        <div style="font-weight:600;color:#7a9a4a;">Sanciones</div><div>${(a.sanciones||[]).length}</div>
                        <div style="font-weight:600;color:#7a9a4a;">Medidas cautelares</div><div>${(a.medidas_cautelares||[]).length}</div>
                        <div style="font-weight:600;color:#7a9a4a;">Inhab. judiciales</div><div>${(a.inhabilitaciones_judiciales||[]).length}</div>
                        <div style="font-weight:600;color:#7a9a4a;">Inhab. administrativas</div><div>${(a.inhabilitaciones_administrativas||[]).length}</div>
                        <div style="font-weight:600;color:#7a9a4a;">Penalidades</div><div>${(a.penalidades||[]).length}</div>
                    </div>
                    <h4 style="margin:.8rem 0 .4rem;color:#1f3864;">Conformación</h4>
                    <div style="display:grid;grid-template-columns:140px 1fr;gap:.25rem .6rem;color:#334155;">
                        <div style="font-weight:600;color:#7a9a4a;">Código registro</div><div>${escOece(c.codigo_registro || '-')}</div>
                        <div style="font-weight:600;color:#7a9a4a;">Socios</div><div>${(c.socios||[]).length}</div>
                        <div style="font-weight:600;color:#7a9a4a;">Representantes</div><div>${(c.representantes||[]).length}</div>
                        <div style="font-weight:600;color:#7a9a4a;">Órganos admin.</div><div>${(c.organos_administracion||[]).length}</div>
                    </div>
                </div>`;
            const card = btn.parentElement.parentElement;
            card.appendChild(box);
        } catch(e){ box.innerHTML = '<span style="color:#b00020;">Error de conexión.</span>'; }
    }
    </script>
@endpush
