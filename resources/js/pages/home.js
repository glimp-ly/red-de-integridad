// modal.js - Sistema de modales para información detallada
document.addEventListener('DOMContentLoaded', function() {
    const modalOverlay = document.getElementById('modalOverlay');
    const modals = {
        eje1: document.getElementById('modalEje1'),
        eje2: document.getElementById('modalEje2'),
        eje3: document.getElementById('modalEje3')
    };

    console.log('Home.js cargado - Modales encontrados:', {
        overlay: !!modalOverlay,
        eje1: !!modals.eje1,
        eje2: !!modals.eje2,
        eje3: !!modals.eje3
    });

    // Función para abrir modal
    function openModal(modalId) {
        console.log('Abriendo modal:', modalId);
        
        if (!modalOverlay) {
            console.error('Modal overlay no encontrado');
            return;
        }
        
        // Cerrar todos los modales primero
        Object.values(modals).forEach(modal => {
            if (modal) {
                modal.style.display = 'none';
            }
        });

        // Mostrar el modal específico
        const modal = modals[modalId];
        if (modal) {
            modal.style.display = 'block';
            modalOverlay.style.display = 'flex';
            modalOverlay.classList.add('active');
            document.body.style.overflow = 'hidden';
            console.log('Modal abierto:', modal.id);
        } else {
            console.error('Modal no encontrado:', modalId);
        }
    }

    // Función para cerrar modal
    function closeModal() {
        console.log('Cerrando modal');
        
        if (!modalOverlay) return;
        
        modalOverlay.classList.remove('active');
        document.body.style.overflow = '';
        
        // Ocultar después de la animación
        setTimeout(() => {
            modalOverlay.style.display = 'none';
            Object.values(modals).forEach(modal => {
                if (modal) modal.style.display = 'none';
            });
        }, 300);
    }

    // Event delegation para botones que abren modales
    document.addEventListener('click', function(e) {
        // Buscar el elemento con data-modal-id (puede ser el elemento clickeado o un padre)
        const modalTrigger = e.target.closest('[data-modal-id]');
        if (modalTrigger) {
            e.preventDefault();
            const modalId = modalTrigger.getAttribute('data-modal-id');
            console.log('Click en trigger de modal:', modalId);
            openModal(modalId);
            return;
        }
    });

    // Cerrar modal al hacer clic fuera del contenido (en el overlay)
    if (modalOverlay) {
        modalOverlay.addEventListener('click', function(e) {
            if (e.target === modalOverlay) {
                console.log('Click en overlay');
                closeModal();
            }
        });
    }

    // Cerrar modal con tecla Escape
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && modalOverlay && modalOverlay.classList.contains('active')) {
            console.log('Tecla Escape presionada');
            closeModal();
        }
    });

    // Manejo de clics dentro del modal (incluye botón cerrar)
    Object.values(modals).forEach(modal => {
        if (modal) {
            modal.addEventListener('click', function(e) {
                const isClose = e.target.closest('[data-action="close-modal"], .modal-close');
                
                if (isClose) {
                    // Si es el botón de cerrar, cerramos aquí mismo
                    e.preventDefault();
                    closeModal();
                } else {
                    // Si es cualquier otra parte del modal, frenamos la propagación
                    e.stopPropagation();
                }
            });
        }
    });
});
