@extends('layouts.admin')

@section('title', 'Actividades')
@section('page_title', 'Gestión de Actividades')
@section('page_subtitle', 'Administra los flyers y folletos de actividades de la Red.')

@push('styles')
    @vite('resources/css/admin/publications.css')
    <style>
        .badge-nueva { background-color: #28a745; color: white; }
        .badge-pasada { background-color: #dc3545; color: white; }
        .badge-actual { background-color: #ffc107; color: black; }
    </style>
@endpush

@section('content')
<div class="publications-container">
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

    <div class="panel">
        <div class="panel-header panel-header-actions">
            <div>
                <h2>Listado de Actividades</h2>
                <p>Manejo de flyers y estados automáticos.</p>
            </div>
            <div class="header-buttons">
                <a href="{{ route('admin.actividades.create') }}" class="btn-primary">
                    <i class="fas fa-plus"></i> Nueva Actividad
                </a>
            </div>
        </div>

        <div class="table-wrapper">
            <table class="activity-table" style="width: 100%;">
                <thead>
                <tr>
                    <th>Flyer</th>
                    <th>Título</th>
                    <th>Fecha</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
                </thead>
                <tbody>
                @forelse($actividades as $actividad)
                    <tr>
                        <td>
                            <img src="{{ asset($actividad->image_path) }}" alt="{{ $actividad->title }}" style="width: 60px; height: 80px; object-fit: cover; border-radius: 4px;">
                        </td>
                        <td>{{ $actividad->title ?? '(Sin título)' }}</td>
                        <td>{{ $actividad->activity_date->format('d/m/Y') }}</td>
                        <td>
                            @php
                                $statusClass = '';
                                if($actividad->status_class == 'status-new') $statusClass = 'badge-nueva';
                                elseif($actividad->status_class == 'status-past') $statusClass = 'badge-pasada';
                                else $statusClass = 'badge-actual';
                            @endphp
                            <span class="badge {{ $statusClass }}">{{ $actividad->status_text }}</span>
                        </td>
                        <td>
                            <div class="table-actions">
                                <a href="{{ route('admin.actividades.edit', $actividad) }}" class="btn-icon btn-edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <form action="{{ route('admin.actividades.destroy', $actividad) }}" method="POST" class="form-delete-activity">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-danger btn-icon btn-delete">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" style="text-align: center;">No hay actividades registradas.</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div class="pagination-wrapper">
            {{ $actividades->links() }}
        </div>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const deleteForms = document.querySelectorAll('.form-delete-activity');

        deleteForms.forEach(form => {
            form.addEventListener('submit', function (e) {
                e.preventDefault();

                Swal.fire({
                    title: '¿Eliminar actividad?',
                    text: 'Esta acción eliminará el flyer de forma permanente.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Sí, eliminar',
                    cancelButtonText: 'Cancelar',
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                }).then((result) => {
                    if (result.isConfirmed) {
                        form.submit();
                    }
                });
            });
        });
    });
</script>
@endpush
@endsection
