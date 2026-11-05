/* ========================================
   WEBMAIL - JAVASCRIPT
   ======================================== */

document.addEventListener('DOMContentLoaded', () => {
    // ==== PASSWORD TOGGLE (WEBMAIL LOGIN) ====
    const toggleWebmailPassword = document.getElementById('toggleWebmailPassword');
    const emailPasswordInput = document.getElementById('email_password');

    if (toggleWebmailPassword && emailPasswordInput) {
        toggleWebmailPassword.addEventListener('click', () => {
            const isPassword = emailPasswordInput.type === 'password';
            emailPasswordInput.type = isPassword ? 'text' : 'password';

            const icon = toggleWebmailPassword.querySelector('i');
            if (icon) {
                icon.classList.toggle('fa-eye');
                icon.classList.toggle('fa-eye-slash');
            }

            emailPasswordInput.focus();
        });
    }

    // ==== CONFIRMACIONES DE ELIMINACIÓN ====
    const deleteForms = document.querySelectorAll('form[data-confirm-delete]');
    
    deleteForms.forEach(form => {
        form.addEventListener('submit', (e) => {
            const message = form.dataset.confirmDelete || '¿Estás seguro de que deseas eliminar este correo?';
            if (!confirm(message)) {
                e.preventDefault();
            }
        });
    });

    // ==== VALIDACIÓN DE FORMULARIO DE COMPOSICIÓN ====
    const composeForm = document.getElementById('webmail-compose-form');
    
    if (composeForm) {
        composeForm.addEventListener('submit', (e) => {
            const toField = document.getElementById('to');
            const subjectField = document.getElementById('subject');
            const bodyField = document.getElementById('body');
            
            let errors = [];
            
            // Validar campo "Para"
            if (!toField.value.trim()) {
                errors.push('El campo "Para" es obligatorio.');
            } else if (!isValidEmail(toField.value.trim())) {
                errors.push('El correo electrónico no es válido.');
            }
            
            // Validar asunto
            if (!subjectField.value.trim()) {
                errors.push('El campo "Asunto" es obligatorio.');
            }
            
            // Validar cuerpo
            if (!bodyField.value.trim()) {
                errors.push('El mensaje no puede estar vacío.');
            }
            
            if (errors.length > 0) {
                e.preventDefault();
                showToast('Error de validación', errors.join(' '), 'error');
            }
        });
        
        // Contador de caracteres para el asunto (opcional)
        const subjectField = document.getElementById('subject');
        const charCounter = document.getElementById('subject-char-counter');
        
        if (subjectField && charCounter) {
            subjectField.addEventListener('input', () => {
                const length = subjectField.value.length;
                charCounter.textContent = `${length} caracteres`;
                
                if (length > 100) {
                    charCounter.style.color = '#ef4444';
                } else {
                    charCounter.style.color = 'var(--ri-text-light)';
                }
            });
        }
    }

    // ==== FUNCIÓN DE VALIDACIÓN DE EMAIL ====
    function isValidEmail(email) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return emailRegex.test(email);
    }

    // ==== TOAST NOTIFICATIONS ====
    function showToast(title, message, type = 'info') {
        // Crear elemento de toast si no existe
        let toastContainer = document.getElementById('webmail-toast-container');
        
        if (!toastContainer) {
            toastContainer = document.createElement('div');
            toastContainer.id = 'webmail-toast-container';
            toastContainer.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                z-index: 9999;
                display: flex;
                flex-direction: column;
                gap: 10px;
            `;
            document.body.appendChild(toastContainer);
        }
        
        // Crear toast
        const toast = document.createElement('div');
        toast.className = `webmail-toast webmail-toast-${type}`;
        toast.style.cssText = `
            background: white;
            border-radius: 12px;
            padding: 1rem 1.25rem;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
            border-left: 4px solid ${type === 'error' ? '#ef4444' : '#7BA659'};
            min-width: 300px;
            max-width: 400px;
            animation: slideIn 0.3s ease;
        `;
        
        toast.innerHTML = `
            <div style="display: flex; align-items: start; gap: 0.75rem;">
                <i class="fas fa-${type === 'error' ? 'exclamation-circle' : 'check-circle'}" 
                   style="color: ${type === 'error' ? '#ef4444' : '#7BA659'}; font-size: 1.2rem; margin-top: 2px;"></i>
                <div style="flex: 1;">
                    <div style="font-weight: 600; color: #1f2937; margin-bottom: 0.25rem;">${title}</div>
                    <div style="font-size: 0.9rem; color: #6b7280;">${message}</div>
                </div>
                <button onclick="this.parentElement.parentElement.remove()" 
                        style="background: none; border: none; color: #9ca3af; cursor: pointer; font-size: 1.2rem; padding: 0;">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        `;
        
        toastContainer.appendChild(toast);
        
        // Auto-remove después de 5 segundos
        setTimeout(() => {
            toast.style.animation = 'slideOut 0.3s ease';
            setTimeout(() => toast.remove(), 300);
        }, 5000);
    }

    // ==== ANIMACIONES CSS PARA TOAST ====
    if (!document.getElementById('webmail-toast-styles')) {
        const style = document.createElement('style');
        style.id = 'webmail-toast-styles';
        style.textContent = `
            @keyframes slideIn {
                from {
                    transform: translateX(100%);
                    opacity: 0;
                }
                to {
                    transform: translateX(0);
                    opacity: 1;
                }
            }
            
            @keyframes slideOut {
                from {
                    transform: translateX(0);
                    opacity: 1;
                }
                to {
                    transform: translateX(100%);
                    opacity: 0;
                }
            }
        `;
        document.head.appendChild(style);
    }

    // ==== SELECCIÓN DE EMAILS (FUTURO) ====
    const emailCheckboxes = document.querySelectorAll('.email-checkbox');
    const selectAllCheckbox = document.getElementById('select-all-emails');
    
    if (selectAllCheckbox && emailCheckboxes.length > 0) {
        selectAllCheckbox.addEventListener('change', () => {
            emailCheckboxes.forEach(checkbox => {
                checkbox.checked = selectAllCheckbox.checked;
            });
            updateBulkActions();
        });
        
        emailCheckboxes.forEach(checkbox => {
            checkbox.addEventListener('change', updateBulkActions);
        });
    }
    
    function updateBulkActions() {
        const checkedCount = document.querySelectorAll('.email-checkbox:checked').length;
        const bulkActionsBar = document.getElementById('bulk-actions-bar');
        
        if (bulkActionsBar) {
            if (checkedCount > 0) {
                bulkActionsBar.style.display = 'flex';
                bulkActionsBar.querySelector('.selected-count').textContent = `${checkedCount} seleccionado(s)`;
            } else {
                bulkActionsBar.style.display = 'none';
            }
        }
    }

    // ==== RESPONSIVE TABLE HANDLING ====
    const emailTable = document.querySelector('.webmail-table');
    
    if (emailTable && window.innerWidth <= 768) {
        // Agregar data-label a las celdas para responsive
        const headers = emailTable.querySelectorAll('thead th');
        const rows = emailTable.querySelectorAll('tbody tr');
        
        rows.forEach(row => {
            const cells = row.querySelectorAll('td');
            cells.forEach((cell, index) => {
                if (headers[index]) {
                    cell.setAttribute('data-label', headers[index].textContent);
                }
            });
        });
    }

    // ==== AUTO-SAVE DRAFT (VISUAL ONLY) ====
    const bodyField = document.getElementById('body');
    const draftIndicator = document.getElementById('draft-indicator');
    
    if (bodyField && draftIndicator) {
        let draftTimeout;
        
        bodyField.addEventListener('input', () => {
            clearTimeout(draftTimeout);
            draftIndicator.textContent = 'Guardando borrador...';
            draftIndicator.style.opacity = '1';
            
            draftTimeout = setTimeout(() => {
                draftIndicator.textContent = 'Borrador guardado';
                setTimeout(() => {
                    draftIndicator.style.opacity = '0.5';
                }, 1000);
            }, 1500);
        });
    }

    // ==== CONFIRMACIÓN ANTES DE SALIR (COMPOSE) ====
    if (composeForm) {
        let formModified = false;
        
        composeForm.querySelectorAll('input, textarea').forEach(field => {
            field.addEventListener('input', () => {
                formModified = true;
            });
        });
        
        window.addEventListener('beforeunload', (e) => {
            if (formModified && !composeForm.submitted) {
                e.preventDefault();
                e.returnValue = '';
            }
        });
        
        composeForm.addEventListener('submit', () => {
            composeForm.submitted = true;
        });
    }
});
