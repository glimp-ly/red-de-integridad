/* ================= QUE-HACEMOS.JS / SERVICES.JS - CORREGIDO ================= */

/**
 * Importamos el JSON directamente desde resources/js/data
 * (asegúrate que el archivo exista: resources/js/data/estandares_integridad.json)
 */
import ESTANDARES_DATA from "../data/estandares_integridad.json";

/**
 * Rutas de imágenes por ID
 * Asumiendo que están en public/img/Estandar_01.png, etc.
 * Si tu carpeta es otra, ajusta las rutas (por ejemplo /images/...)
 */
const IMAGES_BY_ID = {
  1: "/images/Estandar_01.webp",
  2: "/images/Estandar_02.webp",
  3: "/images/Estandar_03.webp",
  4: "/images/Estandar_04.webp",
  5: "/images/Estandar_05.webp",
  6: "/images/Estandar_06.webp",
  7: "/images/Estandar_07.webp",
  8: "/images/Estandar_08.webp",
  9: "/images/Estandar_09.webp",
  10: "/images/Estandar_10.webp",
  11: "/images/Estandar_11.webp",
  12: "/images/Estandar_12.webp",
  13: "/images/Estandar_13.webp",
  14: "/images/Estandar_14.webp",
  15: "/images/Estandar_15.webp",
};

// Mapeo de nombres de estándares según la imagen
const NOMBRES_ESTANDARES = {
  1: "El proyecto de inversión pública cierra brechas y es de interés público",
  2: "Gestión integral de riesgos durante la ejecución de la inversión pública",
  3: "Presentación oportuna de la Declaración Jurada de Intereses (DJI)",
  4: "Calidad del Expediente Técnico de Obra (ETO)",
  5: "Acuerdos de colaboración público-privada",
  6: "La convocatoria contiene reglas de juego transparentes",
  7: "Absolución motivada de consultas y observaciones",
  8: "Pluralidad de propuestas y trato igualitario",
  9: "Fiscalización posterior oportuna de la propuesta ganadora",
  10: "Suscripción de contrato de acuerdo a requisitos legales",
  11: "Supervisión de obra permanente y preventiva",
  12: "Adicionales y ampliaciones de plazo motivados",
  13: "Valorización de obra y pago oportuno y transparente",
  14: "Entidad absuelve las situaciones adversas de la CGR oportunamente",
  15: "Recepción de obra de acuerdo con el ETO",
};

/* ===== Carga del JSON (ya importado) ===== */
async function ensureDataLoaded() {
  // Si más adelante quieres transformar o filtrar, este es el punto
  return ESTANDARES_DATA;
}

/* ===== Inicialización ===== */
document.addEventListener("DOMContentLoaded", () => {
  initSearch();
  initFilters();
  initStandardCards();
  initResourceActions();
  updateFilterCounts();
  updateStandardTitles(); // Actualizar títulos según mapa NOMBRES_ESTANDARES
});

/* ===== Actualizar títulos según la imagen ===== */
function updateStandardTitles() {
  const standardCards = document.querySelectorAll(".standard-card");
  standardCards.forEach((card) => {
    const standardId = Number(card.getAttribute("data-standard"));
    const newTitle = NOMBRES_ESTANDARES[standardId];
    const titleElement = card.querySelector(".standard-title");
    if (newTitle && titleElement) {
      titleElement.textContent = newTitle;
    }
  });
}

/* ===== Búsqueda ===== */
function initSearch() {
  const searchInput = document.getElementById("searchInput");
  const clearSearch = document.getElementById("clearSearch");
  if (!searchInput) return;

  searchInput.addEventListener("input", (e) => {
    const searchTerm = e.target.value.toLowerCase().trim();
    const filterActive =
      document.querySelector(".filter-btn.active")?.getAttribute("data-filter") || "todos";

    if (clearSearch) {
      clearSearch.style.display = searchTerm.length > 0 ? "flex" : "none";
    }

    filterAndSearchStandards(searchTerm, filterActive);
  });

  clearSearch?.addEventListener("click", () => {
    searchInput.value = "";
    clearSearch.style.display = "none";
    const filterActive =
      document.querySelector(".filter-btn.active")?.getAttribute("data-filter") || "todos";
    filterAndSearchStandards("", filterActive);
    searchInput.focus();
  });
}

