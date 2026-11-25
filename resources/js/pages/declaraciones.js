import limites from '../data/lambayeque-limites.json';

const byId = id => document.getElementById(id);
const page = document.querySelector('.dji-page');
const dateFormatter = new Intl.DateTimeFormat('es-PE', { dateStyle: 'medium', timeZone: 'UTC' });
const numberFormatter = new Intl.NumberFormat('es-PE');

function element(tag, text, className) {
    const node = document.createElement(tag);
    if (text !== undefined) node.textContent = text;
    if (className) node.className = className;
    return node;
}

function formatDate(value) {
    if (!value) return '';
    const date = new Date(`${value}T00:00:00Z`);
    return Number.isFinite(date.valueOf()) ? dateFormatter.format(date) : '';
}

function openDeclaration(name, record) {
    byId('dji-detail-name').textContent = name;
    const fields = [
        ['Código de declaración', record.codigo_ddjj],
        ['Entidad', record.entidad],
        ['Cargo', record.cargo],
        ['Fecha de presentación', formatDate(record.fecha_presentacion)],
        ['Inicio de cargo', formatDate(record.fecha_inicio_cargo)],
        ['Cese de cargo', formatDate(record.fecha_cese_cargo)],
    ];
    const list = byId('dji-detail-fields');
    list.replaceChildren();
    for (const [label, value] of fields) {
        if (value) list.append(element('dt', label), element('dd', value));
    }
    byId('dji-detail').showModal();
}

function declarationRow(record) {
    const name = [record.nombres, record.apellido_paterno, record.apellido_materno].filter(Boolean).join(' ');
    const row = element('li', undefined, 'dji-row');
    const initials = name.split(/\s+/).slice(0, 2).map(word => word[0]).join('');
    const avatar = element('span', initials, 'dji-avatar');
    avatar.setAttribute('aria-hidden', 'true');
    const summary = element('div');
    summary.append(element('h3', name), element('p', record.cargo || record.entidad));
    summary.append(element('p', [formatDate(record.fecha_presentacion), record.codigo_ddjj].filter(Boolean).join(' · '), 'dji-date'));
    const action = element('button', 'Ver ficha', 'dji-button dji-button-secondary');
    action.type = 'button';
    action.setAttribute('aria-label', `Ver ficha de ${name}`);
    action.addEventListener('click', () => openDeclaration(name, record));
    row.append(avatar, summary, action);
    return row;
}

const form = byId('dji-form');
const results = byId('dji-results');
const status = byId('dji-status');
const pagination = byId('dji-pagination');
const previous = byId('dji-previous');
const next = byId('dji-next');
let filters = new URLSearchParams();
let currentPage = 1;
let pending;

async function loadDeclarations(pageNumber) {
    pending?.abort();
    const request = new AbortController();
    pending = request;
    const params = new URLSearchParams(filters);
    params.set('pagina', pageNumber);
    results.replaceChildren();
    status.textContent = 'Cargando declaraciones…';
    pagination.hidden = true;

    try {
        const response = await fetch(`${page.dataset.djiApi}?${params}`, {
            headers: { Accept: 'application/json' },
            signal: AbortSignal.any([request.signal, AbortSignal.timeout(12000)]),
        });
        if (!response.ok) throw new Error(String(response.status));
        const { datos, paginacion, fuente } = await response.json();
        if (request.signal.aborted) return;
        currentPage = paginacion.pagina;
        const total = paginacion.total;
        const noun = total === 1 ? 'declaración encontrada' : 'declaraciones encontradas';
        status.textContent = `${numberFormatter.format(total)} ${noun}`;
        results.replaceChildren(...datos.map(declarationRow));
        if (!total) results.append(element('li', 'No hay registros para estos filtros.', 'dji-empty'));
        byId('dji-page-label').textContent = `Página ${currentPage} de ${paginacion.ultima_pagina}`;
        previous.disabled = currentPage <= 1;
        next.disabled = currentPage >= paginacion.ultima_pagina;
        pagination.hidden = paginacion.ultima_pagina <= 1;
        const sourceDate = formatDate(fuente.actualizado_al);
        byId('dji-source-date').textContent = sourceDate ? ` · Corte del ${sourceDate}` : '';
    } catch (error) {
        if (request.signal.aborted) return;
        status.textContent = error.message === '429'
            ? 'Se alcanzó el límite de consultas. Intenta de nuevo en un minuto.'
            : 'No se pudieron cargar las declaraciones.';
        const retry = element('button', 'Reintentar', 'dji-button dji-button-secondary');
        retry.type = 'button';
        retry.addEventListener('click', () => void loadDeclarations(pageNumber));
        const item = element('li', undefined, 'dji-empty');
        item.append(retry);
        results.replaceChildren(item);
    }
}

