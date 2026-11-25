document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('veeduriaForm');
    if (!form) return;

    const cuiInput = document.getElementById('veeduriaCui');
    const yearInput = document.getElementById('veeduriaYear');
    const sourceInput = document.getElementById('veeduriaSource');
    const refreshInput = document.getElementById('veeduriaRefresh');
    const submitBtn = document.getElementById('veeduriaSubmitBtn');
    const statusBox = document.getElementById('veeduriaEstado');
    const introBox = document.getElementById('veeduriaIntro');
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
        estado_obra: 'Estado de obra',
        avance_fisico_porcentaje: 'Avance físico (%)',
        monto_obra_soles: 'Monto de obra (S/)',
        pim_anio_vigente_soles: 'PIM del año (S/)',
        devengado_anio_vigente_soles: 'Devengado del año (S/)',
        devengado_acumulado_soles: 'Devengado acumulado (S/)',
        numero_informe: 'Informe',
        titulo: 'Título',
        fecha_publicacion: 'Publicación',
        ruc: 'RUC',
        razon_social: 'Razón social',
        apto_contratar: 'Apto para contratar',
        declarante: 'Declarante',
        cargo: 'Cargo',
        fecha_presentacion: 'Presentación',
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

    function extLink(text, href) {
        const a = el('a', text, 'veeduria-source-link');
        a.href = href;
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
        const icon = el('i', null, 'fas fa-search');
        icon.setAttribute('aria-hidden', 'true');
        submitBtn.append(icon, ' Consultar CUI');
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

    async function fetchJsonWithTimeout(url, timeoutMs = 60000) {
        const controller = new AbortController();
        const timer = setTimeout(() => controller.abort(), timeoutMs);
        try {
            const res = await fetch(url, {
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
        if (pres && pres.detalle_presupuestal && pres.detalle_presupuestal.totales) {
            const headRow = el('div', null, 'veeduria-card-head');
            headRow.append(el('h3', `Ejecución presupuestal ${pres.anio_fiscal}`));
            const modeBadge = el(
                'span',
                pres.fallback_aplicado ? 'Fallback: MEF SSI' : 'Fuente directa: Consulta Amigable',
                `veeduria-badge ${pres.fallback_aplicado ? 'badge-warn' : 'badge-ok'}`
            );
            headRow.append(modeBadge);
            body.append(headRow);

            if (pres.fallback_motivo) {
                body.append(el('p', pres.fallback_motivo, 'veeduria-note'));
            }

            const t = pres.detalle_presupuestal.totales;
            const kpis = el('div', null, 'veeduria-budget-kpis');
            for (const [key, label] of [
                ['pia', 'PIA (S/)'],
                ['pim', 'PIM (S/)'],
                ['certificacion', 'Certificación (S/)'],
                ['compromiso_anual', 'Comp. Anual (S/)'],
                ['devengado', 'Devengado (S/)'],
                ['girado', 'Girado (S/)'],
                ['avance_pct', 'Avance (%)'],
            ]) {
                const box = el('div', null, 'veeduria-kpi');
                box.append(el('span', label), el('strong', formatValue(t[key])));
                kpis.append(box);
            }
            body.append(kpis);

            const pct = Math.max(0, Math.min(100, Number(t.avance_pct || 0)));
            const progressWrap = el('div', null, 'veeduria-progress-wrap');
            const track = el('div', null, 'veeduria-progress-track');
            const fill = el('div', null, 'veeduria-progress-fill');
            fill.style.width = `${pct}%`;
            track.append(fill);
            progressWrap.append(track);
            body.append(progressWrap);

            const cadenas = pres.detalle_presupuestal.cadenas_funcionales;
            if (cadenas) {
                for (const [key, title] of [
                    ['funciones', 'Funciones'],
                    ['divisiones', 'Divisiones funcionales'],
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
                    body.append(section);
                }
            }
        }

        const subGrid = el('div', null, 'veeduria-subcards-grid');
        for (const id of ['mef', 'seace', 'control', 'cuaderno']) {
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

            const rows = Array.isArray(f.datos) && f.datos.length ? f.datos : [null];
            const cardFields = fields[id] || [];
            for (const row of rows) {
                card.append(
                    buildRecordList(
                        cardFields.map((key) => [labels[key] || key, row ? row[key] : 'Pendiente'])
                    )
                );
            }

            if (f.mensaje) card.append(el('p', f.mensaje, 'veeduria-note'));
            card.append(el('p', `Vía: ${f.via}`, 'veeduria-meta'));
            if (f.url) card.append(extLink('Ir al portal oficial', f.url));

            subGrid.append(card);
        }
        body.append(subGrid);

        const actions = el('div', null, 'veeduria-franja-actions');
        if (pres?.consulta_url) actions.append(extLink('Abrir en Consulta Amigable (MEF)', pres.consulta_url));
        if (pres?.url && pres.url !== pres.consulta_url) actions.append(extLink('Portal Consulta Amigable', pres.url));
        if (actions.childNodes.length) body.append(actions);
    }

    function renderFranjaInfobras(data, httpStatus) {
        const portalUrl = 'https://infobras.contraloria.gob.pe/infobrasweb';
        const status = data?.status || (httpStatus >= 500 ? 'error' : 'sin_resultados');

        if (status === 'success' && Array.isArray(data.data) && data.data.length > 0) {
            const body = setFranjaState('infobras', `${data.total_obras || data.data.length} obra(s)`, 'ok');
            body.replaceChildren();
            if (data.message) body.append(el('p', data.message, 'veeduria-note'));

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
                card.append(
                    buildRecordList([
                        ['Código INFOBRAS', obra.codigo_infobras],
                        ['Entidad', obra.entidad],
                        ['Contratista', obra.contratista],
                        ['Modalidad', obra.modalidad],
                        ['Monto', obra.monto],
                        ['Avance físico', obra.avance_fisico],
                        ['Ubicación', ubicacion || obra.ubicacion],
                        ['Fecha inicio / fin', [obra.fecha_inicio, obra.fecha_fin].filter(Boolean).join(' → ')],
                    ])
                );

                const linkUrl = obra.codigo_infobras
                    ? `https://infobras.contraloria.gob.pe/InfobrasWeb/Mapa/Obra?Id=${encodeURIComponent(obra.codigo_infobras)}`
                    : portalUrl;
                card.append(extLink('Ver ficha en INFOBRAS', linkUrl));
                list.append(card);
            }
            body.append(list);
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
        const actions = el('div', null, 'veeduria-franja-actions');
        actions.append(extLink('Consultar manualmente en INFOBRAS', portalUrl));
        body.append(actions);
    }

    function renderFranjaOece(res, data, searchedId) {
        const portalOece = `${oeceUrl}?cui=${encodeURIComponent(searchedId)}`;
        if (!res.ok || !data?.success || !data?.data) {
            const body = setFranjaState('oece', res.status === 404 ? 'Sin resultados' : 'No disponible', 'warn');
            body.replaceChildren(
                el('p', data?.message || `No se encontraron datos en OECE para el identificador ${searchedId}.`, 'veeduria-note'),
                el('p', `Identificador consultado: ${searchedId}`, 'veeduria-meta')
            );
            const actions = el('div', null, 'veeduria-franja-actions');
            actions.append(extLink('Buscar proveedor manualmente en OECE', portalOece));
            body.append(actions);
            return;
        }

        const d = data.data;
        const body = setFranjaState('oece', 'Disponible', 'ok');
        body.replaceChildren();
        body.append(el('p', `${data.message || 'Consulta realizada correctamente.'} (Identificador: ${searchedId})`, 'veeduria-note'));

        if (d.tipo_resultado === 'lista' && Array.isArray(d.proveedores)) {
            body.append(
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
            const grid = el('div', null, 'veeduria-oece-grid');

            if (d.proveedor) {
                const provCard = el('article', null, 'veeduria-source-card');
                provCard.append(el('h3', 'Ficha del Proveedor (OECE)'));
                provCard.append(
                    buildRecordList([
                        ['Razón social', d.proveedor.razon_social],
                        ['RUC / Código', d.proveedor.ruc || d.cui || searchedId],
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

            body.append(grid);
        }

        const actions = el('div', null, 'veeduria-franja-actions');
        actions.append(extLink('Ver detalle completo en módulo OECE', portalOece));
        body.append(actions);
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

        const anioText = anioConsultado ? ` en el año ${anioConsultado}` : ' en el histórico disponible';
        body.append(
            el(
                'p',
                `Entidad ejecutora del CUI (${entidadOriginal}) asociada a ${entidadMatched}${anioText}. Se encontraron ${total} declaraciones juradas de intereses.`,
                'veeduria-note'
            )
        );

        if (djiItems.length > 0) {
            body.append(
                buildTable(
                    ['Código DDJJ', 'Declarante', 'Cargo', 'Presentación', 'Entidad'],
                    djiItems.slice(0, 10).map((item) => [
                        item.codigo_ddjj || '-',
                        [item.nombres, item.apellido_paterno, item.apellido_materno].filter(Boolean).join(' ') || '-',
                        item.cargo || '-',
                        item.fecha_presentacion || '-',
                        item.entidad || '-',
                    ])
                )
            );
        }

        if (data?.fuente?.actualizado_al) {
            body.append(el('p', `Corte oficial Contraloría al ${data.fuente.actualizado_al}.`, 'veeduria-meta'));
        }

        const actions = el('div', null, 'veeduria-franja-actions');
        actions.append(extLink('Explorar todas las Declaraciones y Mapa de Obras', declaracionesUrl));
        body.append(actions);
    }

    function renderFranjaMefApi(data) {
        const body = setFranjaState('mef-api', 'Disponible', 'ok');
        body.replaceChildren();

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
            const sit = data.estado_situacional_y_riesgos;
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

        body.append(grid);
    }

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const cui = cuiInput.value.trim();

        if (!/^[1-9][0-9]{6}$/.test(cui)) {
            setStatus('Ingresa un CUI válido de 7 dígitos (sin iniciar en 0, sin espacios ni letras).', 'error');
            cuiInput.focus();
            return;
        }

        const year = yearInput.value.trim();
        const source = sourceInput.value;
        const refresh = refreshInput.checked ? '1' : '0';

        submitBtn.disabled = true;
        submitBtn.replaceChildren();
        const spin = el('i', null, 'fas fa-spinner fa-spin');
        spin.setAttribute('aria-hidden', 'true');
        submitBtn.append(spin, ' Consultando APIs...');

        if (introBox) introBox.hidden = true;
        projectPanel.hidden = true;
        franjasWrap.hidden = false;

        setStatus(`Consultando CUI ${cui} en todas las APIs integradas...`);
        setFranjaState('proyectos', 'Consultando...', 'loading', 'Consultando Consulta Amigable (MEF), SSI, SEACE y Contraloría...');
        setFranjaState('infobras', 'Consultando...', 'loading', 'Consultando fichas de obra pública en INFOBRAS...');
        setFranjaState('oece', 'Esperando RUC / CUI...', 'loading', 'Esperando identificación del proveedor contratado para consultar OECE...');
        setFranjaState('declaraciones', 'Esperando entidad...', 'loading', 'Esperando entidad ejecutora del proyecto para cruzar Declaraciones Juradas (DJI)...');

        const params = new URLSearchParams({ year, source, refresh });

        let proyectosData = null;
        let infobrasData = null;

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
                        : (data?.message || Object.values(data?.errors || {}).flat()[0] || 'Error al consultar el API del MEF.');
                    const b = setFranjaState('proyectos', res.status === 429 ? 'Límite 429' : 'Error', 'err');
                    b.replaceChildren(el('p', msg, 'veeduria-note'));
                    return;
                }

                proyectosData = data;
                projectPanel.replaceChildren(
                    el('div', `CUI ${data.cui} · Año fiscal ${data.anio_fiscal}`, 'veeduria-eyebrow'),
                    el('h2', data.proyecto?.nombre || 'Nombre de inversión no confirmado'),
                    el(
                        'p',
                        [data.proyecto?.entidad, data.proyecto?.departamento].filter(Boolean).join(' · ') || 'Entidad no informada',
                        'veeduria-note'
                    ),
                    el(
                        'p',
                        `Consultado: ${new Date(data.consultado_en).toLocaleString('es-PE')}${data.desde_cache ? ' (desde caché)' : ''}`,
                        'veeduria-meta'
                    )
                );
                projectPanel.hidden = false;
                renderFranjaProyectos(data);
            } catch (err) {
                const msg = err.name === 'AbortError'
                    ? 'La consulta al API MEF superó el tiempo máximo de espera.'
                    : err.message;
                const b = setFranjaState('proyectos', 'Error', 'err');
                b.replaceChildren(el('p', msg, 'veeduria-note'));
            }
        })();

        const taskInfobras = (async () => {
            try {
                const { res, data } = await fetchJsonWithTimeout(
                    `/api/infobras/cui/${encodeURIComponent(cui)}`,
                    75000
                );
                infobrasData = data;
                renderFranjaInfobras(data, res.status);
            } catch (err) {
                const msg = err.name === 'AbortError'
                    ? 'La consulta a INFOBRAS superó el tiempo máximo de espera.'
                    : err.message;
                const b = setFranjaState('infobras', 'Error', 'err');
                b.replaceChildren(el('p', msg, 'veeduria-note'));
                const actions = el('div', null, 'veeduria-franja-actions');
                actions.append(extLink('Ir al portal INFOBRAS', 'https://infobras.contraloria.gob.pe/infobrasweb'));
                b.append(actions);
            }
        })();

        const franjaMefApi = document.getElementById('franja-mef-api');
        const taskMefApi = (async () => {
            if (!mefApiUrl) {
                if (franjaMefApi) franjaMefApi.hidden = true;
                return;
            }
            if (franjaMefApi) franjaMefApi.hidden = false;
            setFranjaState('mef-api', 'Consultando...', 'loading', 'Consultando microservicio Datos Abiertos MEF...');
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
            } catch (err) {
                const b = setFranjaState('mef-api', 'No disponible', 'warn');
                b.replaceChildren(el('p', 'No fue posible conectar con el microservicio MEF-API.', 'veeduria-note'));
            }
        })();

        await Promise.allSettled([taskProyectos, taskInfobras]);

        // Franja 3: OECE usa el RUC detectado (formato alfanumérico sin espacios) o fallback al CUI
        const taskOece = (async () => {
            const rawRuc = proyectosData?.fuentes?.proveedores?.datos?.[0]?.ruc;
            const validRuc = typeof rawRuc === 'string' && /^[A-Za-z0-9\-]{3,30}$/.test(rawRuc.trim())
                ? rawRuc.trim()
                : null;
            const oeceId = validRuc || cui;

            setFranjaState('oece', 'Consultando...', 'loading', `Consultando ficha OECE para ${oeceId}...`);
            try {
                const { res, data } = await fetchJsonWithTimeout(
                    `/oece/proveedor/${encodeURIComponent(oeceId)}`,
                    30000
                );
                renderFranjaOece(res, data, oeceId);
            } catch (err) {
                const b = setFranjaState('oece', 'Error', 'err');
                b.replaceChildren(el('p', err.message || 'No se pudo consultar el servicio OECE.', 'veeduria-note'));
            }
        })();

        // Franja 4: Declaraciones Juradas DJI filtrando por entidad ejecutora de Lambayeque
        const taskDeclaraciones = (async () => {
            const rawEntidad = proyectosData?.proyecto?.entidad || infobrasData?.data?.[0]?.entidad || null;
            const matchedEntidad = matchDjiEntidad(rawEntidad);

            if (!matchedEntidad) {
                const b = setFranjaState('declaraciones', 'Sin coincidencia local', 'warn');
                const detalle = rawEntidad
                    ? `La entidad ejecutora detectada ("${rawEntidad}") no está en las entidades de Lambayeque importadas localmente en DJI (${djiEntidades.join(', ')}).`
                    : `No se pudo identificar la entidad ejecutora del CUI ${cui} para cruzar con las entidades locales de DJI (${djiEntidades.join(', ')}).`;
                b.replaceChildren(el('p', detalle, 'veeduria-note'));
                const actions = el('div', null, 'veeduria-franja-actions');
                actions.append(
                    extLink('Consultar Declaraciones Juradas locales', declaracionesUrl),
                    extLink('Portal oficial DJI Contraloría', 'https://appdji.contraloria.gob.pe/djic/')
                );
                b.append(actions);
                return;
            }

            setFranjaState('declaraciones', 'Consultando...', 'loading', `Consultando declaraciones de ${matchedEntidad}...`);
            try {
                const q = new URLSearchParams({ entidad: matchedEntidad, anio: year });
                let { res, data } = await fetchJsonWithTimeout(`/api/declaraciones?${q}`, 20000);
                let anioUsado = year;

                if (res.ok && (data?.paginacion?.total ?? 0) === 0) {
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
                    b.replaceChildren(el('p', data?.message || 'Error al consultar /api/declaraciones.', 'veeduria-note'));
                    return;
                }

                renderFranjaDeclaraciones(data, matchedEntidad, rawEntidad, anioUsado);
            } catch (err) {
                const b = setFranjaState('declaraciones', 'Error', 'err');
                b.replaceChildren(el('p', err.message || 'Error de conexión con /api/declaraciones.', 'veeduria-note'));
            }
        })();

        await Promise.allSettled([taskOece, taskDeclaraciones, taskMefApi]);

        setStatus(`Consulta completada en las APIs integradas para el CUI ${cui}.`, 'success');
        history.replaceState(
            null,
            '',
            `?cui=${encodeURIComponent(cui)}&year=${encodeURIComponent(year)}&source=${encodeURIComponent(source)}`
        );
        resetBtn();
    });

    const qs = new URLSearchParams(location.search);
    if (qs.get('year')) yearInput.value = qs.get('year');
    if (qs.get('source')) sourceInput.value = qs.get('source');
    const initialCui = qs.get('cui');
    if (initialCui && /^[1-9][0-9]{6}$/.test(initialCui)) {
        cuiInput.value = initialCui;
        form.requestSubmit();
    }
});