/* ===== Filtros ===== */
function initFilters() {
  const filterBtns = document.querySelectorAll(".filter-btn");
  filterBtns.forEach((btn) => {
    btn.addEventListener("click", function () {
      const filter = this.getAttribute("data-filter");
      const searchInput = document.getElementById("searchInput");
      const searchTerm = searchInput?.value.toLowerCase().trim() || "";

      filterBtns.forEach((b) => {
        b.classList.remove("active");
        b.style.transform = "scale(1)";
      });

      this.classList.add("active");
      this.style.transform = "scale(0.95)";
      setTimeout(() => (this.style.transform = "scale(1)"), 150);

      filterAndSearchStandards(searchTerm, filter);
    });
  });
}

/* ===== Filtrar + Buscar ===== */
function filterAndSearchStandards(searchTerm, filterType) {
  const standardCards = document.querySelectorAll(".standard-card");
  const noResults = document.getElementById("noResults");
  let visibleCount = 0;

  standardCards.forEach((card) => {
    const category = card.getAttribute("data-phase") || "otros";
    const title =
      card.querySelector(".standard-title")?.textContent.toLowerCase() || "";
    const risks =
      card.querySelector(".standard-detail:nth-child(1) p")?.textContent.toLowerCase() || "";
    const indicators =
      card.querySelector(".standard-detail:nth-child(2) p")?.textContent.toLowerCase() || "";
    const actions =
      card.querySelector(".standard-detail:nth-child(3) p")?.textContent.toLowerCase() || "";

    const matchesFilter = filterType === "todos" || category === filterType;
    const matchesSearch =
      !searchTerm ||
      title.includes(searchTerm) ||
      risks.includes(searchTerm) ||
      indicators.includes(searchTerm) ||
      actions.includes(searchTerm);

    if (matchesFilter && matchesSearch) {
      card.setAttribute("data-visible", "true");
      card.style.display = "block";
      card.style.opacity = "0";
      card.style.transform = "translateY(20px)";

      setTimeout(() => {
        card.style.transition = "all 0.4s ease";
        card.style.opacity = "1";
        card.style.transform = "translateY(0)";
      }, 50 * visibleCount);

      visibleCount++;
    } else {
      card.setAttribute("data-visible", "false");
      card.style.transition = "all 0.3s ease";
      card.style.opacity = "0";
      card.style.transform = "scale(0.9)";
      setTimeout(() => (card.style.display = "none"), 300);
    }
  });

  setTimeout(() => {
    if (visibleCount === 0 && noResults) {
      noResults.style.display = "flex";
      noResults.style.animation = "fadeInUp 0.5s ease";
    } else if (noResults) {
      noResults.style.display = "none";
    }
  }, 400);

  updateFilterCounts(); // actualizar contadores después del filtro
}

/* ===== Contadores ===== */
function updateFilterCounts() {
  const filterBtns = document.querySelectorAll(".filter-btn");
  const cards = document.querySelectorAll('.standard-card[data-visible="true"]'); // solo visibles

  filterBtns.forEach((btn) => {
    const type = btn.getAttribute("data-filter");
    let count = 0;

    if (type === "todos") {
      count = cards.length;
    } else {
      cards.forEach((c) => {
        const cat = c.getAttribute("data-phase") || "otros";
        if (cat === type) count++;
      });
    }

    const el = btn.querySelector(".filter-count");
    if (el) el.textContent = count;
  });
}

/* ===== Cards + Modal ===== */
let lastFocusedElement = null;

function initStandardCards() {
  const standardCards = document.querySelectorAll(".standard-card");

  standardCards.forEach((card) => {
    card.setAttribute("data-visible", "true");

    card.addEventListener("click", function (e) {
      if (e.target.closest("a") || e.target.closest("button")) return;
      openStandardModal(this);
    });

    card.addEventListener("keydown", function (e) {
      if (e.key === "Enter" || e.key === " ") {
        e.preventDefault();
        openStandardModal(this);
      }
    });

    card.addEventListener("mouseenter", function () {
      this.style.transform = "translateY(-4px)";
    });

    card.addEventListener("mouseleave", function () {
      this.style.transform = "";
    });
  });

  initModal();
}

function initModal() {
  const modalContainer = document.getElementById("modalContainer");
  const modalOverlay = document.getElementById("modalOverlay");
  const modalClose = document.getElementById("modalClose");

  modalOverlay?.addEventListener("click", closeModal);
  modalClose?.addEventListener("click", closeModal);

  document.addEventListener("keydown", (e) => {
    if (e.key === "Escape" && modalContainer?.classList.contains("active")) {
      closeModal();
    }
  });
}

