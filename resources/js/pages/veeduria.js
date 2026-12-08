document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('veeduriaForm');
    if (!form) return;

    const cuiInput = document.getElementById('veeduriaCui');
    const refreshInput = document.getElementById('veeduriaRefresh');
    const submitBtn = document.getElementById('veeduriaSubmitBtn');
    const statusBox = document.getElementById('veeduriaEstado');
    const projectPanel = document.getElementById('veeduriaProyecto');
    const franjasWrap = document.getElementById('veeduriaFranjas');

    const djiEntidades = (() => {
        try {
            return JSON.parse(form.dataset.djiEntidades || '[]');
        } catch {
            return [];
        }
    })();
    const mefApiUrl = (form.dataset.mefApiUrl || '').replace(/\/+$/, '');
    const declaracionesUrl = form.dataset.declaracionesUrl || '/declaraciones';
    const oeceUrl = form.dataset.oeceUrl || '/oece';

    const states = {
        ok: 'Disponible',
        sin_resultados: 'Sin resultados',
        por_verificar: 'Por verificar',
        bloqueado: 'Acceso restringido',
        no_disponible: 'No disponible',
        requiere_vinculo: 'Requiere vínculo',
        requiere_verificacion: 'Verificación pendiente',
    };

    const labels = {
        nombre_inversion: 'Inversión',
        estado: 'Estado',
        costo_actualizado_soles: 'Costo actualizado (S/)',
        numero_contrato: 'Contrato',
        contratista: 'Contratista',
        monto_contrato_soles: 'Monto contrato (S/)',
        numero_informe: 'Informe',
        titulo: 'Título',
        fecha_publicacion: 'Publicación',
        codigo_cuaderno: 'Cuaderno',
        descripcion_obra: 'Obra',
    };

    const fields = {
        mef: ['nombre_inversion', 'estado', 'costo_actualizado_soles'],
        seace: ['numero_contrato', 'contratista', 'monto_contrato_soles'],
        control: ['numero_informe', 'titulo', 'fecha_publicacion'],
        cuaderno: ['codigo_cuaderno', 'contratista', 'descripcion_obra'],
    };

    const sourceIcons = {
        mef: 'fa-landmark',
        seace: 'fa-file-contract',
        control: 'fa-shield-alt',
        cuaderno: 'fa-book',
    };

    function el(tag, text, cls) {
        const node = document.createElement(tag);
        if (text !== undefined && text !== null) node.textContent = text;
        if (cls) node.className = cls;
        return node;
    }

    function sanitizeUrl(href) {
        if (typeof href !== 'string') return '#';
        const trimmed = href.trim();
        if (/^\/(?!\/)/.test(trimmed)) return trimmed;
        try {
            const parsed = new URL(trimmed);
            if (parsed.protocol === 'https:' || parsed.protocol === 'http:') {
                return parsed.href;
            }
        } catch {
            return '#';
        }
        return '#';
    }

    function buildOecePortalUrl(identifier) {
        const clean = String(identifier || '').trim();
        if (/^\d{11}$/.test(clean) || (/^[A-Za-z0-9\-]{8,30}$/.test(clean) && !/^\d{7}$/.test(clean))) {
            return `https://apps.oece.gob.pe/perfilprov-ui/ficha/${encodeURIComponent(clean)}`;
        }
        return 'https://apps.oece.gob.pe/perfilprov-ui/';
    }

    function extLink(text, href) {
        const a = el('a', text, 'veeduria-source-link');
        a.href = sanitizeUrl(href);
        a.target = '_blank';
        a.rel = 'noopener noreferrer';
        return a;
    }

    function formatValue(val) {
        if (val === null || val === undefined || val === '') return 'No informado';
        if (typeof val === 'boolean') return val ? 'Sí' : 'No';
        if (typeof val === 'number') {
            return val.toLocaleString('es-PE', { maximumFractionDigits: 2 });
        }
        return String(val);
    }

    function normalizeEntityName(value) {
        return String(value || '')
            .toUpperCase()
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .replace(/\s+/g, ' ')
            .trim();
    }

    function matchDjiEntidad(entityName) {
        const normalized = normalizeEntityName(entityName);
        if (!normalized) return null;

        for (const candidate of djiEntidades) {
            const normCandidate = normalizeEntityName(candidate);
            if (
                normalized === normCandidate ||
                normalized.includes(normCandidate) ||
                normCandidate.includes(normalized)
            ) {
                return candidate;
            }
        }
        return null;
    }

    function setStatus(message, type = 'info') {
        statusBox.textContent = message;
        statusBox.className = 'veeduria-status';
        if (type === 'error') statusBox.classList.add('is-error');
        if (type === 'success') statusBox.classList.add('is-success');
        statusBox.hidden = false;
    }

    function setFranjaState(id, badgeText, badgeType, loadingMessage = null) {
        const badge = document.getElementById(`status-franja-${id}`);
        const body = document.getElementById(`body-franja-${id}`);
        if (badge) {
            badge.textContent = badgeText;
            badge.className = `veeduria-badge badge-${badgeType}`;
        }
        if (body && loadingMessage !== null) {
            body.replaceChildren(el('p', loadingMessage, 'veeduria-note'));
        }
        return body;
    }

    function resetBtn() {
        submitBtn.disabled = false;
        submitBtn.replaceChildren();
        const isLive = Boolean(refreshInput?.checked);
        const icon = el('i', null, isLive ? 'fas fa-rotate' : 'fas fa-search');
        icon.setAttribute('aria-hidden', 'true');
        submitBtn.append(icon, isLive ? ' Actualizar en vivo' : ' Consultar CUI');
    }

    if (refreshInput) {
        refreshInput.addEventListener('change', () => {
            if (!submitBtn.disabled) resetBtn();
        });
    }
    resetBtn();

    function buildSummaryMetrics(items) {
        const grid = el('div', null, 'veeduria-summary-metrics');
        for (const [label, value] of items) {
            const cell = el('div', null, 'veeduria-metric-cell');
            const strong = el('strong', formatValue(value));
            strong.title = formatValue(value);
            cell.append(el('span', label), strong);
            grid.append(cell);
        }
        return grid;
    }

    function buildRecordList(pairs) {
        const dl = el('dl', null, 'veeduria-record');
        for (const [label, value] of pairs) {
            dl.append(el('dt', label), el('dd', formatValue(value)));
        }
        return dl;
    }

    function buildTable(headers, rows, numericCols = []) {
        const wrap = el('div', null, 'veeduria-table-wrap');
        const table = el('table', null, 'veeduria-table');
        const thead = el('thead');
        const hr = el('tr');
        for (const col of headers) {
            hr.append(el('th', col, numericCols.includes(col) ? 'num' : undefined));
        }
        thead.append(hr);
        table.append(thead);

        const tbody = el('tbody');
        for (const row of rows) {
            const tr = el('tr');
            row.forEach((cellVal, idx) => {
                const isNum = numericCols.includes(headers[idx]);
                tr.append(el('td', cellVal, isNum ? 'num' : undefined));
            });
            tbody.append(tr);
        }
        table.append(tbody);
        wrap.append(table);
        return wrap;
    }

    function buildExpandableSection(franjaId, detailNodes = [], extraActions = []) {
        const actionsBar = el('div', null, 'veeduria-franja-actions');
        let morePanel = null;

        if (detailNodes.length > 0) {
            const panelId = `more-franja-${franjaId}`;
            morePanel = el('div', null, 'veeduria-more-panel');
            morePanel.id = panelId;
            morePanel.hidden = true;
            for (const node of detailNodes) {
                morePanel.append(node);
            }

            const btn = el('button', 'Ver más', 'veeduria-toggle-btn');
            btn.type = 'button';
            btn.setAttribute('aria-expanded', 'false');
            btn.setAttribute('aria-controls', panelId);
            btn.addEventListener('click', () => {
                const expanded = btn.getAttribute('aria-expanded') === 'true';
                btn.setAttribute('aria-expanded', expanded ? 'false' : 'true');
                btn.textContent = expanded ? 'Ver más' : 'Ver menos';
                morePanel.hidden = expanded;
            });
            actionsBar.append(btn);
        }

        for (const action of extraActions) {
            actionsBar.append(action);
        }

        return { actionsBar, morePanel };
    }

    async function fetchJsonWithTimeout(url, timeoutMs = 60000) {
        const controller = new AbortController();
        const timer = setTimeout(() => controller.abort(), timeoutMs);
        try {
            const res = await fetch(url, {
                cache: 'no-store',
                headers: { Accept: 'application/json' },
                signal: controller.signal,
            });
            const data = await res.json().catch(() => ({}));
            return { res, data };
        } finally {
            clearTimeout(timer);
        }
    }

    function renderFranjaProyectos(data) {
        const body = setFranjaState(
            'proyectos',
            data.resultado === 'sin_datos_confirmados' ? 'Sin datos confirmados' : 'Disponible',
            data.resultado === 'sin_datos_confirmados' ? 'warn' : 'ok'
        );
        body.replaceChildren();

        const pres = data.fuentes?.presupuesto;
        const mefData = data.fuentes?.mef?.datos?.[0] || null;
        const seaceCount = Array.isArray(data.fuentes?.seace?.datos) ? data.fuentes.seace.datos.length : 0;
        const t = pres?.detalle_presupuestal?.totales || null;
        const anio = pres?.anio_fiscal || data.anio_fiscal;

        if (t) {
            body.append(
                buildSummaryMetrics([
                    [`PIM ${anio} (S/)`, t.pim],
                    [`Devengado ${anio} (S/)`, t.devengado],
                    ['Avance (%)', t.avance_pct ?? 0],
                    mefData?.costo_actualizado_soles != null
                        ? ['Costo actualizado (S/)', mefData.costo_actualizado_soles]
                        : ['Devengado acumulado (S/)', pres?.datos?.[0]?.devengado_acumulado_soles],
                ])
            );

            const pct = Math.max(0, Math.min(100, Number(t.avance_pct || 0)));
            const progressWrap = el('div', null, 'veeduria-progress-wrap');
            const track = el('div', null, 'veeduria-progress-track');
            const fill = el('div', null, 'veeduria-progress-fill');
            fill.style.width = `${pct}%`;
            track.append(fill);
            progressWrap.append(track);
            body.append(progressWrap);
        }

        const controlCount = Array.isArray(data.fuentes?.control?.datos) ? data.fuentes.control.datos.length : 0;
        const seaceFuente = data.fuentes?.seace;
        const seaceResumen = seaceFuente?.estado === 'ok'
            ? `${seaceCount} contrato(s) en SEACE`
            : `SEACE: ${states[seaceFuente?.estado] || 'no disponible'}`;
        const origenPres = pres?.fallback_aplicado ? 'MEF SSI (respaldo)' : 'Consulta Amigable';
        const resumenLine = [
            `Fuente: ${origenPres}`,
            mefData?.estado ? `Estado SSI: ${mefData.estado}` : null,
            seaceResumen,
            controlCount > 0 ? `${controlCount} informe(s) en Contraloría` : null,
        ].filter(Boolean).join(' · ');
        body.append(el('p', resumenLine, 'veeduria-meta'));

        const detailNodes = [];

        if (t) {
            if (pres.fallback_motivo) {
                detailNodes.push(el('p', pres.fallback_motivo, 'veeduria-note'));
            }

            const kpis = el('div', null, 'veeduria-budget-kpis');
            const extraKpis = [
                ['PIA (S/)', t.pia],
                ['Certificación (S/)', t.certificacion],
                ['Comp. Anual (S/)', t.compromiso_anual],
            ];
            if (t.compromiso_mensual !== null && t.compromiso_mensual !== undefined) {
                extraKpis.push(['Comp. Mensual (S/)', t.compromiso_mensual]);
            }
            if (t.girado !== null && t.girado !== undefined) {
                extraKpis.push(['Girado (S/)', t.girado]);
            }
            const devAcum = pres?.datos?.[0]?.devengado_acumulado_soles;
            if (devAcum !== null && devAcum !== undefined) {
                extraKpis.push(['Devengado acumulado (S/)', devAcum]);
            }
            const girAcum = pres?.detalle_presupuestal?.girado_acumulado;
            if (girAcum !== null && girAcum !== undefined) {
                extraKpis.push(['Girado acumulado (S/)', girAcum]);
            }
            const pIni = pres?.detalle_presupuestal?.periodo_primer_devengado;
            const pFin = pres?.detalle_presupuestal?.periodo_ultimo_devengado;
            if (pIni || pFin) {
                const fmtPeriodo = (raw) => (/^\d{6}$/.test(String(raw || '')) ? `${String(raw).slice(0, 4)}-${String(raw).slice(4, 6)}` : raw);
                extraKpis.push(['Periodo ejecución', `${pIni ? fmtPeriodo(pIni) : '?'} → ${pFin ? fmtPeriodo(pFin) : '?'}`]);
            }
            for (const [label, val] of extraKpis) {
                const box = el('div', null, 'veeduria-kpi');
                box.append(el('span', label), el('strong', formatValue(val)));
                kpis.append(box);
            }
            detailNodes.push(kpis);

            const cadenas = pres.detalle_presupuestal.cadenas_funcionales;
            if (cadenas) {
                for (const [key, title] of [
                    ['niveles', 'Nivel de Gobierno'],
                    ['funciones', 'Funciones'],
                    ['divisiones', 'Divisiones funcionales'],
                    ['grupos', 'Grupos funcionales'],
                    ['actividades', 'Actividades / Acciones / Obras'],
                ]) {
                    const rows = cadenas[key] || [];
                    if (!rows.length) continue;

                    const section = el('div', null, 'veeduria-table-section');
                    section.append(el('p', title, 'veeduria-eyebrow'));
                    section.append(
                        buildTable(
                            ['Código', 'Descripción', 'PIA', 'PIM', 'Devengado', 'Avance %'],
                            rows.map((r) => [
                                r.codigo || '-',
                                r.descripcion || '-',
                                formatValue(r.pia),
                                formatValue(r.pim),
                                formatValue(r.devengado),
                                formatValue(r.avance_pct),
                            ]),
                            ['PIA', 'PIM', 'Devengado', 'Avance %']
                        )
                    );
                    detailNodes.push(section);
                }
            }
        }

        const subGrid = el('div', null, 'veeduria-subcards-grid');
        for (const id of ['mef', 'control', 'cuaderno']) {
            const f = data.fuentes?.[id];
            if (!f) continue;

            const card = el('article', null, 'veeduria-source-card');
            const head = el('div', null, 'veeduria-card-head');

            const titleWrap = el('div', null, 'veeduria-source-title');
            const iconBox = el('span', null, 'veeduria-source-icon');
            const icon = el('i', null, `fas ${sourceIcons[id] || 'fa-database'}`);
            icon.setAttribute('aria-hidden', 'true');
            iconBox.append(icon);
            titleWrap.append(iconBox, el('h3', f.nombre));
            head.append(titleWrap);

            const cls = f.estado === 'ok'
                ? 'badge-ok'
                : (['bloqueado', 'no_disponible'].includes(f.estado) ? 'badge-err' : 'badge-warn');
            head.append(el('span', states[f.estado] || f.estado, `veeduria-badge ${cls}`));
            card.append(head);

            const rows = Array.isArray(f.datos) ? f.datos : [];
            const cardFields = fields[id] || [];
            for (const row of rows) {
                if (id === 'control') {
                    const pairs = [
                        ['Informe', row.numero_informe],
                        ['Modalidad', row.modalidad],
                        ['Entidad', row.entidad],
                        ['Título', row.titulo],
                        ['Publicación', row.fecha_publicacion],
                    ].filter(([, val]) => val !== null && val !== undefined && val !== '');
                    card.append(buildRecordList(pairs));

                    if (row.pdf_informe || row.pdf_resumen) {
                        const pdfLinks = el('div', null, 'veeduria-pdf-links');
                        if (row.pdf_informe) {
                            pdfLinks.append(extLink('Ver informe PDF', row.pdf_informe));
                        }
                        if (row.pdf_resumen) {
                            pdfLinks.append(extLink('Ver resumen ejecutivo', row.pdf_resumen));
                        }
                        card.append(pdfLinks);
                    }
                } else {
                    card.append(
                        buildRecordList(
                            cardFields.map((key) => [labels[key] || key, row[key]])
                        )
                    );
                }
            }

            if (f.mensaje) {
                card.append(el('p', f.mensaje, 'veeduria-note'));
            } else if (rows.length === 0) {
                card.append(el('p', 'Sin registros disponibles para este CUI.', 'veeduria-note'));
            }
            if (f.url) {
                const linkLabel = id === 'cuaderno'
                    ? 'Abrir buscador oficial (reCAPTCHA)'
                    : 'Ir al portal oficial';
                card.append(extLink(linkLabel, f.url));
            }
            subGrid.append(card);
        }
        if (subGrid.childNodes.length) {
            detailNodes.push(subGrid);
        }

        const extraLinks = [];
        const portalCa = pres?.consulta_url && pres.consulta_url.includes('mineco.gob.pe')
            ? pres.consulta_url
            : (pres?.url || 'https://apps5.mineco.gob.pe/transparencia/Navegador/default.aspx');
        extraLinks.push(extLink('Abrir en Consulta Amigable (MEF)', portalCa));

        const { actionsBar, morePanel } = buildExpandableSection('proyectos', detailNodes, extraLinks);
        body.append(actionsBar);
        if (morePanel) body.append(morePanel);
    }

    function renderFranjaInfobras(data, httpStatus) {
        const portalUrl = 'https://infobras.contraloria.gob.pe/infobrasweb';
        const status = data?.status || (httpStatus >= 500 ? 'error' : 'sin_resultados');

        if (status === 'success' && Array.isArray(data.data) && data.data.length > 0) {
            const total = data.total_obras || data.data.length;
            const body = setFranjaState('infobras', `${total} obra(s)`, 'ok');
            body.replaceChildren();

            const first = data.data[0];
            body.append(
                buildSummaryMetrics([
                    ['Estado', first.estado],
                    ['Avance físico', first.avance_fisico],
                    ['Monto', first.monto],
                    ['Contratista', first.contratista],
                ])
            );
            body.append(
                el(
                    'p',
                    total > 1
                        ? `${first.nombre_obra || 'Obra registrada'} (y ${total - 1} obra(s) adicional(es)).`
                        : (first.nombre_obra || data.message),
                    'veeduria-meta'
                )
            );

            const list = el('div', null, 'veeduria-obra-list');
            for (const obra of data.data) {
                const card = el('article', null, 'veeduria-obra-card');
                const head = el('div', null, 'veeduria-card-head');
                head.append(el('h3', obra.nombre_obra || `Obra INFOBRAS ${obra.codigo_infobras || ''}`));
                if (obra.estado) {
                    head.append(el('span', obra.estado, 'veeduria-badge badge-ok'));
                }
                card.append(head);

                const ubicacion = [obra.departamento, obra.provincia, obra.distrito].filter(Boolean).join(' / ');
                const obraFields = [
                    ['Código INFOBRAS', obra.codigo_infobras],
                    ['Entidad', obra.entidad],
                    ['Contratista', obra.contratista],
                    ['Modalidad', obra.modalidad],
                    ['Monto', obra.monto],
                    ['Avance físico', obra.avance_fisico],
                    ['Ubicación', ubicacion || obra.ubicacion],
                    ['Fecha inicio / fin', [obra.fecha_inicio, obra.fecha_fin].filter(Boolean).join(' → ')],
                ];
                const detailsGrid = el('div', null, 'veeduria-obra-details-grid');
                for (const [label, value] of obraFields) {
                    const cell = el('div', null, 'veeduria-obra-field');
                    cell.append(el('span', label), el('strong', formatValue(value)));
                    detailsGrid.append(cell);
                }
                card.append(detailsGrid);

                const linkUrl = obra.codigo_infobras
                    ? `https://infobras.contraloria.gob.pe/InfobrasWeb/Mapa/Obra?Id=${encodeURIComponent(obra.codigo_infobras)}`
                    : portalUrl;
                card.append(extLink('Ver ficha en INFOBRAS', linkUrl));
                list.append(card);
            }

            const { actionsBar, morePanel } = buildExpandableSection(
                'infobras',
                [list],
                [extLink('Ir al portal INFOBRAS', portalUrl)]
            );
            body.append(actionsBar);
            if (morePanel) body.append(morePanel);
            return;
        }

        const badgeMap = {
            not_found: ['Sin obras', 'warn'],
            blocked: ['Acceso restringido', 'err'],
            timeout: ['Tiempo excedido', 'err'],
        };
        const [badgeText, badgeType] = badgeMap[status] || ['No disponible', 'warn'];
        const body = setFranjaState('infobras', badgeText, badgeType);
        body.replaceChildren(
            el('p', data?.message || 'No se encontraron fichas de obra en INFOBRAS para este CUI.', 'veeduria-note')
        );
        const { actionsBar } = buildExpandableSection(
            'infobras',
            [],
            [extLink('Consultar manualmente en INFOBRAS', portalUrl)]
        );
        body.append(actionsBar);
    }

    function renderFranjaOece(res, data, searchedId, fallbackProveedores = []) {
        const localOece = `${oeceUrl}?cui=${encodeURIComponent(searchedId)}`;

        if (!res?.ok || !data?.success || !data?.data) {
            if (Array.isArray(fallbackProveedores) && fallbackProveedores.length > 0) {
                const first = fallbackProveedores[0];
                const resolvedId = first.ruc || searchedId;
                const portalOece = buildOecePortalUrl(resolvedId);
                const body = setFranjaState('oece', 'Parcial (respaldo OECE)', 'warn');
                body.replaceChildren();
                body.append(
                    buildSummaryMetrics([
                        ['Proveedores vinculados', fallbackProveedores.length],
                        ['RUC', first.ruc],
                        ['Razón social', first.razon_social],
                        ['Apto para contratar', first.apto_para_contratar],
                    ])
                );
                body.append(
                    el(
                        'p',
                        data?.message || 'No se pudo cargar la ficha extendida desde OECE; se muestran los datos básicos verificados desde el proyecto.',
                        'veeduria-note'
                    )
                );

                const detailNodes = [
                    buildTable(
                        ['RUC', 'Razón social', 'Registro vigente', 'Apto contratar', 'Consorcio'],
                        fallbackProveedores.map((p) => [
                            p.ruc || '-',
                            p.razon_social || '-',
                            formatValue(p.registro_vigente),
                            formatValue(p.apto_para_contratar),
                            formatValue(p.es_consorcio),
                        ])
                    ),
                ];

                const { actionsBar, morePanel } = buildExpandableSection(
                    'oece',
                    detailNodes,
                    [
                        extLink('Ver ficha en módulo OECE', `${oeceUrl}?cui=${encodeURIComponent(resolvedId)}`),
                        extLink('Ir al portal oficial OECE', portalOece),
                    ]
                );
                body.append(actionsBar);
                if (morePanel) body.append(morePanel);
                return;
            }

            const portalOece = buildOecePortalUrl(searchedId);
            const body = setFranjaState('oece', res?.status === 404 ? 'Sin resultados' : 'No disponible', 'warn');
            body.replaceChildren(
                el('p', data?.message || `No se encontraron datos en OECE para el identificador ${searchedId}.`, 'veeduria-note')
            );
            const { actionsBar } = buildExpandableSection(
                'oece',
                [],
                [
                    extLink('Consultar en módulo OECE', localOece),
                    extLink('Ir al portal oficial OECE', portalOece),
                ]
            );
            body.append(actionsBar);
            return;
        }

        const d = data.data;
        const body = setFranjaState('oece', 'Disponible', 'ok');
        body.replaceChildren();

        const detailNodes = [];
        let resolvedPortalId = searchedId;

        if (d.tipo_resultado === 'lista' && Array.isArray(d.proveedores)) {
            const first = d.proveedores[0] || {};
            resolvedPortalId = first.ruc || first.codigo_proveedor || searchedId;
            body.append(
                buildSummaryMetrics([
                    ['Proveedores encontrados', d.proveedores.length],
                    ['Principal', first.razon_social],
                    ['RUC', first.ruc || first.codigo_proveedor],
                    ['Apto contratar', first.apto_contratar !== undefined ? Boolean(first.apto_contratar) : null],
                ])
            );
            detailNodes.push(
                buildTable(
                    ['RUC', 'Razón social', 'Habilitado', 'Apto contratar', 'Entidad contratante', 'Monto'],
                    d.proveedores.map((p) => [
                        p.ruc || p.codigo_proveedor || '-',
                        p.razon_social || '-',
                        p.habilitado ? 'Sí' : 'No',
                        p.apto_contratar ? 'Sí' : 'No',
                        p.entidad_contratante || '-',
                        p.monto || '-',
                    ])
                )
            );
        } else {
            resolvedPortalId = d.proveedor?.ruc || d.proveedor?.codigo || d.cui || searchedId;
            const sancionesCount = Array.isArray(d.antecedentes?.sanciones) ? d.antecedentes.sanciones.length : 0;
            body.append(
                buildSummaryMetrics([
                    ['Razón social', d.proveedor?.razon_social],
                    ['RUC / Código', resolvedPortalId],
                    ['Apto para contratar', d.proveedor ? Boolean(d.proveedor.apto_contratar) : null],
                    ['Sanciones', sancionesCount],
                ])
            );

            const grid = el('div', null, 'veeduria-oece-grid');
            if (d.proveedor) {
                const provCard = el('article', null, 'veeduria-source-card');
                provCard.append(el('h3', 'Ficha del Proveedor (OECE)'));
                provCard.append(
                    buildRecordList([
                        ['Razón social', d.proveedor.razon_social],
                        ['RUC / Código', resolvedPortalId],
                        ['Habilitado', Boolean(d.proveedor.habilitado)],
                        ['Apto para contratar', Boolean(d.proveedor.apto_contratar)],
                        ['Teléfonos', (d.proveedor.telefonos || []).join(', ')],
                        ['Correos', (d.proveedor.emails || []).join(', ')],
                    ])
                );
                grid.append(provCard);
            }

            if (d.sunat && Object.keys(d.sunat).length) {
                const sunatCard = el('article', null, 'veeduria-source-card');
                sunatCard.append(el('h3', 'Datos SUNAT'));
                sunatCard.append(
                    buildRecordList([
                        ['Estado', d.sunat.estado],
                        ['Condición', d.sunat.condicion],
                        ['Tipo empresa', d.sunat.tipo_empresa],
                        ['Ubicación', [d.sunat.departamento, d.sunat.provincia, d.sunat.distrito].filter(Boolean).join(' / ')],
                    ])
                );
                grid.append(sunatCard);
            }

            if (d.antecedentes && Object.keys(d.antecedentes).length) {
                const antCard = el('article', null, 'veeduria-source-card');
                antCard.append(el('h3', 'Antecedentes y Sanciones'));
                antCard.append(
                    buildRecordList([
                        ['Sanciones', (d.antecedentes.sanciones || []).length],
                        ['Medidas cautelares', (d.antecedentes.medidas_cautelares || []).length],
                        ['Inhab. judiciales', (d.antecedentes.inhabilitaciones_judiciales || []).length],
                        ['Inhab. administrativas', (d.antecedentes.inhabilitaciones_administrativas || []).length],
                        ['Penalidades', (d.antecedentes.penalidades || []).length],
                    ])
                );
                grid.append(antCard);
            }
            if (grid.childNodes.length) detailNodes.push(grid);
        }

        const portalOece = buildOecePortalUrl(resolvedPortalId);
        const { actionsBar, morePanel } = buildExpandableSection(
            'oece',
            detailNodes,
            [
                extLink('Ver ficha en módulo OECE', `${oeceUrl}?cui=${encodeURIComponent(resolvedPortalId)}`),
                extLink('Ir al portal oficial OECE', portalOece),
            ]
        );
        body.append(actionsBar);
        if (morePanel) body.append(morePanel);
    }

    const SEACE_DEPT_COORDS = {
        AMAZONAS: [-6.2317, -77.8690, 'Amazonas'],
        ANCASH: [-9.5261, -77.5288, 'Áncash'],
        APURIMAC: [-13.6339, -72.8814, 'Apurímac'],
        AREQUIPA: [-16.4090, -71.5375, 'Arequipa'],
        AYACUCHO: [-13.1631, -74.2236, 'Ayacucho'],
        CAJAMARCA: [-7.1617, -78.5128, 'Cajamarca'],
        CALLAO: [-12.0566, -77.1181, 'Callao'],
        CUSCO: [-13.5319, -71.9675, 'Cusco'],
        HUANCAVELICA: [-12.7862, -74.9764, 'Huancavelica'],
        HUANUCO: [-9.9306, -76.2422, 'Huánuco'],
        ICA: [-14.0678, -75.7286, 'Ica'],
        JUNIN: [-12.0651, -75.2049, 'Junín'],
        'LA LIBERTAD': [-8.1116, -79.0288, 'La Libertad'],
        LAMBAYEQUE: [-6.7714, -79.8409, 'Lambayeque'],
        LIMA: [-12.0464, -77.0428, 'Lima'],
        LORETO: [-3.7491, -73.2538, 'Loreto'],
        'MADRE DE DIOS': [-12.5933, -69.1891, 'Madre de Dios'],
        MOQUEGUA: [-17.1933, -70.9356, 'Moquegua'],
        PASCO: [-10.6836, -76.2567, 'Pasco'],
        PIURA: [-5.1945, -80.6328, 'Piura'],
        PUNO: [-15.8402, -70.0219, 'Puno'],
        'SAN MARTIN': [-6.0342, -76.9717, 'San Martín'],
        TACNA: [-18.0146, -70.2536, 'Tacna'],
        TUMBES: [-3.5669, -80.4515, 'Tumbes'],
        UCAYALI: [-8.3791, -74.5539, 'Ucayali'],
    };

    let seaceMapInstance = null;

    function normalizarGeo(texto) {
        if (!texto) return '';
        return String(texto)
            .normalize('NFKD')
            .replace(/[\u0300-\u036f]/g, '')
            .toUpperCase()
            .replace(/[^A-Z0-9 ]+/g, ' ')
            .replace(/\s+/g, ' ')
            .trim();
    }

    function resolverUbicacionProyecto(data) {
        const p = data?.proyecto || {};
        const lat = Number(p.lat ?? p.latitud);
        const lon = Number(p.lon ?? p.lng ?? p.longitud);
        if (Number.isFinite(lat) && Number.isFinite(lon) && lat !== 0 && lon !== 0) {
            return { lat, lon, zoom: 13, label: p.departamento || 'Ubicación exacta', exacta: true };
        }

        const candidatos = [p.departamento, p.nombre, p.entidad].map(normalizarGeo).filter(Boolean);
        for (const texto of candidatos) {
            if (SEACE_DEPT_COORDS[texto]) {
                const [dLat, dLon, label] = SEACE_DEPT_COORDS[texto];
                return { lat: dLat, lon: dLon, zoom: 9, label, exacta: false };
            }
            for (const [key, [dLat, dLon, label]] of Object.entries(SEACE_DEPT_COORDS)) {
                if (texto.includes(key)) {
                    return { lat: dLat, lon: dLon, zoom: 9, label, exacta: false };
                }
            }
        }
        return null;
    }

    function appendSeaceMapa(body, fullData) {
        if (typeof window.L === 'undefined' || !fullData) return;
        const ubi = resolverUbicacionProyecto(fullData);
        if (!ubi) return;

        if (seaceMapInstance) {
            seaceMapInstance.remove();
            seaceMapInstance = null;
        }

        // ── Etiqueta discreta sobre el mapa ──────────────────────────────
        const label = el(
            'p',
            ubi.exacta ? `Ubicación del proyecto · ${ubi.label}` : `Ubicación referencial · ${ubi.label}`,
            'veeduria-note'
        );
        label.style.cssText = 'margin-top:14px;margin-bottom:6px;color:#7a9a8a;font-size:11px;letter-spacing:0.02em;';

        // ── Contenedor del mapa ───────────────────────────────────────────
        const mapDiv = document.createElement('div');
        mapDiv.id = 'seace-mapa';
        mapDiv.style.cssText = [
            'width:100%',
            'height:280px',
            'border-radius:10px',
            'overflow:hidden',
            'border:1px solid #dde8e2',
            'box-shadow:0 2px 12px rgba(42,96,73,0.08)',
            'margin-bottom:10px',
        ].join(';');

        body.append(label, mapDiv);

        // ── Mapa Leaflet ──────────────────────────────────────────────────
        seaceMapInstance = window.L.map(mapDiv, {
            center: [ubi.lat, ubi.lon],
            zoom: ubi.zoom,
            zoomControl: true,
            scrollWheelZoom: false,
            attributionControl: true,
        });

        window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
        }).addTo(seaceMapInstance);

        // ── Marcador SVG custom ───────────────────────────────────────────
        const markerHtml = `
            <svg xmlns="http://www.w3.org/2000/svg" width="26" height="38" viewBox="0 0 26 38">
                <path d="M13 0C5.82 0 0 5.82 0 13c0 9.75 13 25 13 25S26 22.75 26 13C26 5.82 20.18 0 13 0z"
                      fill="#2a6049" stroke="rgba(255,255,255,0.7)" stroke-width="1.5"/>
                <circle cx="13" cy="13" r="5.5" fill="#fff"/>
            </svg>`;
        const markerIcon = window.L.divIcon({
            html: markerHtml,
            className: '',
            iconSize: [26, 38],
            iconAnchor: [13, 38],
            popupAnchor: [0, -40],
        });

        const marker = window.L.marker([ubi.lat, ubi.lon], { icon: markerIcon }).addTo(seaceMapInstance);

        // ── Popup limpio ──────────────────────────────────────────────────
        const nombre = fullData.proyecto?.nombre || `CUI ${fullData.cui}`;
        const entidad = fullData.proyecto?.entidad || '';

        const popup = document.createElement('div');
        popup.style.cssText = 'font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;padding:2px 0;min-width:160px;max-width:240px;';

        const popupNombre = document.createElement('div');
        popupNombre.style.cssText = 'font-size:12px;font-weight:600;color:#1a3a2a;line-height:1.4;margin-bottom:4px;';
        popupNombre.textContent = nombre;
        popup.append(popupNombre);

        if (entidad) {
            const popupEnt = document.createElement('div');
            popupEnt.style.cssText = 'font-size:11px;color:#526960;margin-bottom:5px;';
            popupEnt.textContent = entidad;
            popup.append(popupEnt);
        }

        const popupCui = document.createElement('div');
        popupCui.style.cssText = 'font-size:10px;color:#9ab5aa;border-top:1px solid #e8f0ec;padding-top:4px;margin-top:2px;';
        popupCui.textContent = `CUI ${fullData.cui}${ubi.exacta ? '' : ' · referencial'}`;
        popup.append(popupCui);

        marker.bindPopup(popup, { maxWidth: 260, className: 'seace-popup' }).openPopup();

        setTimeout(() => seaceMapInstance && seaceMapInstance.invalidateSize(), 100);
    }

    function renderFranjaSeace(fuente, fullData = null) {
        const portalUrl = 'https://prod2.seace.gob.pe/seacebus-uiwd-pub/buscadorPublico/buscadorPublico.xhtml';
        const url = fuente?.url || portalUrl;
        const estado = fuente?.estado || 'sin_resultados';
        const rows = Array.isArray(fuente?.datos) ? fuente.datos : [];

        if (!fuente) {
            const body = setFranjaState('seace', 'No consultado', 'warn');
            body.replaceChildren(el(
                'p',
                'La respuesta no incluyó datos de SEACE. Vuelve a consultar marcando "Actualizar" para obtenerlos.',
                'veeduria-note'
            ));
            const { actionsBar } = buildExpandableSection(
                'seace',
                [],
                [extLink('Abrir buscador oficial SEACE', url)]
            );
            body.append(actionsBar);
            return;
        }

        if (estado === 'ok' && rows.length > 0) {
            const body = setFranjaState('seace', `${rows.length} contrato(s)`, 'ok');
            body.replaceChildren();

            const procesos = new Map();
            let montoTotal = 0;
            for (const row of rows) {
                const key = row.nomenclatura
                    || (row.convocatoria ? `convocatoria:${row.convocatoria}` : null)
                    || `contrato:${row.numero_contrato || procesos.size}`;
                if (!procesos.has(key)) {
                    procesos.set(key, {
                        nomenclatura: row.nomenclatura,
                        convocatoria: row.convocatoria,
                        fecha: row.fecha_convocatoria,
                        objeto: row.objeto,
                        descripcion: row.descripcion_proceso,
                        contratos: [],
                    });
                }
                procesos.get(key).contratos.push(row);
                montoTotal += Number(row.monto_contrato_soles || 0);
            }

            const objetos = [...new Set(rows.map((r) => r.objeto).filter(Boolean))];
            body.append(
                buildSummaryMetrics([
                    ['Procesos de selección', procesos.size],
                    ['Contratos suscritos', rows.length],
                    ['Monto contractual (S/)', montoTotal],
                    ['Objeto', objetos.length ? objetos.join(' / ') : null],
                ])
            );

            const meta = [
                fuente?.snip ? `SNIP ${fuente.snip}` : null,
                fuente?.entidad || null,
                'Vinculado al CUI por el código SNIP del SSI-MEF',
            ].filter(Boolean).join(' · ');
            body.append(el('p', meta, 'veeduria-meta'));
            body.append(el(
                'p',
                'SEACE muestra los contratos suscritos. Un proceso sin contrato publicado no aparecerá aquí; verifícalo en el buscador oficial.',
                'veeduria-note'
            ));

            const detailNodes = [];
            for (const proceso of procesos.values()) {
                const section = el('div', null, 'veeduria-table-section');
                const titulo = [proceso.nomenclatura, proceso.fecha].filter(Boolean).join(' · ');
                section.append(el('p', titulo || 'Proceso de selección sin nomenclatura publicada', 'veeduria-eyebrow'));

                const descripcion = proceso.descripcion || 'Descripción del proceso no informada por SEACE.';
                section.append(el('p', descripcion, 'veeduria-note'));

                const wrap = el('div', null, 'veeduria-table-wrap');
                const table = el('table', null, 'veeduria-table');
                const thead = el('thead');
                const headRow = el('tr');
                for (const col of ['Contrato', 'Contratista', 'Monto (S/)', 'Suscripción', 'Documento']) {
                    headRow.append(el('th', col, col === 'Monto (S/)' ? 'num' : undefined));
                }
                thead.append(headRow);
                table.append(thead);

                const tbody = el('tbody');
                for (const contrato of proceso.contratos) {
                    const tr = el('tr');
                    tr.append(
                        el('td', contrato.numero_contrato || 'No informado'),
                        el('td', contrato.contratista || 'No informado'),
                        el('td', formatValue(contrato.monto_contrato_soles), 'num'),
                        el('td', contrato.fecha_suscripcion || 'No informado')
                    );
                    const tdDoc = el('td');
                    if (contrato.url_contrato) {
                        tdDoc.append(extLink('Ver contrato PDF', contrato.url_contrato));
                    } else {
                        tdDoc.textContent = 'No publicado';
                    }
                    tr.append(tdDoc);
                    tbody.append(tr);

                    if (contrato.descripcion_item) {
                        const itemRow = el('tr');
                        const itemCell = el('td', `Ítem: ${contrato.descripcion_item}`, 'veeduria-note');
                        itemCell.colSpan = 5;
                        itemRow.append(itemCell);
                        tbody.append(itemRow);
                    }
                }
                table.append(tbody);
                wrap.append(table);
                section.append(wrap);
                detailNodes.push(section);
            }

            appendSeaceMapa(body, fullData);
            const { actionsBar, morePanel } = buildExpandableSection(
                'seace',
                detailNodes,
                [extLink('Abrir buscador oficial SEACE', url)]
            );
            body.append(actionsBar);
            if (morePanel) body.append(morePanel);
            return;
        }

        if (estado === 'sin_resultados') {
            const body = setFranjaState('seace', 'Sin contratos', 'warn');
            body.replaceChildren(el(
                'p',
                fuente?.mensaje || 'SEACE no registra contratos suscritos para el código SNIP de este CUI.',
                'veeduria-note'
            ));
            appendSeaceMapa(body, fullData);
            const { actionsBar } = buildExpandableSection(
                'seace',
                [],
                [extLink('Abrir buscador oficial SEACE', url)]
            );
            body.append(actionsBar);
            return;
        }

        const badgeType = ['bloqueado', 'no_disponible'].includes(estado) ? 'err' : 'warn';
        const body = setFranjaState('seace', states[estado] || 'No disponible', badgeType);
        body.replaceChildren(el(
            'p',
            fuente?.mensaje || 'No se pudo consultar SEACE en este momento. Esto no significa que el proyecto carezca de contratos.',
            'veeduria-note'
        ));
        appendSeaceMapa(body, fullData);
        const { actionsBar } = buildExpandableSection(
            'seace',
            [],
            [extLink('Abrir buscador oficial SEACE', url)]
        );
        body.append(actionsBar);
    }

    function renderFranjaDeclaraciones(data, entidadMatched, entidadOriginal, anioConsultado) {
        const djiItems = Array.isArray(data?.datos) ? data.datos : [];
        const total = data?.paginacion?.total ?? djiItems.length;
        const body = setFranjaState(
            'declaraciones',
            total > 0 ? `${total} registro(s)` : 'Sin registros locales',
            total > 0 ? 'ok' : 'warn'
        );
        body.replaceChildren();

        const anioText = anioConsultado ? ` (${anioConsultado})` : ' (histórico disponible)';
        body.append(
            el(
                'p',
                `${entidadMatched}${anioText}: ${total} declaración(es) jurada(s) asociada(s) a la entidad ejecutora (${entidadOriginal}).`,
                'veeduria-note'
            )
        );

        const formatRows = (items) => items.map((item) => [
            item.codigo_ddjj || '-',
            [item.nombres, item.apellido_paterno, item.apellido_materno].filter(Boolean).join(' ') || '-',
            item.cargo || '-',
            item.fecha_presentacion || '-',
            item.entidad || '-',
        ]);

        if (djiItems.length > 0) {
            body.append(
                buildTable(
                    ['Declarante', 'Cargo', 'Presentación'],
                    djiItems.slice(0, 3).map((item) => [
                        [item.nombres, item.apellido_paterno, item.apellido_materno].filter(Boolean).join(' ') || '-',
                        item.cargo || '-',
                        item.fecha_presentacion || '-',
                    ])
                )
            );
        }

        const detailNodes = [];
        detailNodes.push(
            el(
                'p',
                'Estándar 3 (Ley N.° 31227): cruza estas DJI de los 14 cargos clave vinculados a contrataciones públicas con los socios, accionistas, representantes y órganos de administración del contratista en su Ficha Única de OECE.',
                'veeduria-note'
            )
        );
        if (djiItems.length > 3 || data?.fuente?.actualizado_al) {
            if (djiItems.length > 0) {
                detailNodes.push(
                    buildTable(
                        ['Código DDJJ', 'Declarante', 'Cargo', 'Presentación', 'Entidad'],
                        formatRows(djiItems)
                    )
                );
            }
            if (data?.fuente?.actualizado_al) {
                detailNodes.push(el('p', `Corte oficial Contraloría al ${data.fuente.actualizado_al}.`, 'veeduria-meta'));
            }
        }

        const { actionsBar, morePanel } = buildExpandableSection(
            'declaraciones',
            detailNodes,
            [
                extLink('Ver declaraciones y mapa', declaracionesUrl),
                extLink('Portal DJI Contraloría', 'https://appdji.contraloria.gob.pe/djic/'),
            ]
        );
        body.append(actionsBar);
        if (morePanel) body.append(morePanel);
    }

    function renderFranjaMefApi(data) {
        const body = setFranjaState('mef-api', 'Disponible', 'ok');
        body.replaceChildren();

        const sit = data.estado_situacional_y_riesgos || {};
        body.append(
            buildSummaryMetrics([
                ['Estado situacional', sit.estado_situacional || data.ssi_resumen?.estado],
                ['Obra paralizada', sit.obra_paralizada],
                ['Riesgos reportados', Array.isArray(sit.riesgos) ? sit.riesgos.length : 0],
                ['Avance físico (%)', data.ssi_resumen?.avance_fisico],
            ])
        );

        const grid = el('div', null, 'veeduria-subcards-grid');
        if (data.ssi_resumen) {
            const card = el('article', null, 'veeduria-source-card');
            card.append(el('h3', 'Resumen Datos Abiertos SSI'));
            card.append(
                buildRecordList([
                    ['Estado', data.ssi_resumen.estado],
                    ['Situación', data.ssi_resumen.situacion],
                    ['Costo actualizado', data.ssi_resumen.costo_actualizado],
                    ['Devengado acumulado', data.ssi_resumen.devengado_acumulado],
                    ['Avance físico (%)', data.ssi_resumen.avance_fisico],
                ])
            );
            grid.append(card);
        }

        if (data.estado_situacional_y_riesgos) {
            const card = el('article', null, 'veeduria-source-card');
            card.append(el('h3', 'Estado Situacional F12B y Riesgos'));
            card.append(
                buildRecordList([
                    ['Último periodo F12B', sit.ultimo_periodo_f12b],
                    ['Estado situacional', sit.estado_situacional],
                    ['Obra paralizada', sit.obra_paralizada],
                    ['Riesgos reportados', Array.isArray(sit.riesgos) ? sit.riesgos.length : 0],
                ])
            );
            grid.append(card);
        }

        const detailNodes = grid.childNodes.length ? [grid] : [];
        const { actionsBar, morePanel } = buildExpandableSection('mef-api', detailNodes);
        body.append(actionsBar);
        if (morePanel) body.append(morePanel);
    }

    function renderFranjaEstandares(cui, proyectosData, infobrasData, oeceData, djiTotal) {
        const body = setFranjaState('estandares', 'Matriz lista', 'ok');
        body.replaceChildren();

        const tieneMef = (proyectosData?.fuentes?.mef?.datos || []).length > 0 || proyectosData?.fuentes?.presupuesto?.estado === 'ok';
        const contratos = proyectosData?.fuentes?.seace?.datos || [];
        const informes = proyectosData?.fuentes?.control?.datos || [];
        const obras = infobrasData?.data || [];
        const tieneOece = Boolean(oeceData?.success && oeceData?.data);

        const matrizBase = [
            {
                id: 'E1',
                estandar: 'ETO con calidad, eficiencia y accesibilidad',
                fase: 'Actos preparatorios',
                a120: true,
                evidencia: tieneMef
                    ? 'Registro SSI-MEF disponible; verificar interferencias, terreno y Norma A.120 en ETO.'
                    : 'Sin datos SSI-MEF confirmados; validar ETO vía SEACE o SAIP.',
                estadoInicial: tieneMef ? 'SI-PARCIAL' : 'PENDIENTE',
            },
            {
                id: 'E2',
                estandar: 'Publicación oportuna y completa de convocatoria',
                fase: 'Selección',
                a120: true,
                evidencia: contratos.length > 0
                    ? `${contratos.length} contrato(s) en SEACE; revisar ETO completo, oficios OECE y bases con Norma A.120.`
                    : 'Verificar publicación completa del ETO y bases en SEACE.',
                estadoInicial: contratos.length > 0 ? 'SI-PARCIAL' : 'PENDIENTE',
            },
            {
                id: 'E3',
                estandar: 'Pluralidad de propuestas en procedimiento',
                fase: 'Selección',
                a120: false,
                evidencia: 'Confirmar en SEACE que existan ≥ 2 propuestas válidas en el acta de evaluación.',
                estadoInicial: 'PENDIENTE',
            },
            {
                id: 'E4',
                estandar: 'Suscripción de contrato, fianza SBS y JPRD',
                fase: 'Ejecución contractual',
                a120: false,
                evidencia: contratos.length > 0 || tieneOece
                    ? 'Contrato/proveedor identificado; validar fianza en SBS y cláusula JPRD en SEACE.'
                    : 'Verificar publicación de contrato (≤ 10 días), entidad emisora SBS y cláusula JPRD.',
                estadoInicial: contratos.length > 0 ? 'SI-PARCIAL' : 'PENDIENTE',
            },
            {
                id: 'E5',
                estandar: 'Supervisión permanente, cuaderno de obra y ruta PCD',
                fase: 'Ejecución contractual',
                a120: true,
                evidencia: obras.length > 0
                    ? `INFOBRAS registra ${obras.length} obra(s); verificar Cuaderno OECE, materiales y ruta accesible provisional.`
                    : 'Verificar supervisor vigente, Cuaderno de Obra OECE y ruta provisional accesible en campo.',
                estadoInicial: obras.length > 0 ? 'SI-PARCIAL' : 'PENDIENTE',
            },
            {
                id: 'E6',
                estandar: 'Adicionales y ampliaciones justificadas en plazo',
                fase: 'Ejecución contractual',
                a120: false,
                evidencia: informes.length > 0
                    ? `${informes.length} informe(s) CGR vinculado(s); revisar notificaciones (10/12 días hábiles).`
                    : 'Sin alertas indexadas por CUI en CGR; verificar resoluciones de adicionales/ampliaciones.',
                estadoInicial: 'PENDIENTE',
            },
            {
                id: 'E7',
                estandar: 'Corrección de situaciones adversas de la CGR',
                fase: 'Ejecución contractual',
                a120: false,
                evidencia: informes.length > 0
                    ? `Revisar ${informes.length} informe(s) CGR en Franja 01 y respuesta en ≤ 90 días (Directiva 013-2022).`
                    : 'Buscador CGR sin informes para este CUI; confirmar en portal oficial CGR.',
                estadoInicial: informes.length === 0 ? 'SI-PARCIAL' : 'PENDIENTE',
            },
            {
                id: 'E8',
                estandar: 'Recepción de obra conforme al ETO y con veeduría',
                fase: 'Ejecución contractual',
                a120: true,
                evidencia: obras.length > 0 && String(obras[0]?.estado || '').toUpperCase().includes('FINAL')
                    ? 'Obra figura finalizada en INFOBRAS; validar comité (20 días), acta y firma de veedor.'
                    : 'Verificar instalación del comité de recepción (≤ 20 días hábiles) y accesibilidad final A.120.',
                estadoInicial: 'PENDIENTE',
            },
        ];

        const evalValues = matrizBase.map((m) => m.estadoInicial);
        const metricsWrap = el('div');

        function refreshMetrics() {
            const totalCumplidos = evalValues.filter((v) => v === 'SI-TOTAL').length;
            const totalParciales = evalValues.filter((v) => v === 'SI-PARCIAL').length;
            const totalNo = evalValues.filter((v) => v === 'NO').length;
            const scorePct = Math.round(((totalCumplidos + totalParciales * 0.5) / evalValues.length) * 100);

            metricsWrap.replaceChildren(
                buildSummaryMetrics([
                    ['SI-TOTAL', `${totalCumplidos} / ${evalValues.length}`],
                    ['SI-PARCIAL', totalParciales],
                    ['NO cumple', totalNo],
                    ['Cumplimiento estimado', `${scorePct}%`],
                ])
            );

            const badge = document.getElementById('status-franja-estandares');
            if (badge) {
                badge.textContent = `${scorePct}% evaluado`;
                badge.className = `veeduria-badge ${scorePct >= 70 ? 'badge-ok' : 'badge-warn'}`;
            }
        }

        refreshMetrics();
        body.append(metricsWrap);

        const djiCrossNote = djiTotal !== null
            ? `Cruce Estándar 3 (DJI/OECE): ${djiTotal} declaración(es) locales encontradas para la entidad ejecutora; revisar posibles vínculos con socios del contratista.`
            : 'Cruce Estándar 3 (DJI/OECE): verificar en el buscador DJI de Contraloría contra la ficha OECE del contratista.';
        body.append(el('p', `${djiCrossNote} Despliega "Ver más" para registrar tu evaluación de campo virtual/presencial para el CUI ${cui}.`, 'veeduria-meta'));

        const tableWrap = el('div', null, 'veeduria-table-wrap');
        const table = el('table', null, 'veeduria-table');
        const thead = el('thead');
        const headRow = el('tr');
        for (const col of ['Estándar', 'Fase', 'Evidencia digital / Verificación', 'Estado veeduría']) {
            headRow.append(el('th', col));
        }
        thead.append(headRow);
        table.append(thead);

        const tbody = el('tbody');
        matrizBase.forEach((item, idx) => {
            const tr = el('tr');
            const tdName = el('td');
            const strong = el('strong', `${item.id}. ${item.estandar}`);
            tdName.append(strong);
            if (item.a120) {
                tdName.append(el('span', 'Norma A.120 PCD', 'veeduria-a120-tag'));
            }

            const tdFase = el('td', item.fase);
            const tdEv = el('td', item.evidencia);

            const tdEval = el('td');
            const select = el('select', null, 'veeduria-eval-select');
            select.setAttribute('aria-label', `Evaluación ${item.id}: ${item.estandar}`);
            for (const [optVal, optLabel] of [
                ['PENDIENTE', 'Por verificar'],
                ['SI-TOTAL', 'SI-TOTAL'],
                ['SI-PARCIAL', 'SI-PARCIAL'],
                ['NO', 'NO'],
            ]) {
                const opt = el('option', optLabel);
                opt.value = optVal;
                if (optVal === evalValues[idx]) opt.selected = true;
                select.append(opt);
            }
            select.addEventListener('change', () => {
                evalValues[idx] = select.value;
                refreshMetrics();
            });
            tdEval.append(select);

            tr.append(tdName, tdFase, tdEv, tdEval);
            tbody.append(tr);
        });
        table.append(tbody);
        tableWrap.append(table);

        const { actionsBar, morePanel } = buildExpandableSection(
            'estandares',
            [tableWrap],
            [
                extLink('Consultar guía completa en ¿Qué hacemos?', '/que-hacemos'),
                extLink('Verificar cartas fianza en SBS', 'https://www.sbs.gob.pe/sistema-financiero/relacion-de-empresas-que-se-encuentran-autorizadas-a-emitir-cartas-fianza'),
            ]
        );
        body.append(actionsBar);
        if (morePanel) body.append(morePanel);
    }

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const cui = cuiInput.value.trim();

        if (!/^[1-9][0-9]{6}$/.test(cui)) {
            setStatus('Ingresa un CUI válido de 7 dígitos (sin iniciar en 0, sin espacios ni letras).', 'error');
            cuiInput.focus();
            return;
        }

        const refresh = refreshInput.checked ? '1' : '0';

        submitBtn.disabled = true;
        submitBtn.replaceChildren();
        const spin = el('i', null, 'fas fa-spinner fa-spin');
        spin.setAttribute('aria-hidden', 'true');
        submitBtn.append(spin, ' Consultando...');

        projectPanel.hidden = true;
        franjasWrap.hidden = false;

        setStatus(`Consultando CUI ${cui} en las fuentes oficiales...`);
        setFranjaState('proyectos', 'Consultando...', 'loading', 'Detectando año fiscal y consultando Consulta Amigable (MEF), SSI y SEACE...');
        setFranjaState('infobras', 'Consultando...', 'loading', 'Consultando fichas de obra en INFOBRAS...');
        setFranjaState('oece', 'En espera...', 'loading', 'Esperando identificación del proveedor contratado...');
        setFranjaState('seace', 'Consultando...', 'loading', 'Consultando contratos SEACE vinculados al CUI...');
        setFranjaState('declaraciones', 'En espera...', 'loading', 'Esperando entidad ejecutora para revisar declaraciones...');
        setFranjaState('estandares', 'En espera...', 'loading', 'Esperando consolidación de fuentes para evaluar estándares...');

        const params = new URLSearchParams({ refresh });

        let proyectosData = null;
        let infobrasData = null;
        let oeceData = null;
        let djiTotal = null;
        let djiPromise = null;

        const lanzarDeclaraciones = (rawEntidad, detectedYear) => {
            if (djiPromise) return djiPromise;

            djiPromise = (async () => {
                const matchedEntidad = matchDjiEntidad(rawEntidad);

                if (!matchedEntidad) {
                    const b = setFranjaState('declaraciones', 'Sin coincidencia local', 'warn');
                    const detalle = rawEntidad
                        ? `La entidad ejecutora (${rawEntidad}) no pertenece al catálogo local de Lambayeque (${djiEntidades.join(', ')}).`
                        : `No se identificó la entidad ejecutora del CUI ${cui} para cruzar con el catálogo local de DJI.`;
                    b.replaceChildren(el('p', detalle, 'veeduria-note'));
                    const { actionsBar } = buildExpandableSection(
                        'declaraciones',
                        [],
                        [
                            extLink('Ver declaraciones y mapa', declaracionesUrl),
                            extLink('Portal DJI Contraloría', 'https://appdji.contraloria.gob.pe/djic/'),
                        ]
                    );
                    b.append(actionsBar);
                    return;
                }

                setFranjaState('declaraciones', 'Consultando...', 'loading', `Buscando declaraciones de ${matchedEntidad}...`);
                try {
                    const yearStr = detectedYear ? String(detectedYear) : null;
                    const q = new URLSearchParams(yearStr ? { entidad: matchedEntidad, anio: yearStr } : { entidad: matchedEntidad });
                    let { res, data } = await fetchJsonWithTimeout(`/api/declaraciones?${q}`, 20000);
                    let anioUsado = yearStr;

                    if (yearStr && res.ok && (data?.paginacion?.total ?? 0) === 0) {
                        const qAll = new URLSearchParams({ entidad: matchedEntidad });
                        const retry = await fetchJsonWithTimeout(`/api/declaraciones?${qAll}`, 20000);
                        if (retry.res.ok) {
                            res = retry.res;
                            data = retry.data;
                            anioUsado = null;
                        }
                    }

                    if (!res.ok) {
                        const b = setFranjaState('declaraciones', 'Error', 'err');
                        b.replaceChildren(el('p', data?.message || 'No se pudieron consultar las declaraciones juradas.', 'veeduria-note'));
                        return;
                    }

                    djiTotal = data?.paginacion?.total ?? (Array.isArray(data?.datos) ? data.datos.length : 0);
                    renderFranjaDeclaraciones(data, matchedEntidad, rawEntidad, anioUsado);
                } catch (err) {
                    const b = setFranjaState('declaraciones', 'Error', 'err');
                    b.replaceChildren(el('p', err.message || 'No se pudieron consultar las declaraciones juradas.', 'veeduria-note'));
                }
            })();

            return djiPromise;
        };

        const taskProyectos = (async () => {
            try {
                const { res, data } = await fetchJsonWithTimeout(
                    `/api/proyectos/${encodeURIComponent(cui)}?${params}`,
                    90000
                );
                if (!res.ok) {
                    const retryAfter = res.headers.get('Retry-After');
                    const msg = res.status === 429
                        ? `Límite de 30 consultas por minuto alcanzado.${retryAfter ? ` Intenta en ${retryAfter}s.` : ''}`
                        : (data?.message || Object.values(data?.errors || {}).flat()[0] || 'No se pudo obtener la información presupuestal del MEF.');
                    const b = setFranjaState('proyectos', res.status === 429 ? 'Límite 429' : 'Error', 'err');
                    b.replaceChildren(el('p', msg, 'veeduria-note'));
                    renderFranjaSeace({ estado: 'no_disponible', mensaje: msg });
                    return;
                }

                proyectosData = data;
                if (!djiPromise && data.proyecto?.entidad && matchDjiEntidad(data.proyecto.entidad)) {
                    lanzarDeclaraciones(data.proyecto.entidad, data.anio_fiscal ?? null);
                }
                const isHistorico = typeof data.anio_origen === 'string'
                    && (data.anio_origen.endsWith('_ultimo_devengado') || data.anio_origen.endsWith('_primer_devengado'));
                const autoLabel = isHistorico
                    ? ' (último año ejecutado)'
                    : (data.anio_detectado_automaticamente ? ' (automático)' : '');
                const cacheLabel = data.refresh_cooldown_activo
                    ? ' (en caché · espera breve activa entre actualizaciones en vivo)'
                    : (data.desde_cache
                        ? ' (en caché · 24 h)'
                        : (refresh === '1' ? ' (actualizado en vivo)' : ''));
                projectPanel.replaceChildren(
                    el('div', `CUI ${data.cui} · Año fiscal ${data.anio_fiscal}${autoLabel}`, 'veeduria-eyebrow'),
                    el('h2', data.proyecto?.nombre || 'Nombre de inversión no confirmado'),
                    el(
                        'p',
                        [data.proyecto?.entidad, data.proyecto?.departamento].filter(Boolean).join(' · ') || 'Entidad no informada',
                        'veeduria-note'
                    ),
                    el(
                        'p',
                        `Consultado: ${new Date(data.consultado_en).toLocaleString('es-PE')}${cacheLabel}`,
                        'veeduria-meta'
                    )
                );
                projectPanel.hidden = false;
                renderFranjaProyectos(data);
                renderFranjaSeace(data.fuentes?.seace, data);
            } catch (err) {
                const msg = err.name === 'AbortError'
                    ? 'La consulta al portal del MEF superó el tiempo máximo de espera.'
                    : err.message;
                const b = setFranjaState('proyectos', 'Error', 'err');
                b.replaceChildren(el('p', msg, 'veeduria-note'));
                renderFranjaSeace({
                    estado: 'no_disponible',
                    mensaje: msg,
                });
            }
        })();

        const taskInfobras = (async () => {
            try {
                const { res, data } = await fetchJsonWithTimeout(
                    `/api/infobras/cui/${encodeURIComponent(cui)}?${params}`,
                    75000
                );
                infobrasData = data;
                const entInfobras = data?.data?.[0]?.entidad || null;
                if (!djiPromise && entInfobras && matchDjiEntidad(entInfobras)) {
                    lanzarDeclaraciones(entInfobras, proyectosData?.anio_fiscal ?? null);
                }
                renderFranjaInfobras(data, res.status);
            } catch (err) {
                const msg = err.name === 'AbortError'
                    ? 'La consulta a INFOBRAS superó el tiempo máximo de espera.'
                    : err.message;
                const b = setFranjaState('infobras', 'Error', 'err');
                b.replaceChildren(el('p', msg, 'veeduria-note'));
                const { actionsBar } = buildExpandableSection(
                    'infobras',
                    [],
                    [extLink('Ir al portal INFOBRAS', 'https://infobras.contraloria.gob.pe/infobrasweb')]
                );
                b.append(actionsBar);
            }
        })();

        const franjaMefApi = document.getElementById('franja-mef-api');
        const taskMefApi = (async () => {
            if (!mefApiUrl) {
                if (franjaMefApi) franjaMefApi.hidden = true;
                return;
            }
            if (franjaMefApi) franjaMefApi.hidden = false;
            setFranjaState('mef-api', 'Consultando...', 'loading', 'Consultando Datos Abiertos MEF...');
            try {
                const { res, data } = await fetchJsonWithTimeout(
                    `${mefApiUrl}/api/v1/obra/${encodeURIComponent(cui)}`,
                    45000
                );
                if (!res.ok) {
                    const b = setFranjaState('mef-api', 'No disponible', 'warn');
                    b.replaceChildren(el('p', data?.detail || 'No se encontraron registros en MEF Datos Abiertos.', 'veeduria-note'));
                    return;
                }
                renderFranjaMefApi(data);
            } catch {
                const b = setFranjaState('mef-api', 'No disponible', 'warn');
                b.replaceChildren(el('p', 'Servicio de Datos Abiertos no disponible en este momento.', 'veeduria-note'));
            }
        })();

        await Promise.allSettled([taskProyectos, taskInfobras]);

        const taskOece = (async () => {
            const fallbackProveedores = Array.isArray(proyectosData?.fuentes?.proveedores?.datos)
                ? proyectosData.fuentes.proveedores.datos
                : [];
            const rawRuc = fallbackProveedores[0]?.ruc;
            const validRuc = typeof rawRuc === 'string' && /^[A-Za-z0-9\-]{3,30}$/.test(rawRuc.trim())
                ? rawRuc.trim()
                : null;
            const oeceId = validRuc || cui;

            setFranjaState('oece', 'Consultando...', 'loading', `Consultando ficha OECE (${oeceId})...`);
            try {
                const { res, data } = await fetchJsonWithTimeout(
                    `/oece/proveedor/${encodeURIComponent(oeceId)}?${params}`,
                    40000
                );
                oeceData = { ok: res.ok, ...data };
                renderFranjaOece(res, data, oeceId, fallbackProveedores);
            } catch (err) {
                const msg = err.name === 'AbortError'
                    ? 'El servidor oficial de OECE superó el tiempo máximo de espera.'
                    : (err.message || 'No se pudo consultar el portal OECE.');
                renderFranjaOece(null, { message: msg }, oeceId, fallbackProveedores);
            }
        })();

        const taskDeclaraciones = lanzarDeclaraciones(
            proyectosData?.proyecto?.entidad || infobrasData?.data?.[0]?.entidad || null,
            proyectosData?.anio_fiscal ?? null
        );

        await Promise.allSettled([taskOece, taskDeclaraciones, taskMefApi]);
        renderFranjaEstandares(cui, proyectosData, infobrasData, oeceData, djiTotal);

        if (refresh === '1' && proyectosData?.refresh_cooldown_activo) {
            setStatus(
                `Consulta completada para el CUI ${cui}. Se mostró la caché reciente por espera breve de protección entre actualizaciones en vivo.`,
                'success'
            );
        } else if (refresh === '1' && proyectosData && !proyectosData.desde_cache) {
            setStatus(
                `Actualización en vivo completada para el CUI ${cui} (caché omitida). Usa "Ver más" en cada franja para revisar el detalle completo.`,
                'success'
            );
        } else {
            setStatus(`Consulta completada para el CUI ${cui}. Usa "Ver más" en cada franja para revisar el detalle completo.`, 'success');
        }
        history.replaceState(
            null,
            '',
            `?cui=${encodeURIComponent(cui)}`
        );
        resetBtn();
    });

    const qs = new URLSearchParams(location.search);
    const initialCui = qs.get('cui');
    if (initialCui && /^[1-9][0-9]{6}$/.test(initialCui)) {
        cuiInput.value = initialCui;
        form.requestSubmit();
    }
});
