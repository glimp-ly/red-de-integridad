/* SEACE Geo - interfaz de búsqueda y mapa */

const estado = {
  pagina: 1,
  paginas: 1,
  items: [],
  markers: [],
  activo: null,
  mapa: null,
  capa: null,
  cargando: false,
};

const $ = (selector) => document.querySelector(selector);

const elementos = {
  form: $("#formBusqueda"),
  q: $("#q"),
  limpiarQ: $("#btnLimpiarQ"),
  anio: $("#anio"),
  departamento: $("#departamento"),
  objeto: $("#objeto"),
  tipo: $("#tipo"),
  limpiarFiltros: $("#btnLimpiarFiltros"),
  lista: $("#lista"),
  btnMas: $("#btnMas"),
  btnAjustar: $("#btnAjustar"),
  statTotal: $("#statTotal"),
  statUbicados: $("#statUbicados"),
  statDepts: $("#statDepts"),
  statTiempo: $("#statTiempo"),
  metaResultados: $("#metaResultados"),
  metaMapa: $("#metaMapa"),
  contador: $("#contador"),
  toast: $("#toast"),
};

function escapar(valor) {
  return String(valor ?? "")
    .replaceAll("&", "&amp;")
    .replaceAll("<", "&lt;")
    .replaceAll(">", "&gt;")
    .replaceAll('"', "&quot;")
    .replaceAll("'", "&#39;");
}

function categoria(item) {
  const texto = (item.objeto || "").toLowerCase();
  if (texto.includes("obra") && !texto.includes("consultor")) return "obra";
  if (texto.includes("servicio")) return "servicio";
  if (texto.includes("consultor")) return "consultoria";
  return "bien";
}

function montoFormato(item) {
  if (item.monto === null || item.monto === undefined) return "Monto no publicado";
  const moneda = item.moneda === "USD" ? "USD" : "PEN";
  try {
    return new Intl.NumberFormat("es-PE", {
      style: "currency",
      currency: moneda,
      maximumFractionDigits: 2,
    }).format(item.monto);
  } catch {
    return `${item.monto} ${moneda}`;
  }
}

function ubicacionTexto(item) {
  const ubicacion = item.ubicacion || {};
  return ubicacion.texto || ubicacion.departamento || "Ubicación no detectada";
}

function mostrarToast(mensaje, esError = false) {
  elementos.toast.textContent = mensaje;
  elementos.toast.classList.toggle("error", esError);
  elementos.toast.classList.add("visible");
  clearTimeout(mostrarToast.temporizador);
  mostrarToast.temporizador = setTimeout(() => {
    elementos.toast.classList.remove("visible");
  }, 5200);
}

async function cargarCatalogos() {
  try {
    const respuesta = await fetch("/api/catalogos");
    if (!respuesta.ok) throw new Error("No se pudieron cargar los catálogos");
    const datos = await respuesta.json();

    const llenar = (select, opciones, todoTexto, seleccionarPrimero = false) => {
      select.innerHTML = `<option value="">${todoTexto}</option>`;
      opciones.forEach((opcion) => {
        select.insertAdjacentHTML(
          "beforeend",
          `<option value="${escapar(opcion.id)}">${escapar(opcion.nombre)}</option>`
        );
      });
      if (seleccionarPrimero && opciones.length) select.value = opciones[0].id;
    };

    llenar(elementos.anio, datos.anios.map((anio) => ({ id: anio, nombre: anio })), "Todos los años", true);
    llenar(elementos.departamento, datos.departamentos, "Todos los departamentos");
    llenar(elementos.objeto, datos.objetos, "Todos los objetos");
    llenar(elementos.tipo, datos.tipos_seleccion, "Todos los tipos");
  } catch (error) {
    mostrarToast(error.message, true);
  }
}

