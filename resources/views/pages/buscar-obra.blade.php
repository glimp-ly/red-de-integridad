<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Consulta de inversiones · Red de Integridad Lambayeque</title>
    <style>
        :root {
            font-family: system-ui, -apple-system, sans-serif;
            color: #18342f;
            background: #f4f7f5;
            --brand: #123d33;
            --brand-hover: #0d2e26;
            --border: #d6e2dc;
            --muted: #526960;
        }
        * { box-sizing: border-box; }
        body { margin: 0; line-height: 1.5; }
        header { background: var(--brand); color: #fff; padding: 16px max(6vw, 20px); display: flex; justify-content: space-between; align-items: center; gap: 16px; }
        header a { color: #fff; text-decoration: none; font-weight: 700; font-size: 14px; }
        main { max-width: 1160px; margin: 32px auto; padding: 0 20px 48px; }
        h1 { font-size: clamp(24px, 3.2vw, 34px); letter-spacing: -0.02em; margin: 4px 0 8px; line-height: 1.15; }
        .intro { max-width: 780px; color: var(--muted); margin: 0 0 20px; font-size: 15px; }
        .eyebrow { text-transform: uppercase; letter-spacing: 0.12em; font-size: 11px; font-weight: 700; color: #2d6a56; }
        form { background: #fff; border: 1px solid var(--border); padding: 18px; border-radius: 8px; margin: 20px 0; }
        .form-grid { display: grid; grid-template-columns: minmax(180px, 1.4fr) 120px 230px auto; gap: 12px; align-items: end; }
        @media (max-width: 780px) { .form-grid { grid-template-columns: 1fr; } }
        label { display: block; font-weight: 600; font-size: 13px; margin-bottom: 5px; }
        input[type="text"], input[type="number"], select {
            width: 100%; padding: 9px 11px; border: 1px solid #a5bbb0; border-radius: 6px;
            font-size: 15px; background: #fff; color: #18342f;
        }
        input:focus-visible, select:focus-visible, button:focus-visible, a:focus-visible {
            outline: 2px solid var(--brand); outline-offset: 2px;
        }
        button {
            padding: 10px 18px; border: 1px solid var(--brand); border-radius: 6px; background: var(--brand);
            color: #fff; font-weight: 600; font-size: 14px; cursor: pointer; transition: background-color 150ms ease-out;
        }
        button:hover:not(:disabled) { background: var(--brand-hover); }
        button:disabled { opacity: 0.6; cursor: wait; }
        .options-row { margin-top: 10px; display: flex; align-items: center; gap: 16px; font-size: 13px; color: var(--muted); }
        .options-row label { display: inline-flex; align-items: center; gap: 6px; margin: 0; font-weight: 500; cursor: pointer; }
        .status-line { font-size: 14px; font-weight: 500; margin: 12px 0 18px; color: #18342f; }
        .panel { background: #fff; border: 1px solid var(--border); border-radius: 8px; padding: 16px; margin-bottom: 18px; }
        .panel h2 { margin: 4px 0 6px; font-size: 20px; line-height: 1.25; }
        .grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(310px, 1fr)); gap: 14px; }
        .card { background: #fff; border: 1px solid var(--border); border-radius: 8px; padding: 16px; display: flex; flex-direction: column; gap: 10px; }
        .card-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 8px; }
        .card h3 { margin: 0; font-size: 16px; }
        .badge { display: inline-block; padding: 2px 8px; border-radius: 4px; font-size: 12px; font-weight: 600; border: 1px solid transparent; white-space: nowrap; }
        .badge.ok { background: #e8f5ee; color: #14533c; border-color: #b7dec9; }
        .badge.warn { background: #fdf4e3; color: #7c4a03; border-color: #f0d49c; }
        .badge.err { background: #fbeaea; color: #7f1d1d; border-color: #f2bcbc; }
        dl.record { margin: 0; border-top: 1px solid #e7eeea; padding-top: 8px; display: grid; grid-template-columns: 1fr auto; gap: 5px 12px; font-size: 13px; }
        dl.record dt { color: var(--muted); }
        dl.record dd { margin: 0; font-weight: 600; text-align: right; font-variant-numeric: tabular-nums; }
        .budget-kpis { display: grid; grid-template-columns: repeat(auto-fit, minmax(120px, 1fr)); gap: 10px; margin: 12px 0; }
        .kpi { border: 1px solid #e2ebe6; border-radius: 6px; padding: 8px 10px; background: #fafcfb; }
        .kpi span { display: block; font-size: 11px; color: var(--muted); text-transform: uppercase; letter-spacing: 0.04em; }
        .kpi strong { font-size: 15px; font-variant-numeric: tabular-nums; }
        table.chains { width: 100%; border-collapse: collapse; font-size: 13px; margin-top: 10px; }
        table.chains th, table.chains td { border: 1px solid #e2ebe6; padding: 6px 8px; text-align: left; }
        table.chains th { background: #f3f7f5; font-weight: 600; color: #18342f; }
        table.chains td.num, table.chains th.num { text-align: right; font-variant-numeric: tabular-nums; }
        .note { font-size: 13px; color: #3d5249; margin: 0; }
        .meta { font-size: 12px; color: var(--muted); margin: 0; }
        a.source { color: var(--brand); font-weight: 600; font-size: 13px; text-decoration: none; }
        a.source:hover { text-decoration: underline; }
    </style>
</head>
<body>
<header>
    <a href="{{ route('home') }}">Red de Integridad Lambayeque</a>
    <a href="{{ route('observatory') }}">Ir al Observatorio</a>
</header>
<main>
    <div class="eyebrow">Consulta Pública de Inversiones</div>
    <h1>Buscador por Código Único de Inversión (CUI)</h1>
    <p class="intro">
        Extrae ejecución presupuestal directamente desde Consulta Amigable (MEF) y utiliza el Sistema de Seguimiento
        de Inversiones (MEF SSI) como fallback automático, junto con datos públicos de Infobras, SEACE, Contraloría y OECE.
    </p>

    <form id="buscador">
        <div class="form-grid">
            <div>
                <label for="cui">Código Único de Inversión (7 dígitos)</label>
                <input id="cui" name="cui" type="text" inputmode="numeric" pattern="[1-9][0-9]{6}" maxlength="7" placeholder="Ej. 2000028 o 2094320" required>
            </div>
            <div>
                <label for="year">Año fiscal</label>
                <input id="year" name="year" type="number" min="1999" max="{{ (int) now()->format('Y') + 1 }}" value="{{ now()->format('Y') }}">
            </div>
            <div>
                <label for="source">Origen presupuestal</label>
                <select id="source" name="source">
                    <option value="auto">Auto (Consulta Amigable → MEF)</option>
                    <option value="consulta_amigable">Solo Consulta Amigable</option>
                    <option value="mef">Solo MEF SSI</option>
                </select>
            </div>
            <button id="buscar" type="submit">Consultar CUI</button>
        </div>
        <div class="options-row">
            <label><input id="refresh" type="checkbox"> Actualizar en vivo (omitir caché de 24 h)</label>
        </div>
    </form>

    <p id="estado" class="status-line" aria-live="polite"></p>
    <section id="proyecto" class="panel" hidden></section>
    <section id="presupuesto-detalle" class="panel" hidden></section>
    <section id="fuentes" class="grid"></section>
</main>
<script>
const states = {
    ok: 'Disponible',
    sin_resultados: 'Sin resultados',
    por_verificar: 'Por verificar',
    bloqueado: 'Acceso restringido',
    no_disponible: 'No disponible',
    requiere_vinculo: 'Requiere vínculo',
    requiere_verificacion: 'Verificación pendiente'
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
    descripcion_obra: 'Obra'
};
const fields = {
    mef: ['nombre_inversion', 'estado', 'costo_actualizado_soles'],
    seace: ['numero_contrato', 'contratista', 'monto_contrato_soles'],
    infobras: ['estado_obra', 'avance_fisico_porcentaje', 'monto_obra_soles'],
    presupuesto: ['pim_anio_vigente_soles', 'devengado_anio_vigente_soles', 'devengado_acumulado_soles'],
    control: ['numero_informe', 'titulo', 'fecha_publicacion'],
    proveedores: ['ruc', 'razon_social', 'apto_contratar'],
    dji: ['declarante', 'cargo', 'fecha_presentacion'],
    cuaderno: ['codigo_cuaderno', 'contratista', 'descripcion_obra']
};

function el(tag, text, cls) {
    const node = document.createElement(tag);
    if (text !== undefined && text !== null) node.textContent = text;
    if (cls) node.className = cls;
    return node;
}

function money(v) {
    if (v === null || v === undefined || v === '') return 'No informado';
    if (typeof v === 'boolean') return v ? 'Sí' : 'No';
    if (typeof v === 'number') return v.toLocaleString('es-PE', { maximumFractionDigits: 2 });
    return String(v);
}

function renderPresupuestoDetalle(pres) {
    const panel = document.getElementById('presupuesto-detalle');
    panel.replaceChildren();
    if (!pres || !pres.detalle_presupuestal || !pres.detalle_presupuestal.totales) {
        panel.hidden = true;
        return;
    }

    const header = el('div', undefined, 'card-head');
    header.append(el('h2', `Detalle presupuestal ${pres.anio_fiscal}`));
    const badgeCls = pres.fallback_aplicado ? 'badge warn' : 'badge ok';
    const badgeLabel = pres.fallback_aplicado ? 'Fallback: MEF SSI' : 'Fuente directa: Consulta Amigable';
    header.append(el('span', badgeLabel, badgeCls));
    panel.append(header);

    if (pres.fallback_motivo) {
        panel.append(el('p', pres.fallback_motivo, 'note'));
    }

    const t = pres.detalle_presupuestal.totales;
    const kpis = el('div', undefined, 'budget-kpis');
    for (const [k, label] of [
        ['pia', 'PIA (S/)'],
        ['pim', 'PIM (S/)'],
        ['certificacion', 'Certificación (S/)'],
        ['compromiso_anual', 'Comp. Anual (S/)'],
        ['devengado', 'Devengado (S/)'],
        ['girado', 'Girado (S/)'],
        ['avance_pct', 'Avance (%)']
    ]) {
        const box = el('div', undefined, 'kpi');
        box.append(el('span', label), el('strong', money(t[k])));
        kpis.append(box);
    }
    panel.append(kpis);

    const cadenas = pres.detalle_presupuestal.cadenas_funcionales;
    if (cadenas) {
        const sections = [
            ['funciones', 'Funciones'],
            ['divisiones', 'Divisiones funcionales'],
            ['actividades', 'Actividades / Acciones / Obras'],
        ];
        for (const [key, title] of sections) {
            const rows = cadenas[key] || [];
            if (!rows.length) continue;
            panel.append(el('p', title, 'eyebrow'));
            const table = el('table', undefined, 'chains');
            const thead = el('thead');
            const hr = el('tr');
            for (const h of ['Código', 'Descripción', 'PIA', 'PIM', 'Devengado', 'Avance %']) {
                hr.append(el('th', h, ['PIA', 'PIM', 'Devengado', 'Avance %'].includes(h) ? 'num' : undefined));
            }
            thead.append(hr);
            table.append(thead);
            const tbody = el('tbody');
            for (const r of rows) {
                const tr = el('tr');
                tr.append(
                    el('td', r.codigo || '-'),
                    el('td', r.descripcion || '-'),
                    el('td', money(r.pia), 'num'),
                    el('td', money(r.pim), 'num'),
                    el('td', money(r.devengado), 'num'),
                    el('td', money(r.avance_pct), 'num')
                );
                tbody.append(tr);
            }
            table.append(tbody);
            panel.append(table);
        }
    }

    panel.hidden = false;
}

const refreshCheckbox = document.getElementById('refresh');
const submitButton = document.getElementById('buscar');
const syncBuscarLabel = () => {
    submitButton.textContent = refreshCheckbox.checked ? 'Actualizar en vivo' : 'Consultar CUI';
};
refreshCheckbox.addEventListener('change', () => {
    if (!submitButton.disabled) syncBuscarLabel();
});
syncBuscarLabel();

document.getElementById('buscador').addEventListener('submit', async e => {
    e.preventDefault();
    const cui = document.getElementById('cui').value.trim();
    if (!/^[1-9][0-9]{6}$/.test(cui)) return;

    const year = document.getElementById('year').value.trim();
    const source = document.getElementById('source').value;
    const refresh = refreshCheckbox.checked ? '1' : '0';

    const button = submitButton;
    const status = document.getElementById('estado');
    const grid = document.getElementById('fuentes');
    const project = document.getElementById('proyecto');
    const detail = document.getElementById('presupuesto-detalle');

    button.disabled = true;
    status.textContent = refresh === '1'
        ? 'Actualizando en vivo desde portales públicos…'
        : 'Consultando Consulta Amigable y portales públicos…';
    grid.replaceChildren();
    project.hidden = true;
    detail.hidden = true;

    const params = new URLSearchParams({ year, source, refresh });
    const controller = new AbortController();
    const timer = setTimeout(() => controller.abort(), 90000);

    try {
        const res = await fetch(`/api/proyectos/${encodeURIComponent(cui)}?${params}`, {
            cache: 'no-store',
            headers: { Accept: 'application/json' },
            signal: controller.signal
        });
        const data = await res.json();
        if (!res.ok) {
            throw new Error(
                res.status === 429
                    ? 'Espera un momento antes de volver a consultar.'
                    : data.message || 'No se pudo completar la consulta.'
            );
        }

        const cacheLabel = data.desde_cache
            ? ' (en caché · 24 h)'
            : (refresh === '1' ? ' (actualizado en vivo)' : '');
        project.replaceChildren(
            el('div', `CUI ${data.cui} · Año fiscal ${data.anio_fiscal}`, 'eyebrow'),
            el('h2', data.proyecto.nombre || 'Nombre de inversión no confirmado'),
            el('p', [data.proyecto.entidad, data.proyecto.departamento].filter(Boolean).join(' · ') || 'Entidad no informada', 'note'),
            el('p', `Consultado: ${new Date(data.consultado_en).toLocaleString('es-PE')}${cacheLabel}`, 'meta')
        );
        project.hidden = false;

        renderPresupuestoDetalle(data.fuentes?.presupuesto);

        status.textContent = data.resultado === 'sin_datos_confirmados'
            ? 'No se obtuvieron datos confirmados para el CUI consultado.'
            : 'Consulta completada.';

        for (const [id, f] of Object.entries(data.fuentes)) {
            const card = el('article', undefined, 'card');
            const head = el('div', undefined, 'card-head');
            head.append(el('h3', f.nombre));
            const cls = f.estado === 'ok' ? 'ok' : (['bloqueado', 'no_disponible'].includes(f.estado) ? 'err' : 'warn');
            head.append(el('span', states[f.estado] || f.estado, `badge ${cls}`));
            card.append(head);

            const rows = f.datos.length ? f.datos : [null];
            for (const row of rows) {
                const dl = el('dl', undefined, 'record');
                for (const key of fields[id]) {
                    const label = id === 'presupuesto' && f.anio_fiscal
                        ? labels[key].replace('del año', `de ${f.anio_fiscal}`)
                        : labels[key];
                    dl.append(el('dt', label), el('dd', row ? money(row[key]) : 'Pendiente'));
                }
                card.append(dl);
            }

            if (f.mensaje) card.append(el('p', f.mensaje, 'note'));
            card.append(el('p', `Vía: ${f.via}`, 'meta'));

            const link = el('a', 'Ir al portal oficial', 'source');
            link.href = f.url;
            link.target = '_blank';
            link.rel = 'noopener noreferrer';
            card.append(link);
            grid.append(card);
        }

        history.replaceState(null, '', `?cui=${encodeURIComponent(cui)}&year=${encodeURIComponent(year)}&source=${encodeURIComponent(source)}`);
    } catch (err) {
        status.textContent = err.name === 'AbortError'
            ? 'La consulta superó el tiempo máximo de espera.'
            : err.message;
    } finally {
        clearTimeout(timer);
        button.disabled = false;
    }
});

const qs = new URLSearchParams(location.search);
if (qs.get('year')) document.getElementById('year').value = qs.get('year');
if (qs.get('source')) document.getElementById('source').value = qs.get('source');
const initialCui = qs.get('cui');
if (initialCui && /^[1-9][0-9]{6}$/.test(initialCui)) {
    document.getElementById('cui').value = initialCui;
    document.getElementById('buscador').requestSubmit();
}
</script>
</body>
</html>
