// ================= PUBLICACIONES JS - CORREGIDO PARA PDFs Y VIDEOS =================

// Base para rutas públicas (ajusta si cambia la carpeta)
const PDF_BASE_URL = "/pdf/";

// --------------------------- INICIALIZACIÓN GENERAL ---------------------------
document.addEventListener("DOMContentLoaded", () => {
  // Marcar todas las cards como visibles inicialmente
  const documentCards = document.querySelectorAll(".document-card");
  documentCards.forEach(card => {
    card.setAttribute("data-visible", "true");
    card.style.display = "flex";
    card.style.opacity = "1";
    card.style.transform = "translateY(0)";
  });

  initSearch();
  initFilters();
  initDocumentActions();
  initDashboardAnimations();
  initPagination();
  updateFilterCounts();

  // Contador de resultados inicial
  const resultsCount = document.getElementById("resultsCount");
  if (resultsCount) {
    resultsCount.textContent = documentCards.length;
  }

  // Inicialización PDF.js (miniaturas)
  initializePDFMiniatures();

  // Verificación de archivos PDF
  // verificarTodosLosArchivos();
});

// ============================ BÚSQUEDA ============================
function initSearch() {
  const searchInput = document.getElementById("searchInput");
  const clearSearch = document.getElementById("clearSearch");
  const noResults = document.getElementById("noResults");

  if (!searchInput) return;

  searchInput.addEventListener("input", (e) => {
    const searchTerm = e.target.value.toLowerCase().trim();
    const filterActive =
      document.querySelector(".filter-btn.active")?.getAttribute("data-filter") || "all";

    if (clearSearch) {
      clearSearch.style.display = searchTerm.length > 0 ? "flex" : "none";
    }

    filterAndSearchDocuments(searchTerm, filterActive);
  });

  if (clearSearch) {
    clearSearch.addEventListener("click", () => {
      searchInput.value = "";
      clearSearch.style.display = "none";
      const filterActive =
        document.querySelector(".filter-btn.active")?.getAttribute("data-filter") || "all";
      filterAndSearchDocuments("", filterActive);
      searchInput.focus();
    });
  }
}

// ============================ FILTROS ============================
function initFilters() {
  const filterBtns = document.querySelectorAll(".filter-btn");

  filterBtns.forEach((btn) => {
    btn.addEventListener("click", function () {
      const filter = this.getAttribute("data-filter");
      const searchInput = document.getElementById("searchInput");
      const searchTerm = searchInput?.value.toLowerCase().trim() || "";

      // Reset estilos
      filterBtns.forEach((b) => {
        b.classList.remove("active");
        b.style.transform = "scale(1)";
      });

      this.classList.add("active");
      this.style.transform = "scale(0.95)";
      setTimeout(() => (this.style.transform = "scale(1)"), 150);

      // Siempre volver a la página 1 al cambiar filtro
      currentPage = 1;

      filterAndSearchDocuments(searchTerm, filter);
    });
  });
}