/* ===== Render del modal compacto ===== */
function renderModalFromData(modalContentNew, item) {
  // Header
  modalContentNew.querySelector(".modal-number-new").textContent = item.id;

  // Usar el nombre oficial del estándar
  const imageTitle = NOMBRES_ESTANDARES[item.id];
  modalContentNew.querySelector(".modal-title-new").textContent =
    imageTitle || item.titulo_corto;

  // Estándar y Riesgo
  const std = modalContentNew.querySelector(
    '.section-new[data-kind="estandar"] .section-text'
  );
  const risk = modalContentNew.querySelector(
    '.section-new[data-kind="riesgo"] .section-text'
  );
  if (std) std.textContent = item.estandar;
  if (risk) risk.textContent = item.riesgo;

  // Indicadores
  const indicadoresList = modalContentNew.querySelector(".indicadores-list");
  if (indicadoresList) {
    indicadoresList.replaceChildren(
      ...item.indicadores.map((txt) => {
        const p = document.createElement("p");
        p.textContent = txt;
        return p;
      })
    );
  }

  // Globo/condición
  const bubble = document.getElementById("bubbleBox");
  if (bubble) {
    bubble.textContent = item.condicion;
    bubble.className = "speech-bubble";
  }

  // Medios de verificación
  const verGrid = modalContentNew.querySelector(".verificacion-grid");
  if (verGrid) {
    verGrid.replaceChildren(
      ...item.medios_verificacion.map((txt, i) => {
        const wrap = document.createElement("div");
        wrap.className = "verificacion-item-new";
        const num = document.createElement("span");
        num.className = "verificacion-number-new";
        num.textContent = String(i + 1);
        const p = document.createElement("p");
        p.className = "verificacion-text-new";
        p.textContent = txt;
        wrap.append(num, p);
        return wrap;
      })
    );
  }
}

/* ===== Abre el modal y aplica tema por grupo ===== */
async function openStandardModal(card) {
  const modalContainer = document.getElementById("modalContainer");
  const modalContentNew = document.getElementById("modalContentNew");
  if (!modalContainer || !modalContentNew) return;

  lastFocusedElement = document.activeElement;
  const id = Number(card.getAttribute("data-standard"));

  try {
    const data = await ensureDataLoaded();
    const item = data.find((x) => Number(x.id) === id);
    if (!item) return;

    renderModalFromData(modalContentNew, item);

    // Tema por grupos
    modalContainer.classList.remove(
      "modal-theme--blue",
      "modal-theme--red",
      "modal-theme--green"
    );

    if (id >= 1 && id <= 5) {
      modalContainer.classList.add("modal-theme--blue");
    } else if (id >= 6 && id <= 9) {
      modalContainer.classList.add("modal-theme--red");
    } else {
      modalContainer.classList.add("modal-theme--green");
    }

    // Ilustración
    const img = document.getElementById("modalIllustration");
    if (img) {
      const byId = IMAGES_BY_ID[id];
      if (byId) {
        img.src = byId;
        img.alt = `Ilustración Estándar ${id}`;
      }
    }

    modalContainer.classList.add("active");
    document.body.style.overflow = "hidden";
    document.getElementById("modalClose")?.focus();
  } catch (err) {
    console.error("Error al abrir modal:", err);
  }
}

function closeModal() {
  const modalContainer = document.getElementById("modalContainer");
  if (modalContainer) {
    modalContainer.classList.remove("active");
    document.body.style.overflow = "";
    if (lastFocusedElement && typeof lastFocusedElement.focus === "function") {
      lastFocusedElement.focus();
    }
  }
}

/* ===== Recursos (ripple y aviso) ===== */
function initResourceActions() {
  const resourceBtns = document.querySelectorAll(".resource-btn");

  resourceBtns.forEach((btn) => {
    btn.addEventListener("click", function (e) {
      e.stopPropagation();
      e.preventDefault();

      const title =
        this.closest(".resource-card")?.querySelector("h4")?.textContent ||
        "Recurso";

      const ripple = document.createElement("span");
      ripple.style.position = "absolute";
      ripple.style.width = "0";
      ripple.style.height = "0";
      ripple.style.borderRadius = "50%";
      ripple.style.background = "rgba(255,255,255,0.5)";
      ripple.style.transform = "translate(-50%,-50%)";
      ripple.style.left = "50%";
      ripple.style.top = "50%";
      ripple.style.animation = "ripple 0.6s ease-out";

      this.style.position = "relative";
      this.appendChild(ripple);

      setTimeout(() => ripple.remove(), 600);

      if (typeof showDownloadNotification === "function") {
        showDownloadNotification(`${title}`, "");
      } else if (typeof showNotification === "function") {
        showNotification(`Descargando: ${title}`, "success");
      }
    });
  });

  const style = document.createElement("style");
  style.textContent = `@keyframes ripple{to{width:200px;height:200px;opacity:0}}`;
  document.head.appendChild(style);
}
