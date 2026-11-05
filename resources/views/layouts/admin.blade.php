<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>@yield('title', 'Panel de Gestión') | Red de Integridad Lambayeque</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">

    <link rel="icon" type="image/png" href="{{ asset('images/LOGO-PRINCIPAL-INTEGRIDAD.webp') }}">
    <link rel="icon" type="image/x-icon" href="{{ asset('images/LOGO-PRINCIPAL-INTEGRIDAD.ico') }}">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">

    <!-- @vite(['resources/css/app.css', 'resources/js/app.js']) -->
    @vite('resources/css/admin/style-admin-layout.css')
    @stack('styles')
</head>
<body class="admin-body">

<div class="admin-layout">

    {{-- SIDEBAR --}}
    <aside class="admin-sidebar" id="adminSidebar">
        <div class="sidebar-header">
            <div class="sidebar-logo">
                <img src="{{ asset('images/LOGO-PRINCIPAL-INTEGRIDAD.webp') }}" alt="Red de Integridad">
            </div>
            <div class="sidebar-title">
                <span class="sidebar-title-main">Red de Integridad</span>
                <span class="sidebar-title-sub">Lambayeque</span>
            </div>
        </div>

        <nav class="sidebar-nav">
            <a href="{{ route('home') }}" class="nav-link nav-link-home" title="Ir al sitio web público">
                <i class="fas fa-home"></i>
                <span>Ir al sitio web</span>
            </a>

            <div class="nav-divider"></div>

            <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <i class="fas fa-gauge"></i>
                <span>Dashboard</span>
            </a>

            <a href="{{ route('admin.publications.index') }}" class="nav-link {{ request()->routeIs('admin.publications.*') ? 'active' : '' }}">
                <i class="fas fa-book-open"></i>
                <span>Publicaciones</span>
            </a>

            <a href="{{ route('admin.actividades.index') }}" class="nav-link {{ request()->routeIs('admin.actividades.*') ? 'active' : '' }}">
                <i class="fas fa-calendar-check"></i>
                <span>Actividades</span>
            </a>

            <a href="{{ route('admin.observatorios.index') }}" class="nav-link {{ request()->routeIs('admin.observatorios.*') ? 'active' : '' }}">
                <i class="fas fa-chart-line"></i>
                <span>Observatorio</span>
            </a>


            <a href="{{ route('admin.users.index') }}" class="nav-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
                <i class="fas fa-user-shield"></i>
                <span>Usuarios admin</span>
            </a>

            <a href="{{ route('admin.webmail.index') }}" class="nav-link {{ request()->routeIs('admin.webmail.*') ? 'active' : '' }}">
                <i class="fas fa-envelope"></i>
                <span>Correo corporativo</span>
            </a>
        </nav>

        <div class="sidebar-footer">
            <div class="sidebar-logout">
                <button id="logoutBtn" class="logout-btn logout-btn-reset">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Cerrar sesión</span>
                </button>
            </div>
        </div>

    </aside>

    {{-- OVERLAY (para móvil) --}}
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    {{-- MAIN --}}
    <main class="admin-main">

        {{-- TOPBAR --}}
        <!-- <header class="admin-topbar">
            <button class="sidebar-toggle" id="sidebarToggle" aria-label="Abrir/cerrar menú">
                <i class="fas fa-bars"></i>
            </button>

            <div class="topbar-info">
                <div class="topbar-page">
                    <h1>@yield('page_title', 'Panel de administración')</h1>
                    <p>@yield('page_subtitle', 'Resumen general de la intranet')</p>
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
        </header> -->

        {{-- CONTENIDO --}}
        <section class="admin-content">
            @yield('content')
        </section>
    </main>
</div>

{{-- MODAL DE LOGOUT --}}
<div id="logoutModal" class="logout-modal-backdrop" aria-hidden="true">
    <div class="logout-modal" id="modalContent" role="dialog" aria-modal="true">
        <div class="logout-modal-header">
            <div class="logout-modal-title">
                <i class="fas fa-exclamation-circle"></i>
                <h3>Cerrar sesión</h3>
            </div>
            <button id="closeModal" class="logout-modal-close" type="button" aria-label="Cerrar">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <p class="logout-modal-text">
            ¿Estás seguro que deseas salir del sistema?
        </p>

        <div class="logout-modal-actions">
            <button id="cancelLogout" type="button" class="btn-ghost">
                Cancelar
            </button>
            <button id="confirmLogout" type="button" class="btn-danger">
                <i class="fas fa-sign-out-alt"></i>
                <span>Salir</span>
            </button>
        </div>
    </div>
</div>

<form id="logout-form" action="{{ route('logout') }}" method="POST" style="display: none;">
    @csrf
</form>

@vite('resources/js/admin/dashboard.js')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

{{-- SweetAlert2 para notificaciones de sesión --}}
<script>
document.addEventListener('DOMContentLoaded', function() {
    @if(session('success'))
        Swal.fire({
            icon: 'success',
            title: '¡Éxito!',
            text: @json(session('success')),
            confirmButtonColor: '#4e7d4e',
            timer: 5000,
            timerProgressBar: true
        });
    @endif
    
    @if(session('error'))
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: @json(session('error')),
            confirmButtonColor: '#dc3545'
        });
    @endif
});
</script>

@stack('scripts')

</body>
</html>