// ============================ FILTRO + BÚSQUEDA ============================
function filterAndSearchDocuments(searchTerm, filterType) {
  console.log(`🔍 Filtrando: "${searchTerm}", Categoría: "${filterType}"`);

  const documentCards = document.querySelectorAll(".document-card");
  const noResults = document.getElementById("noResults");
  const resultsCount = document.getElementById("resultsCount");
  let visibleCount = 0;

  documentCards.forEach((card) => {
    const cardType = card.getAttribute("data-type") || "";
    const title =
      card.querySelector(".document-title")?.textContent.toLowerCase() || "";
    const description =
      card.querySelector(".document-description")?.textContent.toLowerCase() || "";

    const matchesFilter = filterType === "all" || cardType === filterType;
    const matchesSearch =
      !searchTerm ||
      title.includes(searchTerm) ||
      description.includes(searchTerm);

    if (matchesFilter && matchesSearch) {
      card.setAttribute("data-visible", "true");
      card.style.opacity = "0";
      card.style.transform = "translateY(20px)";

      setTimeout(() => {
        card.style.transition = "all 0.4s ease";
        card.style.opacity = "1";
        card.style.transform = "translateY(0)";
        card.style.display = "flex";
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

  console.log(`✅ Elementos visibles después de filtrar: ${visibleCount}`);

  setTimeout(() => {
    if (noResults) {
      if (visibleCount === 0) {
        noResults.style.display = "flex";
        noResults.style.animation = "fadeInUp 0.5s ease";
      } else {
        noResults.style.display = "none";
      }
    }
  }, 400);

  if (resultsCount) {
    resultsCount.textContent = visibleCount;
  }

  setTimeout(() => {
    currentPage = 1;
    updatePagination();
  }, 500);

  if (!searchTerm) {
    updateFilterCounts(filterType);
  }
}

// ============================ CONTADORES DE FILTRO ============================
function updateFilterCounts() {
  const filterBtns = document.querySelectorAll(".filter-btn");
  const documentCards = document.querySelectorAll(".document-card");

  filterBtns.forEach((btn) => {
    const filterType = btn.getAttribute("data-filter");
    let count = 0;

    if (filterType === "all") {
      count = documentCards.length;
    } else {
      documentCards.forEach((card) => {
        const cardType = card.getAttribute("data-type") || "";
        if (cardType === filterType) {
          count++;
        }
      });
    }

    const countElement = btn.querySelector(".filter-count");
    if (countElement) {
      countElement.textContent = count;
    }
  });
}

// ============================ ACCIONES DOCUMENTOS (PDF / VIDEO / IMG) ============================
function initDocumentActions() {
  const actionBtns = document.querySelectorAll(".document-action");

  actionBtns.forEach((btn) => {
    btn.addEventListener("click", function (e) {
      e.stopPropagation();
      e.preventDefault();

      const card = this.closest(".document-card");
      const title = card?.querySelector(".document-title")?.textContent || "Documento";
      const type = card?.getAttribute("data-type") || "";
      const action = this.getAttribute("title") || "Acción";

      // Efecto ripple
      const ripple = document.createElement("span");
      ripple.style.position = "absolute";
      ripple.style.width = "0";
      ripple.style.height = "0";
      ripple.style.borderRadius = "50%";
      ripple.style.background = "rgba(146, 180, 89, 0.3)";
      ripple.style.transform = "translate(-50%, -50%)";
      ripple.style.left = "50%";
      ripple.style.top = "50%";
      ripple.style.animation = "ripple 0.6s ease-out";
      this.style.position = "relative";
      this.appendChild(ripple);
      setTimeout(() => ripple.remove(), 600);

      // Notificaciones
      if (typeof showDownloadNotification === "function") {
        if (action.toLowerCase().includes("descargar") || action.toLowerCase().includes("download")) {
          showDownloadNotification(title, type || "Archivo");
        } else if (typeof showNotification === "function") {
          showNotification(`${action}: ${title}`, "success");
        }
      } else if (typeof showNotification === "function") {
        showNotification(`${action}: ${title}`, "success");
      } else {
        console.log(`${action}: ${title}`);
      }
    });

    const card = btn.closest(".document-card");
    if (card) {
      card.addEventListener("click", function (e) {
        if (e.target.closest(".document-action")) return;
        this.style.transform = "scale(0.98)";
        setTimeout(() => (this.style.transform = ""), 150);
      });
    }
  });
}

// ============================ ANIMACIONES DASHBOARD ============================
function initDashboardAnimations() {
  const statCards = document.querySelectorAll(".stat-card-large");
  const typeCards = document.querySelectorAll(".type-card");

  const observer = new IntersectionObserver(
    (entries) => {
      entries.forEach((entry, index) => {
        if (entry.isIntersecting) {
          entry.target.style.opacity = "0";
          entry.target.style.transform = "translateY(20px)";
          setTimeout(() => {
            entry.target.style.transition = "all 0.5s ease";
            entry.target.style.opacity = "1";
            entry.target.style.transform = "translateY(0)";
          }, 50 * index);
          observer.unobserve(entry.target);
        }
      });
    },
    { threshold: 0.3 }
  );

  statCards.forEach((card) => observer.observe(card));
  typeCards.forEach((card) => observer.observe(card));

  const tableRows = document.querySelectorAll(".dashboard-table tbody tr");
  tableRows.forEach((row, index) => {
    row.style.opacity = "0";
    row.style.transform = "translateX(-10px)";
    setTimeout(() => {
      row.style.transition = "all 0.4s ease";
      row.style.opacity = "1";
      row.style.transform = "translateX(0)";
    }, 100 * index);
  });
}

// ============================ PAGINACIÓN ============================
let currentPage = 1;
let itemsPerPage = 9;
let totalItems = 0;

function initPagination() {
  console.log("🚀 Inicializando paginación...");
  currentPage = 1;
  itemsPerPage = 9;
  setupPaginationListeners();
  setTimeout(() => updatePagination(), 100);
}

function setupPaginationListeners() {
  const prevBtn = document.getElementById("prevBtn");
  const nextBtn = document.getElementById("nextBtn");
  const paginationNumbers = document.getElementById("paginationNumbers");

  if (prevBtn) {
    prevBtn.addEventListener("click", () => {
      if (currentPage > 1) {
        currentPage--;
        updatePagination();
        scrollToTop();
      }
    });
  }

  if (nextBtn) {
    nextBtn.addEventListener("click", () => {
      const totalPages = Math.ceil(totalItems / itemsPerPage);
      if (currentPage < totalPages) {
        currentPage++;
        updatePagination();
        scrollToTop();
      }
    });
  }

  if (paginationNumbers) {
    paginationNumbers.addEventListener("click", (e) => {
      const pageBtn = e.target.closest(".pagination-number");
      if (pageBtn) {
        const page = parseInt(pageBtn.getAttribute("data-page"));
        if (page && page !== currentPage) {
          currentPage = page;
          updatePagination();
          scrollToTop();
        }
      }
    });
  }
}

function updatePagination() {
  console.log("🔄 Actualizando paginación...");

  const allCards = document.querySelectorAll(".document-card");
  const visibleCards = Array.from(allCards).filter(
    (card) => card.getAttribute("data-visible") === "true"
  );

  totalItems = visibleCards.length;
  const totalPages = Math.ceil(totalItems / itemsPerPage);

  const paginationContainer = document.getElementById("paginationContainer");

  if (totalItems === 0) {
    if (paginationContainer) paginationContainer.style.display = "none";
    console.log("❌ No hay elementos, ocultando paginación");
    return;
  }

  if (totalPages <= 1) {
    if (paginationContainer) paginationContainer.style.display = "none";
    visibleCards.forEach((card, index) => {
      card.style.display = "flex";
      setTimeout(() => {
        card.style.opacity = "1";
        card.style.transform = "translateY(0)";
      }, 50 * index);
    });
    console.log("✅ Una sola página, mostrando todos los elementos");
    updatePaginationInfo(1, totalItems, totalItems);
    return;
  } else {
    if (paginationContainer) paginationContainer.style.display = "flex";
  }

  const startIndex = (currentPage - 1) * itemsPerPage;
  const endIndex = Math.min(startIndex + itemsPerPage, totalItems);

  console.log(`📖 Mostrando elementos ${startIndex + 1} a ${endIndex} de ${totalItems}`);

  visibleCards.forEach((card, index) => {
    if (index >= startIndex && index < endIndex) {
      card.style.display = "flex";
      setTimeout(() => {
        card.style.opacity = "1";
        card.style.transform = "translateY(0)";
      }, 50 * (index - startIndex));
    } else {
      card.style.opacity = "0";
      card.style.transform = "translateY(10px)";
      setTimeout(() => {
        card.style.display = "none";
      }, 300);
    }
  });

  updatePaginationControls(totalPages);
  updatePaginationInfo(startIndex + 1, endIndex, totalItems);
}

function updatePaginationControls(totalPages) {
  const prevBtn = document.getElementById("prevBtn");
  const nextBtn = document.getElementById("nextBtn");
  const paginationNumbers = document.getElementById("paginationNumbers");

  if (!prevBtn || !nextBtn || !paginationNumbers) return;

  prevBtn.disabled = currentPage === 1;
  nextBtn.disabled = currentPage >= totalPages;

  let paginationHTML = "";
  const maxVisiblePages = 5;

  if (totalPages <= maxVisiblePages) {
    for (let i = 1; i <= totalPages; i++) {
      paginationHTML += `<button class="pagination-number ${i === currentPage ? "active" : ""
        }" data-page="${i}">${i}</button>`;
    }
  } else {
    if (currentPage <= 3) {
      for (let i = 1; i <= 4; i++) {
        paginationHTML += `<button class="pagination-number ${i === currentPage ? "active" : ""
          }" data-page="${i}">${i}</button>`;
      }
      paginationHTML += `<span class="pagination-ellipsis">...</span>`;
      paginationHTML += `<button class="pagination-number" data-page="${totalPages}">${totalPages}</button>`;
    } else if (currentPage >= totalPages - 2) {
      paginationHTML += `<button class="pagination-number" data-page="1">1</button>`;
      paginationHTML += `<span class="pagination-ellipsis">...</span>`;
      for (let i = totalPages - 3; i <= totalPages; i++) {
        paginationHTML += `<button class="pagination-number ${i === currentPage ? "active" : ""
          }" data-page="${i}">${i}</button>`;
      }
    } else {
      paginationHTML += `<button class="pagination-number" data-page="1">1</button>`;
      paginationHTML += `<span class="pagination-ellipsis">...</span>`;
      for (let i = currentPage - 1; i <= currentPage + 1; i++) {
        paginationHTML += `<button class="pagination-number ${i === currentPage ? "active" : ""
          }" data-page="${i}">${i}</button>`;
      }
      paginationHTML += `<span class="pagination-ellipsis">...</span>`;
      paginationHTML += `<button class="pagination-number" data-page="${totalPages}">${totalPages}</button>`;
    }
  }

  paginationNumbers.innerHTML = paginationHTML;

  const pageButtons = paginationNumbers.querySelectorAll(".pagination-number");
  pageButtons.forEach((button) => {
    button.addEventListener("click", (e) => {
      const page = parseInt(e.target.getAttribute("data-page"));
      if (page && page !== currentPage) {
        currentPage = page;
        updatePagination();
        scrollToTop();
      }
    });
  });
}

function updatePaginationInfo(from, to, total) {
  const showingFrom = document.getElementById("showingFrom");
  const showingTo = document.getElementById("showingTo");
  const totalItemsEl = document.getElementById("totalItems");

  if (showingFrom) showingFrom.textContent = from;
  if (showingTo) showingTo.textContent = to;
  if (totalItemsEl) totalItemsEl.textContent = total;
}

function scrollToTop() {
  window.scrollTo({ top: 0, behavior: "smooth" });
}

// ============================ ANIMACIONES GENERALES (CSS) ============================
const style = document.createElement("style");
style.textContent = `
  @keyframes ripple {
    to {
      width: 200px;
      height: 200px;
      opacity: 0;
    }
  }
  
  @keyframes fadeInUp {
    from {
      opacity: 0;
      transform: translateY(30px);
    }
    to {
      opacity: 1;
      transform: translateY(0);
    }
  }
`;
document.head.appendChild(style);

// ----- MODAL DE VIDEO -----
function abrirVideo(videoUrl) {
  const modal = document.getElementById('videoModal');
  const videoFrame = document.getElementById('videoFrame');

  videoFrame.src = videoUrl;
  modal.style.display = 'block';
  document.body.classList.add('modal-open');
  document.body.style.overflow = 'hidden';
}

function cerrarVideo() {
  const modal = document.getElementById('videoModal');
  const videoFrame = document.getElementById('videoFrame');

  modal.style.display = 'none';
  document.body.classList.remove('modal-open');
  videoFrame.src = '';
  document.body.style.overflow = '';
}

// Cerrar modal al hacer clic fuera del contenido
document.getElementById('videoModal')?.addEventListener('click', function (e) {
  if (e.target === this) {
    cerrarVideo();
  }
});

// Cerrar modal con tecla ESC
document.addEventListener('keydown', function (e) {
  if (e.key === 'Escape') {
    cerrarVideo();
  }
});


// ----- MODAL DE IMAGEN -----
function abrirImagen(imagenUrl, titulo) {
  const modal = document.getElementById('imageModal');
  const imagen = document.getElementById('imageModalImg');
  const tituloElement = document.getElementById('imageModalTitle');

  imagen.src = imagenUrl;
  imagen.alt = titulo;
  tituloElement.textContent = titulo;

  modal.style.display = 'block';
  document.body.classList.add('modal-open');
}

function cerrarImagen() {
  const modal = document.getElementById('imageModal');
  modal.style.display = 'none';
  document.body.classList.remove('modal-open');
}


// ============================ PDF.js - MINIATURAS ============================
console.log("=== INICIANDO CARGA DE MINIATURAS PDF ===");

function initializePDFMiniatures() {
  if (typeof pdfjsLib === "undefined") {
    console.log("❌ PDF.js no cargado, reintentando...");
    setTimeout(initializePDFMiniatures, 500);
    return;
  }

  console.log("✅ PDF.js cargado, configurando...");
  pdfjsLib.GlobalWorkerOptions.workerSrc =
    "https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.4.120/pdf.worker.min.js";

  loadAllPDFThumbnails();
}

function loadAllPDFThumbnails() {
  const containers = document.querySelectorAll('.pdf-thumbnail-container');
  containers.forEach(container => {
      const url = container.getAttribute('data-url');
      if (url) {
          loadPDFThumbnailDirect(container.id, url, 1);
      }
  });
}

function loadPDFThumbnailDirect(containerId, pdfUrl, pageNumber = 1) {
  const container = document.getElementById(containerId);
  if (!container) {
    console.error("❌ No se encuentra el contenedor:", containerId);
    return;
  }

  console.log("🔄 Cargando miniatura para:", pdfUrl);

  container.innerHTML = `
    <div class="pdf-loading">
      <div class="pdf-spinner"></div>
      <span>Cargando PDF...</span>
    </div>
  `;

  pdfjsLib
    .getDocument(pdfUrl)
    .promise.then((pdfDoc) => {
      console.log("✅ PDF cargado:", pdfUrl, "Páginas:", pdfDoc.numPages);
      return pdfDoc.getPage(pageNumber);
    })
    .then((page) => {
      const viewport = page.getViewport({ scale: 0.6 });
      const canvas = document.createElement("canvas");
      const context = canvas.getContext("2d");
      canvas.width = viewport.width;
      canvas.height = viewport.height;
      canvas.className = "pdf-thumbnail";

      return page
        .render({
          canvasContext: context,
          viewport: viewport,
        })
        .promise.then(() => {
          container.innerHTML = "";
          container.appendChild(canvas);
          console.log("🎉 Miniatura cargada exitosamente para:", containerId);
        });
    })
    .catch((error) => {
      console.error("❌ Error cargando PDF:", pdfUrl, error);
      container.innerHTML = `
        <div class="pdf-error">
          <div>❌ Error al cargar PDF</div>
          <small>${error.message}</small>
        </div>
      `;
    });
}

// ============================ DESCARGA PDF SIMPLE ============================
function descargarPDF(pdfSource) {
  let pdfUrl = pdfSource;
  if (!pdfSource.startsWith('http') && !pdfSource.startsWith('/')) {
      pdfUrl = PDF_BASE_URL + pdfSource;
  }
  
  console.log("🔄 Iniciando descarga:", pdfUrl);

  const link = document.createElement("a");
  link.href = pdfUrl;
  link.download = pdfSource.split('/').pop(); // Extract filename
  link.target = "_blank";
  link.rel = "noopener noreferrer";

  document.body.appendChild(link);
  link.click();
  document.body.removeChild(link);

  console.log("✅ Descarga iniciada para:", pdfFileName);

  setTimeout(() => {
    verificarDescarga(pdfUrl);
  }, 2000);
}

function verificarDescarga(url) {
  fetch(url, { method: "HEAD" })
    .then((response) => {
      if (response.ok) {
        console.log("✅ Archivo accesible:", url);
      } else {
        console.error("❌ Archivo no accesible:", url, "Status:", response.status);
        alert("El archivo no está disponible. Código: " + response.status);
      }
    })
    .catch((error) => {
      console.error("❌ Error verificando archivo:", url, error);
      alert("Error al acceder al archivo: " + error.message);
    });
}

// function verificarTodosLosArchivos() {
//   const archivos = [
//     "ReporteN01.pdf",
//     "ReporteN02.pdf",
//     "ReporteN03.pdf",
//     "ReporteN04.pdf",
//     "ReporteN05.pdf",
//     "ReporteN06.pdf",
//     "ReporteN07.pdf",
//     "ReporteN08.pdf",
//     "ReporteN09.pdf",
//     "BOLETIN_INTEGRIDAD.pdf",
//     "Instituto López Albújar - reporte 1 - junio 2023.pdf",
//   ];

//   console.log("🔍 Verificando archivos PDF...");
//   archivos.forEach((archivo) => {
//     const url = PDF_BASE_URL + encodeURIComponent(archivo).replace(/%20/g, " ");
//     fetch(url, { method: "HEAD" })
//       .then((response) => {
//         console.log(response.ok ? "✅" : "❌", url, "- Status:", response.status);
//       })
//       .catch((error) => {
//         console.log("❌", url, "- Error:", error.message);
//       });
//   });
// }

// --- HACER FUNCIONES GLOBALES PARA LOS ONCLICK DEL BLADE ---
window.abrirVideo = abrirVideo;
window.cerrarVideo = cerrarVideo;
window.abrirImagen = abrirImagen;
window.cerrarImagen = cerrarImagen;

// si usas la función de descarga de este archivo:
window.descargarPDF = descargarPDF;
