@extends('layouts.admin')

@section('title', 'Publicaciones')
@section('page_title', 'Gestión de Publicaciones')
@section('page_subtitle', 'Administra los documentos y videos visibles en la web.')

@push('styles')
    @vite('resources/css/admin/publications.css')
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
                <h2>Listado de Publicaciones</h2>
                <p>Documentos subidos y videos sincronizados.</p>
            </div>
            <div class="header-buttons">
                <form action="{{ route('admin.publications.refresh-videos') }}" method="POST">
                    @csrf
                    <button type="submit" class="btn-secondary btn-youtube">
                        <i class="fab fa-youtube"></i> Sincronizar videos
                    </button>
                </form>

                <a href="{{ route('admin.publications.create') }}" class="btn-primary">
                    <i class="fas fa-plus"></i> Nueva Publicación
                </a>
            </div>
        </div>

        <div class="table-wrapper">
            <table class="activity-table" style="width: 100%;">
                <thead>
                <tr>
                    <th>Título</th>
                    <th>Tipo</th>
                    <th>Fecha Publicación</th>
                    <th>Archivo / Tamaño</th>
                    <th>Acciones</th>
                </tr>
                </thead>
                <tbody>
                @forelse($publications as $pub)
                    <tr>
                        <td>{{ $pub->title }}</td>
                        <td>
                            <span class="badge badge-{{ strtolower($pub->type) }}">{{ $pub->type }}</span>
                        </td>
                        <td>{{ $pub->published_at ? $pub->published_at->format('d/m/Y') : '-' }}</td>
                        <td>
                            @if($pub->file_path)
                                <a href="{{ Storage::url($pub->file_path) }}" target="_blank" class="link-file-btn">
                                    <i class="fas fa-file-alt"></i> Ver archivo
                                </a>
                                <br>
                                <small>{{ $pub->file_size }}</small>
                            @else
                                -
                            @endif
                        </td>
                        <td>
                            <div class="table-actions">
                                <a href="{{ route('admin.publications.edit', $pub) }}" class="btn-icon btn-edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <form action="{{ route('admin.publications.destroy', $pub) }}" method="POST" class="form-delete-publication">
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
                        <td colspan="5" style="text-align: center;">No hay publicaciones registradas.</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <!-- Paginación -->
        <div class="pagination-wrapper">
            {{ $publications->links() }}
        </div>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const deleteForms = document.querySelectorAll('.form-delete-publication');

        deleteForms.forEach(form => {
            form.addEventListener('submit', function (e) {
                e.preventDefault(); // Detener envío inmediato

                Swal.fire({
                    title: '¿Eliminar publicación?',
                    text: 'Esta acción eliminará la publicación de forma permanente.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Sí, eliminar',
                    cancelButtonText: 'Cancelar',
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                }).then((result) => {
                    if (result.isConfirmed) {
                        form.submit(); // Ahora sí, enviamos el form
                    }
                });
            });
        });
    });
</script>
@endpush

@endsection