function inicializarMapa() {
  if (typeof L === "undefined") {
    $("#mapa").innerHTML =
      '<div class="estado-inicial"><span class="icono-estado">✕</span><h3>Mapa no disponible</h3>' +
      "<p>No se pudo cargar Leaflet. Revisa tu conexión a internet.</p></div>";
    return;
  }
  estado.mapa = L.map("mapa", {
    center: [-9.19, -75.02],
    zoom: 5,
    zoomControl: true,
    scrollWheelZoom: true,
  });
  L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
    maxZoom: 18,
    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
  }).addTo(estado.mapa);
  estado.capa = L.layerGroup().addTo(estado.mapa);
}

function iconoPin(item, activo = false) {
  const tipo = categoria(item);
  const etiqueta = tipo === "obra" ? "O" : tipo === "servicio" ? "S" : tipo === "consultoria" ? "C" : "B";
  return L.divIcon({
    className: "pin-marker",
    html: `<div class="pin ${tipo}${activo ? " activo" : ""}"><span>${etiqueta}</span></div>`,
    iconSize: [34, 42],
    iconAnchor: [17, 42],
    popupAnchor: [0, -38],
  });
}

function popupHtml(item) {
  const ubicacion = item.ubicacion || {};
  return `
    <div class="popup-contenido">
      <p class="popup-titulo">${escapar(item.nomenclatura || "Proyecto del SEACE")}</p>
      <p class="popup-entidad">${escapar(item.entidad)}</p>
      <div class="popup-fila"><span>Objeto</span><strong>${escapar(item.objeto || "—")}</strong></div>
      <div class="popup-fila"><span>Ubicación</span><strong>${escapar(ubicacionTexto(item))}</strong></div>
      <div class="popup-fila"><span>Monto</span><strong>${escapar(montoFormato(item))}</strong></div>
      <div class="popup-fila"><span>Publicación</span><strong>${escapar(item.fecha_publicacion || "—")}</strong></div>
      <a class="popup-enlace" href="${escapar(item.seace_url)}" target="_blank" rel="noopener">Ver en SEACE ↗</a>
    </div>`;
}

function limpiarMarcadores() {
  if (!estado.capa) return;
  estado.capa.clearLayers();
  estado.markers = [];
  estado.activo = null;
}

function agregarMarcadores(nuevos, indiceInicial) {
  if (!estado.capa) return;
  nuevos.forEach((item, desplazamiento) => {
    const ubicacion = item.ubicacion || {};
    if (ubicacion.lat === null || ubicacion.lat === undefined) return;
    const indice = indiceInicial + desplazamiento;
    const marcador = L.marker([ubicacion.lat, ubicacion.lon], {
      icon: iconoPin(item),
      title: item.nomenclatura || item.entidad,
    });
    marcador.bindPopup(popupHtml(item), { maxWidth: 320 });
    marcador.on("click", () => seleccionar(indice, true));
    estado.capa.addLayer(marcador);
    estado.markers[indice] = marcador;
  });
}

function ajustarVista() {
  if (!estado.mapa) return;
  const puntos = estado.markers.filter(Boolean).map((marcador) => marcador.getLatLng());
  if (!puntos.length) {
    estado.mapa.setView([-9.19, -75.02], 5);
    return;
  }
  if (puntos.length === 1) {
    estado.mapa.setView(puntos[0], 11);
    return;
  }
  estado.mapa.fitBounds(L.latLngBounds(puntos).pad(0.12), { maxZoom: 12, padding: [40, 40] });
}

