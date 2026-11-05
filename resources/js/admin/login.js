document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('.login-form');
    const loginButton = document.getElementById('loginButton');
    const btnText = loginButton?.querySelector('.btn-text');
    const btnLoader = loginButton?.querySelector('.btn-loader');
    const togglePassword = document.getElementById('togglePassword');
    const passwordInput = document.getElementById('password');
    const emailInput = document.getElementById('email');

    // Toggle mostrar/ocultar contraseña
    if (togglePassword && passwordInput) {
        togglePassword.addEventListener('click', () => {
            const isPassword = passwordInput.type === 'password';
            passwordInput.type = isPassword ? 'text' : 'password';

            const icon = togglePassword.querySelector('i');
            if (icon) {
                icon.classList.toggle('fa-eye');
                icon.classList.toggle('fa-eye-slash');
            }

            passwordInput.focus();
        });
    }

    // Pequeña validación visual
    function markInvalid(input) {
        if (!input) return;
        input.classList.add('input-error');
        setTimeout(() => input.classList.remove('input-error'), 1000);
    }

    // Estilo para input-error (por si no existe en el CSS)
    const style = document.createElement('style');
    style.textContent = `
        .input-error {
            border-color: #D9534F !important;
            box-shadow: 0 0 0 3px rgba(217, 83, 79, 0.18) !important;
        }
    `;
    document.head.appendChild(style);

    // Manejo de envío del formulario
    if (form && loginButton) {
        form.addEventListener('submit', (e) => {
            // Validación simple en el front antes de enviar
            let valid = true;

            if (!emailInput.value.trim()) {
                valid = false;
                markInvalid(emailInput);
            }

            if (!passwordInput.value.trim()) {
                valid = false;
                markInvalid(passwordInput);
            }

            if (!valid) {
                e.preventDefault();
                return;
            }

            // Estado "cargando" del botón
            loginButton.disabled = true;
            if (btnText) btnText.textContent = 'Ingresando...';
            if (btnLoader) btnLoader.style.display = 'inline-block';
        });
    }
});