function searchDeclarations() {
    const values = [...new FormData(form)].map(([name, value]) => [name, value.trim()]);
    filters = new URLSearchParams(values.filter(([, value]) => value));
    void loadDeclarations(1);
}

form.addEventListener('submit', event => {
    event.preventDefault();
    searchDeclarations();
});
form.querySelectorAll('select').forEach(select => select.addEventListener('change', searchDeclarations));
previous.addEventListener('click', () => void loadDeclarations(currentPage - 1));
next.addEventListener('click', () => void loadDeclarations(currentPage + 1));
searchDeclarations();

const projectSource = 'https://apps8.contraloria.gob.pe/SPIC/srvDownload/ViewPDF?CRES_CODIGO=2024CSI530400046&TIPOARCHIVO=ADJUNTO';
const projects = [
    { name: 'Puente La Zaranda y accesos', code: '2437748', location: 'Pítipo, Ferreñafe', coordinates: [-6.49455, -79.754753] },
    { name: 'Puente Collasiq y accesos', code: '2437753', location: 'Picsi y José Leonardo Ortiz, Chiclayo', coordinates: [-6.73745, -79.811978] },
];

function normalize(value) {
    return value.normalize('NFD').replace(/\p{Diacritic}/gu, '').toLowerCase().trim();
}

function projectLink(label, href) {
    const link = element('a', label, 'dji-button dji-button-secondary');
    link.href = href;
    link.target = '_blank';
    link.rel = 'noopener noreferrer';
    return link;
}

function setupMap(L) {
    const map = L.map('dji-map', { scrollWheelZoom: false, zoomControl: false, attributionControl: false });
    L.control.zoom({ position: 'topright', zoomInTitle: 'Acercar', zoomOutTitle: 'Alejar' }).addTo(map);
    L.control.attribution({ prefix: false }).addTo(map)
        .addAttribution('<a href="https://www.naturalearthdata.com/" target="_blank" rel="noopener">Natural Earth</a> · <a href="https://www.geoboundaries.org/" target="_blank" rel="noopener">geoBoundaries</a>');
    L.geoJSON(limites, {
        interactive: false,
        style: feature => ({
            color: feature.properties.name === 'Lambayeque' ? '#7898c6' : '#bacbc1',
            fillColor: feature.properties.name === 'Lambayeque' ? '#d3e5ff' : '#edf1e7',
            fillOpacity: 1,
            weight: 1.25,
        }),
    }).addTo(map);
    const markers = L.layerGroup().addTo(map);
    const list = byId('dji-projects');
    const detail = byId('dji-project-detail');
    const search = byId('dji-project-query');

    function selectProject(project) {
        map.setView(project.coordinates, 11, { animate: false });
        detail.hidden = false;
        const links = element('div', undefined, 'dji-project-links');
        const coordinateQuery = encodeURIComponent(project.coordinates.join(','));
        links.append(projectLink('Abrir en Google Maps', `https://www.google.com/maps/search/?api=1&query=${coordinateQuery}`),
            projectLink('Ver informe de la Contraloría', projectSource));
        detail.replaceChildren(element('h3', project.name), element('p', `${project.location} · CUI ${project.code}`), links);
    }

    function renderProjects() {
        const terms = normalize(search.value).split(/\s+/).filter(Boolean);
        const matches = projects.filter(project => {
            const text = normalize(`${project.name} ${project.code} ${project.location}`);
            return terms.every(term => text.includes(term));
        });
        list.replaceChildren();
        markers.clearLayers();
        detail.hidden = true;
        byId('dji-map-status').textContent = `${matches.length} ${matches.length === 1 ? 'obra encontrada' : 'obras encontradas'}`;

        for (const project of matches) {
            const action = element('button', project.name, 'dji-project-button');
            action.type = 'button';
            action.append(element('span', `CUI ${project.code} · ${project.location}`));
            action.addEventListener('click', () => selectProject(project));
            const item = element('li');
            item.append(action);
            list.append(item);
            const icon = L.divIcon({ className: 'dji-map-pin', iconSize: [30, 34], iconAnchor: [15, 32], html: '<span></span>' });
            const marker = L.marker(project.coordinates, { title: project.name, icon });
            marker.on('click', () => selectProject(project)).addTo(markers);
            marker.getElement().setAttribute('aria-label', `Ubicar ${project.name}`);
        }
        if (matches.length === 1) selectProject(matches[0]);
        else map.fitBounds([[-7.25, -80.55], [-5.43, -79.12]], { padding: [12, 12], animate: false });
    }

    map.setView([-6.5, -79.8], 8);
    search.addEventListener('input', renderProjects);
    renderProjects();
}

if (window.L) setupMap(window.L);
else byId('dji-map-status').textContent = 'No se pudo cargar el mapa.';