function seleccionar(indice, desdeMapa) {
  const item = estado.items[indice];
  if (!item) return;

  document.querySelectorAll(".tarjeta-proyecto.activa").forEach((nodo) => nodo.classList.remove("activa"));
  const tarjeta = document.querySelector(`.tarjeta-proyecto[data-indice="${indice}"]`);
  if (tarjeta) {
    tarjeta.classList.add("activa");
    if (desdeMapa) tarjeta.scrollIntoView({ behavior: "smooth", block: "nearest" });
  }

  if (!estado.mapa) return;
  if (estado.activo !== null && estado.markers[estado.activo]) {
    estado.markers[estado.activo].setIcon(iconoPin(estado.items[estado.activo]));
  }
  const marcador = estado.markers[indice];
  if (marcador) {
    marcador.setIcon(iconoPin(item, true));
    estado.activo = indice;
    const ubicacion = item.ubicacion;
    estado.mapa.flyTo([ubicacion.lat, ubicacion.lon], Math.max(estado.mapa.getZoom(), 9), { duration: 0.9 });
    marcador.openPopup();
  }
}

function tarjetaHtml(item, indice) {
  const tipo = categoria(item);
  const ubicacion = item.ubicacion || {};
  const sinUbicacion = ubicacion.lat === null || ubicacion.lat === undefined;
  return `
    <article class="tarjeta-proyecto" data-indice="${indice}" tabindex="0">
      <div class="tarjeta-cabecera">
        <span class="numero">${String(indice + 1).padStart(2, "0")}</span>
        <span class="badge ${tipo}">${escapar(item.objeto || "Proceso")}</span>
        <span class="fecha">${escapar(item.fecha_publicacion || "—")}</span>
      </div>
      <h3 class="nomenclatura">${escapar(item.nomenclatura || "Convocatoria sin nomenclatura")}</h3>
      <p class="entidad">${escapar(item.entidad)}</p>
      <p class="descripcion">${escapar(item.descripcion)}</p>
      <div class="tarjeta-pie">
        <span class="monto">${escapar(montoFormato(item))}</span>
        <span class="ubicacion-chip${sinUbicacion ? " sin-datos" : ""}" title="${escapar(ubicacionTexto(item))}">
          ${sinUbicacion ? "✕" : "✦"} ${escapar(ubicacionTexto(item))}
        </span>
      </div>
    </article>`;
}

function renderizarLista(nuevos, indiceInicial, anexar) {
  if (!anexar) elementos.lista.innerHTML = "";
  const html = nuevos.map((item, i) => tarjetaHtml(item, indiceInicial + i)).join("");
  if (anexar) {
    elementos.lista.insertAdjacentHTML("beforeend", html);
  } else {
    elementos.lista.innerHTML = html || estadoVacio();
  }
}

function estadoVacio() {
  return `
    <div class="estado-inicial">
      <span class="icono-estado">⌕</span>
      <h3>Sin resultados con esos filtros</h3>
      <p>Prueba con otra palabra o quita alguno de los filtros.</p>
    </div>`;
}

function esqueletos() {
  return Array.from({ length: 4 }, () => `
    <div class="esqueleto">
      <div class="esqueleto-linea corta"></div>
      <div class="esqueleto-linea larga"></div>
      <div class="esqueleto-linea"></div>
    </div>`).join("");
}

function actualizarResumen(data) {
  const conUbicacion = estado.items.filter(
    (item) => item.ubicacion?.lat !== null && item.ubicacion?.lat !== undefined
  ).length;
  const departamentos = new Set(
    estado.items.map((item) => item.ubicacion?.departamento).filter(Boolean)
  );

  elementos.statTotal.textContent = data.total.toLocaleString("es-PE");
  elementos.statUbicados.textContent = conUbicacion.toLocaleString("es-PE");
  elementos.statDepts.textContent = departamentos.size;
  elementos.statTiempo.textContent = data.desde_cache
    ? `${data.duracion_ms} ms · caché`
    : `${data.duracion_ms} ms`;
  elementos.contador.textContent = estado.items.length;
  elementos.metaResultados.textContent =
    `${estado.items.length.toLocaleString("es-PE")} de ${data.total.toLocaleString("es-PE")} · ` +
    `página ${data.pagina}/${data.paginas}`;
  elementos.metaMapa.textContent = `${conUbicacion} proyecto${conUbicacion === 1 ? "" : "s"} con coordenadas`;
  elementos.btnMas.hidden = data.pagina >= data.paginas || data.resultados.length === 0;
}

