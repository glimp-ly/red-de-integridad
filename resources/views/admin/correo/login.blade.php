@extends('layouts.admin')

@section('title', 'Acceso a Correo')
@section('page_title', 'Correo Corporativo')
@section('page_subtitle', 'Ingresa tus credenciales para acceder a tu bandeja.')

@push('styles')
    @vite('resources/css/admin/style-webmail-login.css')
@endpush

@section('content')
<header class="admin-topbar">
    <button class="sidebar-toggle" id="sidebarToggle" aria-label="Abrir/cerrar menú">
        <i class="fas fa-bars"></i>
    </button>

    <div class="topbar-info">
        <div class="topbar-page">
            <h1>@yield('page_title', 'Correo Corporativo')</h1>
            <p>@yield('page_subtitle', 'Accede a tu bandeja de correo')</p>
        </div>

        <div class="topbar-user">
            <div class="user-avatar">
                <span>{{ strtoupper(substr(auth()->user()->name ?? 'A', 0, 1)) }}</span>
            </div>
            <div class="user-data">
                <span class="user-name">{{ auth()->user()->name ?? 'Administrador' }}</span>
                <span class="user-role">Administrador de intranet</span>
            </div>
        </div>
    </div>
</header>

<div class="webmail-login-wrapper">
    <div class="webmail-login-card">
        <div class="webmail-login-header">
            <div class="webmail-login-icon">
                <i class="fas fa-envelope"></i>
            </div>
            <h3>Autenticación requerida</h3>
            <p>Para visualizar los correos de tu cuenta corporativa, por favor ingresa la contraseña.</p>
        </div>

        <div class="webmail-login-email">
            <p>Cuenta: <strong>{{ auth()->user()->email }}</strong></p>
        </div>

        <form action="{{ route('admin.webmail.connect') }}" method="POST" id="webmailLoginForm">
            @csrf
            <div class="webmail-form-group">
                <label for="email_password">Contraseña del Correo</label>
                <div class="webmail-password-wrapper">
                    <input type="password" name="email_password" id="email_password" required autofocus>
                    <button type="button" class="webmail-toggle-password" id="toggleWebmailPassword" aria-label="Mostrar u ocultar contraseña">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
            </div>
            
            <div class="webmail-form-actions">
                <button type="submit" class="btn-primary">
                    <i class="fas fa-unlock"></i> Acceder
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Mostrar errores con SweetAlert2
            @if($errors->any())
                @php
                    $errorMsg = $errors->first();
                    if (str_contains($errorMsg, 'conectar') || str_contains($errorMsg, 'conexión')) {
                        $errorTitle = 'Error de conexión';
                        $errorText = 'No se pudo conectar con el servidor de correo. Verifica tu contraseña e intenta nuevamente.';
                    } elseif (str_contains($errorMsg, 'password') || str_contains($errorMsg, 'contraseña')) {
                        $errorTitle = 'Contraseña incorrecta';
                        $errorText = 'La contraseña que ingresaste no es correcta. Por favor, verifica e intenta de nuevo.';
                    } else {
                        $errorTitle = 'Error de autenticación';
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
            
            // Animación de carga al enviar formulario
            const loginForm = document.getElementById('webmailLoginForm');
            
            if (loginForm) {
                loginForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    
                    Swal.fire({
                        title: 'Conectando...',
                        text: 'Verificando credenciales con el servidor de correo',
                        allowOutsideClick: false,
                        allowEscapeKey: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });
                    
                    loginForm.submit();
                });
            }
            
            // Nota: El toggle de contraseña está manejado en webmail.js
        });
    </script>
    
    @vite('resources/js/admin/webmail.js')
@endpush
