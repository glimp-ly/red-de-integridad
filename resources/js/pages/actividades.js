/**
 * JS para manejar filtros y modal de flyers en Actividades
 */

document.addEventListener('DOMContentLoaded', () => {
    const filterBtns = document.querySelectorAll('.filter-btn');
    const cards = document.querySelectorAll('.actividad-card');
    const noResults = document.getElementById('noResultsAct');

    filterBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            // Remover activo
            filterBtns.forEach(b => b.classList.remove('active'));
            btn.classList.add('active');

            const filterValue = btn.getAttribute('data-filter');
            let visibleCount = 0;

            cards.forEach(card => {
                if (filterValue === 'all') {
                    card.style.display = 'flex';
                    visibleCount++;
                } else {
                    if (card.getAttribute('data-status') === filterValue) {
                        card.style.display = 'flex';
                        visibleCount++;
                    } else {
                        card.style.display = 'none';
                    }
                }
            });

            // Mostrar no results si es necesario
            if (noResults) {
                noResults.style.display = visibleCount === 0 ? 'block' : 'none';
            }
        });
    });
});

// Modal Funcions
window.abrirFlyer = function(url, title) {
    const modal = document.getElementById('flyerModal');
    const img = document.getElementById('flyerModalImg');
    const caption = document.getElementById('flyerModalTitle');

    if (modal && img) {
        img.src = url;
        caption.innerText = title || '';
        modal.style.display = 'block';
        document.body.style.overflow = 'hidden'; // Evitar scroll
    }
}

window.cerrarFlyer = function() {
    const modal = document.getElementById('flyerModal');
    if (modal) {
        modal.style.display = 'none';
        document.body.style.overflow = 'auto';
    }
}

// Cerrar al clickear fuera
window.onclick = function(event) {
    const modal = document.getElementById('flyerModal');
    if (event.target == modal) {
        cerrarFlyer();
    }
}