async function buscar(reiniciar = true) {
  if (estado.cargando) return;
  estado.cargando = true;
  estado.pagina = reiniciar ? 1 : estado.pagina + 1;

  const parametros = new URLSearchParams();
  parametros.set("q", elementos.q.value.trim());
  if (elementos.anio.value) parametros.set("anio", elementos.anio.value);
  if (elementos.departamento.value) parametros.set("departamento", elementos.departamento.value);
  if (elementos.objeto.value) parametros.set("objeto", elementos.objeto.value);
  if (elementos.tipo.value) parametros.set("tipo", elementos.tipo.value);
  parametros.set("pagina", String(estado.pagina));

  elementos.btnMas.disabled = true;
  if (reiniciar) {
    elementos.lista.innerHTML = esqueletos();
    limpiarMarcadores();
    estado.items = [];
  }

  try {
    const respuesta = await fetch(`/api/buscar?${parametros.toString()}`);
    const datos = await respuesta.json();
    if (!respuesta.ok) throw new Error(datos.detail || "Error al consultar el SEACE");

    estado.paginas = datos.paginas;
    const indiceInicial = estado.items.length;
    estado.items.push(...datos.resultados);
    renderizarLista(datos.resultados, indiceInicial, !reiniciar);
    agregarMarcadores(datos.resultados, indiceInicial);
    actualizarResumen(datos);

    if (reiniciar && estado.mapa) ajustarVista();
  } catch (error) {
    elementos.lista.innerHTML = estadoVacio();
    mostrarToast(`No se pudo completar la búsqueda: ${error.message}`, true);
  } finally {
    estado.cargando = false;
    elementos.btnMas.disabled = false;
  }
}

function enlazarEventos() {
  elementos.form.addEventListener("submit", (evento) => {
    evento.preventDefault();
    buscar(true);
  });

  [elementos.anio, elementos.departamento, elementos.objeto, elementos.tipo].forEach((select) => {
    select.addEventListener("change", () => buscar(true));
  });

  elementos.q.addEventListener("input", () => {
    elementos.limpiarQ.hidden = elementos.q.value.length === 0;
  });

  elementos.limpiarQ.addEventListener("click", () => {
    elementos.q.value = "";
    elementos.limpiarQ.hidden = true;
    elementos.q.focus();
  });

  document.querySelectorAll("[data-ejemplo]").forEach((boton) => {
    boton.addEventListener("click", () => {
      elementos.q.value = boton.dataset.ejemplo;
      elementos.limpiarQ.hidden = false;
      buscar(true);
    });
  });

  elementos.limpiarFiltros.addEventListener("click", () => {
    [elementos.anio, elementos.departamento, elementos.objeto, elementos.tipo].forEach((select) => {
      select.value = "";
    });
    buscar(true);
  });

  elementos.btnMas.addEventListener("click", () => buscar(false));
  elementos.btnAjustar.addEventListener("click", ajustarVista);

  elementos.lista.addEventListener("click", (evento) => {
    const tarjeta = evento.target.closest(".tarjeta-proyecto");
    if (tarjeta) seleccionar(Number(tarjeta.dataset.indice), false);
  });
  elementos.lista.addEventListener("keydown", (evento) => {
    if (evento.key !== "Enter" && evento.key !== " ") return;
    const tarjeta = evento.target.closest(".tarjeta-proyecto");
    if (tarjeta) {
      evento.preventDefault();
      seleccionar(Number(tarjeta.dataset.indice), false);
    }
  });
}

document.addEventListener("DOMContentLoaded", async () => {
  inicializarMapa();
  enlazarEventos();
  elementos.limpiarQ.hidden = elementos.q.value.length === 0;
  await cargarCatalogos();
  await buscar(true);
});
