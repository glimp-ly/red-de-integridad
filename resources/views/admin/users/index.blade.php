@extends('layouts.admin')

@section('title', 'Usuarios')
@section('page_title', 'Gestión de Usuarios')
@section('page_subtitle', 'Administra los usuarios con acceso al panel.')

@push('styles')
    @vite('resources/css/admin/style-users-index.css')
@endpush

@section('content')
<div class="users-container">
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
        <div class="panel-header-actions">
            <div>
                <h2>Listado de Usuarios</h2>
                <p>Administradores del sistema</p>
            </div>
            <a href="{{ route('admin.users.create') }}" class="btn-primary">
                <i class="fas fa-plus"></i> Nuevo Usuario
            </a>
        </div>

        <div class="table-wrapper">
            <table class="activity-table">
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Email</th>
                        <th>Fecha Registro</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $user)
                    <tr>
                        <td>
                            {{ $user->name }}
                            @if(auth()->id() === $user->id)
                                <span class="current-user-badge">Tú</span>
                            @endif
                        </td>
                        <td>{{ $user->email }}</td>
                        <td>{{ $user->created_at->format('d/m/Y') }}</td>
                        <td>
                            <div class="table-actions">
                                <a href="{{ route('admin.users.edit', $user) }}" class="btn-icon btn-edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                @if(auth()->id() !== $user->id)
                                    <form action="{{ route('admin.users.destroy', $user) }}" method="POST" class="form-delete-user">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-icon btn-danger">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                @else
                                    <button class="btn-icon btn-disabled" disabled>
                                        <i class="fas fa-trash"></i>
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="4">No hay usuarios registrados</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Paginación -->
        <div class="pagination-wrapper">
            {{ $users->links() }}
        </div>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const deleteForms = document.querySelectorAll('.form-delete-user');

        deleteForms.forEach(form => {
            form.addEventListener('submit', function (e) {
                e.preventDefault(); // Detiene el submit normal

                Swal.fire({
                    title: '¿Estás seguro?',
                    text: 'Esta acción eliminará el usuario de forma permanente.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Sí, eliminar',
                    cancelButtonText: 'Cancelar',
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                }).then((result) => {
                    if (result.isConfirmed) {
                        form.submit(); // Ahora sí, envía el formulario
                    }
                });
            });
        });
    });
</script>
@endpush

@endsection