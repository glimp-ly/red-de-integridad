<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Intranet - Acceso | Red de Integridad Lambayeque</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    {{-- Icono de la pestaña --}}
    <link rel="icon" type="image/png" href="{{ asset('images/LOGO-PRINCIPAL-INTEGRIDAD.webp') }}">

    {{-- Fuente opcional --}}
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    {{-- Estilos del login --}}
    @vite('resources/css/admin/style-login.css')
</head>
<body>

<div class="login-page">

    {{-- Panel lateral decorativo (opcional) --}}
    <aside class="login-aside">
        <div class="aside-content">
            <div class="aside-logo">
                <img src="{{ asset('images/LOGO-PRINCIPAL-INTEGRIDAD.webp') }}" alt="Red de Integridad Lambayeque">
                <h1>Red de Integridad<br><span>LAMBAYEQUE</span></h1>
            </div>

            <p class="aside-text">
                Intranet de gestión para el seguimiento de publicaciones, observatorio
                y contenidos de la Red de Integridad Lambayeque.
            </p>

            <ul class="aside-list">
                <li><i class="fas fa-check-circle"></i> Acceso seguro para el equipo técnico</li>
                <li><i class="fas fa-check-circle"></i> Gestión centralizada de contenidos</li>
                <li><i class="fas fa-check-circle"></i> Transparencia y trazabilidad en la información</li>
            </ul>
        </div>
    </aside>

    {{-- Contenedor principal del formulario --}}
    <main class="login-main">
        <div class="login-card">

            <div class="login-header">
                <div class="login-logo-mini">
                    <img src="{{ asset('images/LOGO-PRINCIPAL-INTEGRIDAD.webp') }}" alt="Logo Red de Integridad">
                </div>
                <h2>Acceso a la Intranet</h2>
                <p>Ingresa tus credenciales institucionales para continuar.</p>
            </div>

            {{-- Formulario --}}
            <form method="POST" action="{{ route('login.attempt') }}" class="login-form" novalidate id="loginForm">
                @csrf

                {{-- Correo --}}
                <div class="form-group">
                    <label for="email">Correo institucional</label>
                    <div class="input-wrapper">
                        <span class="input-icon">
                            <i class="fas fa-envelope"></i>
                        </span>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            value="{{ old('email') }}"
                            placeholder="tucorreo@institucion.gob.pe"
                            required
                            autocomplete="email"
                        >
                    </div>
                </div>

                {{-- Contraseña --}}
                <div class="form-group">
                    <label for="password">Contraseña</label>
                    <div class="input-wrapper">
                        <span class="input-icon">
                            <i class="fas fa-lock"></i>
                        </span>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Ingresa tu contraseña"
                            required
                            autocomplete="current-password"
                        >
                        <button type="button" class="toggle-password" id="togglePassword" aria-label="Mostrar u ocultar contraseña">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>

                {{-- Recordarme + link opcional --}}
                <div class="form-footer-row">
                    <label class="remember-me">
                        <input type="checkbox" name="remember">
                        <span>Recordar sesión en este equipo</span>
                    </label>
                </div>

                {{-- Botón --}}
                <button type="submit" class="login-button" id="loginButton">
                    <span class="btn-text">Ingresar</span>
                    <span class="btn-loader" aria-hidden="true"></span>
                </button>

                <p class="login-hint">
                    Solo personal autorizado de la Red de Integridad Lambayeque.
                </p>
            </form>
        </div>

        <footer class="login-footer">
            <span>&copy; {{ date('Y') }} Red de Integridad Lambayeque. Todos los derechos reservados.</span>
        </footer>
    </main>
</div>

{{-- Font Awesome para iconos --}}
<script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/js/all.min.js" defer></script>

{{-- SweetAlert2 --}}
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

{{-- Mostrar errores con SweetAlert2 --}}
<script>
document.addEventListener('DOMContentLoaded', function() {
    @if ($errors->any())
        @php
            $errorMsg = $errors->first();
            // Personalizar mensajes de error
            if (str_contains($errorMsg, 'credentials') || str_contains($errorMsg, 'no coinciden')) {
                $errorTitle = 'Credenciales incorrectas';
                $errorText = 'El correo o la contraseña que ingresaste no son correctos. Por favor, verifica tus datos.';
            } elseif (str_contains($errorMsg, 'email') || str_contains($errorMsg, 'correo')) {
                $errorTitle = 'Correo inválido';
                $errorText = 'Por favor, ingresa un correo electrónico válido.';
            } elseif (str_contains($errorMsg, 'password') || str_contains($errorMsg, 'contraseña')) {
                $errorTitle = 'Contraseña requerida';
                $errorText = 'Por favor, ingresa tu contraseña.';
            } else {
                $errorTitle = 'Error de acceso';
                $errorText = $errorMsg;
            }
        @endphp
        
        Swal.fire({
            icon: 'error',
            title: @json($errorTitle),
            text: @json($errorText),
            confirmButtonColor: '#4e7d4e',
            confirmButtonText: 'Intentar de nuevo'
        });
    @endif

    @if (session('status'))
        Swal.fire({
            icon: 'success',
            title: '¡Información!',
            text: @json(session('status')),
            confirmButtonColor: '#4e7d4e'
        });
    @endif
});
</script>

{{-- JS del login --}}
@vite('resources/js/admin/login.js')

</body>
</html>
