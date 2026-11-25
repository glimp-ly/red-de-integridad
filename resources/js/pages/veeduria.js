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
    const budgetPanel = document.getElementById('veeduriaPresupuesto');
    const sourcesGrid = document.getElementById('veeduriaFuentes');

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
        infobras: ['estado_obra', 'avance_fisico_porcentaje', 'monto_obra_soles'],
        presupuesto: ['pim_anio_vigente_soles', 'devengado_anio_vigente_soles', 'devengado_acumulado_soles'],
        control: ['numero_informe', 'titulo', 'fecha_publicacion'],
        proveedores: ['ruc', 'razon_social', 'apto_contratar'],
        dji: ['declarante', 'cargo', 'fecha_presentacion'],
        cuaderno: ['codigo_cuaderno', 'contratista', 'descripcion_obra'],
    };

    const sourceIcons = {
        mef: 'fa-landmark',
        seace: 'fa-file-contract',
        infobras: 'fa-hard-hat',
        presupuesto: 'fa-coins',
        control: 'fa-shield-alt',
        proveedores: 'fa-building',
        dji: 'fa-user-check',
        cuaderno: 'fa-book',
    };

    function el(tag, text, cls) {
        const node = document.createElement(tag);
        if (text !== undefined && text !== null) node.textContent = text;
        if (cls) node.className = cls;
        return node;
    }

    function formatValue(val) {
        if (val === null || val === undefined || val === '') return 'No informado';
        if (typeof val === 'boolean') return val ? 'Sí' : 'No';
        if (typeof val === 'number') {
            return val.toLocaleString('es-PE', { maximumFractionDigits: 2 });
        }
        return String(val);
    }

    function setStatus(message, type = 'info') {
        statusBox.textContent = message;
        statusBox.className = 'veeduria-status';
        if (type === 'error') statusBox.classList.add('is-error');
        if (type === 'success') statusBox.classList.add('is-success');
        statusBox.hidden = false;
    }

    function resetBtn() {
        submitBtn.disabled = false;
        submitBtn.replaceChildren();
        const icon = el('i', null, 'fas fa-search');
        icon.setAttribute('aria-hidden', 'true');
        submitBtn.append(icon, ' Consultar CUI');
    }

    function renderBudgetDetail(pres) {
        budgetPanel.replaceChildren();
        if (!pres || !pres.detalle_presupuestal || !pres.detalle_presupuestal.totales) {
            budgetPanel.hidden = true;
            return;
        }

        const header = el('div', null, 'veeduria-card-head');
        header.append(el('h2', `Detalle presupuestal ${pres.anio_fiscal}`));
        const badgeCls = pres.fallback_aplicado ? 'badge-warn' : 'badge-ok';
        const badgeLabel = pres.fallback_aplicado
            ? 'Fallback: MEF SSI'
            : 'Fuente directa: Consulta Amigable';
        header.append(el('span', badgeLabel, `veeduria-badge ${badgeCls}`));
        budgetPanel.append(header);

        if (pres.fallback_motivo) {
            budgetPanel.append(el('p', pres.fallback_motivo, 'veeduria-note'));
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
        budgetPanel.append(kpis);

        const pct = Math.max(0, Math.min(100, Number(t.avance_pct || 0)));
        const progressWrap = el('div', null, 'veeduria-progress-wrap');
        const track = el('div', null, 'veeduria-progress-track');
        const fill = el('div', null, 'veeduria-progress-fill');
        fill.style.width = `${pct}%`;
        track.append(fill);
        progressWrap.append(track);
        budgetPanel.append(progressWrap);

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

                const wrap = el('div', null, 'veeduria-table-wrap');
                const table = el('table', null, 'veeduria-table');
                const thead = el('thead');
                const hr = el('tr');
                for (const col of ['Código', 'Descripción', 'PIA', 'PIM', 'Devengado', 'Avance %']) {
                    hr.append(
                        el('th', col, ['PIA', 'PIM', 'Devengado', 'Avance %'].includes(col) ? 'num' : undefined)
                    );
                }
                thead.append(hr);
                table.append(thead);

                const tbody = el('tbody');
                for (const row of rows) {
                    const tr = el('tr');
                    tr.append(
                        el('td', row.codigo || '-'),
                        el('td', row.descripcion || '-'),
                        el('td', formatValue(row.pia), 'num'),
                        el('td', formatValue(row.pim), 'num'),
                        el('td', formatValue(row.devengado), 'num'),
                        el('td', formatValue(row.avance_pct), 'num')
                    );
                    tbody.append(tr);
                }
                table.append(tbody);
                wrap.append(table);
                section.append(wrap);
                budgetPanel.append(section);
            }
        }

        if (pres.consulta_url) {
            const link = el('a', 'Abrir en Consulta Amigable', 'veeduria-source-link');
            link.href = pres.consulta_url;
            link.target = '_blank';
            link.rel = 'noopener noreferrer';
            link.style.marginTop = '14px';
            budgetPanel.append(link);
        }

        budgetPanel.hidden = false;
    }

    function renderSources(fuentes) {
        sourcesGrid.replaceChildren();
        const entries = Object.entries(fuentes || {});
        if (!entries.length) {
            sourcesGrid.hidden = true;
            return;
        }

        for (const [id, f] of entries) {
            const card = el('article', null, 'veeduria-source-card');
            const head = el('div', null, 'veeduria-card-head');

            const titleWrap = el('div', null, 'veeduria-source-title');
            const iconBox = el('span', null, 'veeduria-source-icon');
            const icon = el('i', null, `fas ${sourceIcons[id] || 'fa-database'}`);
            icon.setAttribute('aria-hidden', 'true');
            iconBox.append(icon);
            titleWrap.append(iconBox, el('h3', f.nombre));
            head.append(titleWrap);

            const badgeCls = f.estado === 'ok'
                ? 'badge-ok'
                : (['bloqueado', 'no_disponible'].includes(f.estado) ? 'badge-err' : 'badge-warn');
            head.append(el('span', states[f.estado] || f.estado, `veeduria-badge ${badgeCls}`));
            card.append(head);

            const rows = Array.isArray(f.datos) && f.datos.length ? f.datos : [null];
            const cardFields = fields[id] || [];
            for (const row of rows) {
                const dl = el('dl', null, 'veeduria-record');
                for (const key of cardFields) {
                    const baseLabel = labels[key] || key;
                    const label = id === 'presupuesto' && f.anio_fiscal
                        ? baseLabel.replace('del año', `de ${f.anio_fiscal}`)
                        : baseLabel;
                    dl.append(el('dt', label), el('dd', row ? formatValue(row[key]) : 'Pendiente'));
                }
                card.append(dl);
            }

            if (f.mensaje) {
                card.append(el('p', f.mensaje, 'veeduria-note'));
            }
            card.append(el('p', `Vía: ${f.via}`, 'veeduria-meta'));

            const link = el('a', 'Ir al portal oficial', 'veeduria-source-link');
            link.href = f.url;
            link.target = '_blank';
            link.rel = 'noopener noreferrer';
            card.append(link);

            sourcesGrid.append(card);
        }

        sourcesGrid.hidden = false;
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
        submitBtn.append(spin, ' Consultando...');

        setStatus(`Consultando CUI ${cui} en Consulta Amigable y portales públicos...`);
        projectPanel.hidden = true;
        budgetPanel.hidden = true;
        sourcesGrid.hidden = true;
        sourcesGrid.replaceChildren();

        const params = new URLSearchParams({ year, source, refresh });
        const controller = new AbortController();
        const timer = setTimeout(() => controller.abort(), 90000);

        try {
            const res = await fetch(`/api/proyectos/${encodeURIComponent(cui)}?${params}`, {
                headers: { Accept: 'application/json' },
                signal: controller.signal,
            });
            const data = await res.json().catch(() => ({}));

            if (!res.ok) {
                if (res.status === 429) {
                    const retryAfter = res.headers.get('Retry-After');
                    const waitMsg = retryAfter ? ` Intenta nuevamente en ${retryAfter} segundos.` : '';
                    throw new Error(`Límite de 30 consultas por minuto alcanzado.${waitMsg}`);
                }
                const firstErr = data?.errors
                    ? Object.values(data.errors).flat()[0]
                    : null;
                throw new Error(firstErr || data?.message || 'No se pudo completar la consulta.');
            }

            if (introBox) introBox.hidden = true;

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

            renderBudgetDetail(data.fuentes?.presupuesto);
            renderSources(data.fuentes);

            setStatus(
                data.resultado === 'sin_datos_confirmados'
                    ? 'No se obtuvieron datos confirmados para el CUI consultado.'
                    : `Consulta completada para el CUI ${data.cui}.`,
                data.resultado === 'sin_datos_confirmados' ? 'info' : 'success'
            );

            history.replaceState(
                null,
                '',
                `?cui=${encodeURIComponent(cui)}&year=${encodeURIComponent(year)}&source=${encodeURIComponent(source)}`
            );
        } catch (err) {
            setStatus(
                err.name === 'AbortError'
                    ? 'La consulta superó el tiempo máximo de espera.'
                    : err.message,
                'error'
            );
        } finally {
            clearTimeout(timer);
            resetBtn();
        }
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
