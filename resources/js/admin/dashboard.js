document.addEventListener('DOMContentLoaded', () => {
    // ==== REFERENCIAS ====
    const sidebar = document.getElementById('adminSidebar');
    const sidebarToggle = document.getElementById('sidebarToggle');

    const dropzone = document.getElementById('uploadDropzone');
    const fileInput = document.getElementById('uploadFiles');
    const fileList = document.getElementById('uploadFileList');
    const btnUploadMock = document.getElementById('btnUploadMock');

    const toast = document.getElementById('mainToast');
    const toastTitle = document.getElementById('toastTitle');
    const toastMessage = document.getElementById('toastMessage');

    const btnSecurityTips = document.getElementById('btnOpenSecurityTips');

    // ==== TOGGLE SIDEBAR (móvil) ====
    const sidebarOverlay = document.getElementById('sidebarOverlay');

    function toggleSidebar() {
        sidebar.classList.toggle('open');
        if (sidebarOverlay) {
            sidebarOverlay.classList.toggle('show');
        }
    }

    function closeSidebar() {
        sidebar.classList.remove('open');
        if (sidebarOverlay) {
            sidebarOverlay.classList.remove('show');
        }
    }

    if (sidebar && sidebarToggle) {
        sidebarToggle.addEventListener('click', toggleSidebar);
    }

    if (sidebarOverlay) {
        sidebarOverlay.addEventListener('click', closeSidebar);
    }

    // ==== DROPZONE / INPUT FILES ====
    function showFileList(files) {
        if (!files || !files.length || !fileList) return;

        fileList.innerHTML = '';
        fileList.style.display = 'block';

        Array.from(files).forEach(file => {
            const ext = file.name.split('.').pop().toLowerCase();
            let badge = 'OTRO';

            if (ext === 'pdf') badge = 'PDF';
            else if (['jpg', 'jpeg', 'png', 'webp'].includes(ext)) badge = 'IMG';
            else if (['mp4', 'mov', 'mkv', 'avi'].includes(ext)) badge = 'VID';

            const sizeKB = file.size / 1024;
            const formattedSize = sizeKB > 1024
                ? (sizeKB / 1024).toFixed(1) + ' MB'
                : sizeKB.toFixed(0) + ' KB';

            const item = document.createElement('div');
            item.className = 'upload-item';

            item.innerHTML = `
                <div class="upload-item-left">
                    <span class="upload-badge">${badge}</span>
                    <span>${file.name}</span>
                </div>
                <span class="upload-size">${formattedSize}</span>
            `;

            fileList.appendChild(item);
        });
    }

    if (fileInput && dropzone) {
        dropzone.addEventListener('click', () => fileInput.click());

        fileInput.addEventListener('change', (e) => {
            showFileList(e.target.files);
        });

        ['dragenter', 'dragover'].forEach(evt =>
            dropzone.addEventListener(evt, e => {
                e.preventDefault();
                e.stopPropagation();
                dropzone.classList.add('dragover');
            })
        );

        ['dragleave', 'drop'].forEach(evt =>
            dropzone.addEventListener(evt, e => {
                e.preventDefault();
                e.stopPropagation();
                dropzone.classList.remove('dragover');
            })
        );

        dropzone.addEventListener('drop', (e) => {
            const files = e.dataTransfer.files;
            fileInput.files = files;
            showFileList(files);
        });
    }

    // ==== TOAST ====
    function showToast(title, message, timeout = 3000) {
        if (!toast) return;
        if (toastTitle) toastTitle.textContent = title;
        if (toastMessage) toastMessage.textContent = message;

        toast.classList.add('show');

        setTimeout(() => {
            toast.classList.remove('show');
        }, timeout);
    }

    // ==== BOTÓN "Simular subida" ====
    if (btnUploadMock) {
        btnUploadMock.addEventListener('click', () => {
            const hasFiles = fileInput && fileInput.files && fileInput.files.length > 0;

            if (!hasFiles) {
                showToast(
                    'Sin archivos seleccionados',
                    'Selecciona al menos un archivo para simular la subida.'
                );
                return;
            }

            showToast(
                'Subida registrada',
                'Los archivos se han enviado al módulo de Publicaciones (simulado).'
            );
        });
    }

    // ==== BOTÓN tips de seguridad ====
    if (btnSecurityTips) {
        btnSecurityTips.addEventListener('click', () => {
            showToast(
                'Seguridad de la intranet',
                'Recomendado: contraseñas robustas, doble factor (si se implementa) y revisión periódica de usuarios.'
            );
        });
    }

    // ==== VALORES DE EJEMPLO PARA LAS ESTADÍSTICAS (ELIMINADO) ====
    // Se ha eliminado la lógica que sobrescribía los valores con datos estáticos.
    // Ahora los valores vienen directamente del servidor (Blade).

    // Actividad de ejemplo (tabla)
    const activityBody = document.getElementById('activityTableBody');
    if (activityBody) {
        activityBody.innerHTML = `
            <tr>
                <td>2025-11-26 10:15</td>
                <td>Se subió "Reporte IE 10081 Canchachala.pdf"</td>
                <td>Publicaciones</td>
                <td>admin1</td>
            </tr>
            <tr>
                <td>2025-11-26 09:40</td>
                <td>Se creó el usuario "coordinador_ri"</td>
                <td>Usuarios admin</td>
                <td>admin1</td>
            </tr>
        `;
    }

        // ===== LOGOUT MODAL =====
    const logoutBtn = document.getElementById('logoutBtn');
    const logoutModal = document.getElementById('logoutModal');
    const modalContent = document.getElementById('modalContent');
    const closeModal = document.getElementById('closeModal');
    const cancelLogout = document.getElementById('cancelLogout');
    const confirmLogout = document.getElementById('confirmLogout');
    const logoutForm = document.getElementById('logout-form');

    function showLogoutModal() {
        if (!logoutModal || !modalContent) return;
        logoutModal.classList.add('show');
        // pequeño delay para que la transición se vea suave
        requestAnimationFrame(() => {
            modalContent.classList.add('visible');
        });
    }

    function hideLogoutModal() {
        if (!logoutModal || !modalContent) return;
        modalContent.classList.remove('visible');
        setTimeout(() => {
            logoutModal.classList.remove('show');
        }, 200);
    }

    if (logoutBtn) {
        logoutBtn.addEventListener('click', (e) => {
            e.preventDefault();
            showLogoutModal();
        });
    }

    if (closeModal) {
        closeModal.addEventListener('click', (e) => {
            e.preventDefault();
            hideLogoutModal();
        });
    }

    if (cancelLogout) {
        cancelLogout.addEventListener('click', (e) => {
            e.preventDefault();
            hideLogoutModal();
        });
    }

    if (confirmLogout && logoutForm) {
        confirmLogout.addEventListener('click', (e) => {
            e.preventDefault();
            logoutForm.submit();
        });
    }

    // Cerrar modal haciendo click fuera del cuadro
    if (logoutModal) {
        logoutModal.addEventListener('click', (e) => {
            if (e.target === logoutModal) {
                hideLogoutModal();
            }
        });
    }

});
