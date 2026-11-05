@extends('layouts.admin')

@section('title', 'Dashboard')
@section('page_title', 'Panel de administración')
@section('page_subtitle', 'Resumen general de la intranet de la Red de Integridad Lambayeque.')


@push('styles')
    @vite('resources/css/admin/style-dashboard.css')
@endpush


@section('content')

    <header class="admin-topbar">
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
        </header>

    {{-- TARJETAS DE RESUMEN --}}
    <div class="grid-stats">
        <div class="stat-card">
            <div class="stat-icon stat-icon-pdf">
                <i class="fas fa-file-pdf"></i>
            </div>
            <div class="stat-body">
                <span class="stat-label">Documentos publicados</span>
                <span class="stat-value" id="statPublications">{{ $publicationsCount }}</span>
                <span class="stat-helper">PDF, imágenes y videos visibles en Publicaciones.</span>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon stat-icon-upload">
                <i class="fas fa-cloud-arrow-up"></i>
            </div>
            <div class="stat-body">
                <span class="stat-label">Subidas recientes</span>
                <span class="stat-value" id="statUploadsToday">{{ $recentUploadsCount }}</span>
                <span class="stat-helper">Archivos cargados en las últimas 24 horas.</span>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon stat-icon-users">
                <i class="fas fa-user-shield"></i>
            </div>
            <div class="stat-body">
                <span class="stat-label">Usuarios administradores</span>
                <span class="stat-value" id="statAdmins">{{ $usersCount }}</span>
                <span class="stat-helper">Usuarios con acceso a la intranet.</span>
            </div>
        </div>
    </div>

    {{-- PANEL DE SUBIDA + PANEL USUARIOS --}}
    <div class="grid-panels">

        {{-- SUBIDA DE ARCHIVOS HACIA PUBLICACIONES --}}
        <section class="panel panel-upload">
            <div class="panel-header">
                <h2>Gestión rápida de archivos</h2>
                <p>Sube PDFs, imágenes o videos que luego podrás asociar a la vista de Publicaciones.</p>
            </div>

            <div class="panel-footer">
                <a href="{{ route('admin.publications.index') }}" class="btn-secondary">
                    <i class="fas fa-book-open"></i>
                    <span>Ir a gestión de publicaciones</span>
                </a>
                <a href="{{ route('admin.publications.create') }}" class="btn-primary">
                    <i class="fas fa-paper-plane"></i>
                    <span>Nueva Publicación</span>
                </a>
            </div>
        </section>

        {{-- CONFIGURACIÓN DE USUARIOS ADMIN --}}
        <section class="panel panel-users">
            <div class="panel-header">
                <h2>Usuarios administradores</h2>
                <p>Gestiona quién tiene acceso a la intranet y los permisos de administración.</p>
            </div>

            <ul class="users-summary">
                <li>
                    <span class="label">Admins activos</span>
                    <span class="value" id="summaryAdminsActive">{{ $usersCount }}</span>
                </li>
                <li>
                    <span class="label">Estado de seguridad</span>
                    <span class="value status-ok">
                        <i class="fas fa-shield-halved"></i> Correcto
                    </span>
                </li>
            </ul>

            <div class="panel-footer panel-footer-users">
                <button type="button" class="btn-ghost" id="btnOpenSecurityTips">
                    <i class="fas fa-circle-info"></i>
                    <span>Recomendaciones de seguridad</span>
                </button>
            </div>
        </section>
    </div>
@endsection

@push('scripts')
@endpush
