@extends('layouts.admin')

@section('title', 'Observatorio - Admin')

@section('content')
    <div class="publications-container">
        <div class="panel">
            {{-- Header --}}
            <div class="panel-header-actions">
                <div>
                    <h2>Observatorio</h2>
                    <p>Administra los recursos del observatorio</p>
                </div>
                <div class="header-buttons">
                    <a href="{{ route('admin.observatorios.create') }}" class="btn-primary">
                        <i class="fas fa-plus"></i> Nuevo Recurso
                    </a>
                </div>
            </div>

            {{-- Mensajes de éxito --}}
            {{-- @if(session('success'))
                <div class="alert alert-success">
                    {{ session('success') }}
                </div>
            @endif --}}

            {{-- Tabla --}}
            <div class="table-wrapper">
                <table class="activity-table">
                    <thead>
                        <tr>
                            <th style="width: 80px;">Imagen</th>
                            <th>Título</th>
                            <th style="width: 150px;">Tipo</th>
                            <th style="width: 200px;">URL</th>
                            <th style="width: 120px; text-align: center;">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($observatorios as $obs)
                            <tr>
                                <td>
                                    <img src="{{ asset('observatorio_Img/' . $obs->imagen) }}" 
                                         alt="{{ $obs->titulo }}" 
                                         style="width: 60px; height: 60px; object-fit: cover; border-radius: 8px;">
                                </td>
                                <td>
                                    <strong>{{ $obs->titulo }}</strong>
                                    <br>
                                    <small style="color: #6b7280;">{{ Str::limit($obs->descripcion, 60) }}</small>
                                </td>
                                <td>
                                    <span class="badge {{ 'badge-' . $obs->tipo }}">
                                        <i class="fas {{ $obs->tipo_icono }}"></i>
                                        {{ $obs->tipo_nombre }}
                                    </span>
                                </td>
                                <td>
                                    <a href="{{ $obs->url }}" target="_blank" class="link-file-btn">
                                        <i class="fas fa-external-link-alt"></i>
                                        {{ Str::limit($obs->url, 25) }}
                                    </a>
                                </td>
                                <td style="text-align: center;">
                                    <div class="table-actions">
                                        <a href="{{ route('admin.observatorios.edit', $obs) }}" 
                                           class="btn-icon btn-edit" title="Editar">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <form action="{{ route('admin.observatorios.destroy', $obs) }}" 
                                              method="POST" 
                                              class="delete-form" 
                                              style="display: inline;">
                                            @csrf
                                            @method('DELETE')
                                            <button type="button" class="btn-icon btn-delete delete-btn" title="Eliminar">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" style="text-align: center; padding: 40px;">
                                    <i class="fas fa-inbox" style="font-size: 3rem; color: #cbd5e1; margin-bottom: 1rem;"></i>
                                    <p style="color: #6b7280;">No hay recursos registrados</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Paginación --}}
            @if($observatorios->hasPages())
                <div class="pagination-wrapper">
                    {{ $observatorios->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection

@push('styles')
    @vite('resources/css/admin/publications.css')
@endpush

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        // Confirmación de eliminación
        document.querySelectorAll('.delete-btn').forEach(button => {
            button.addEventListener('click', function(e) {
                e.preventDefault();
                const form = this.closest('form');
                
                Swal.fire({
                    title: '¿Estás seguro?',
                    text: "Esta acción eliminará el recurso permanentemente",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#dc2626',
                    cancelButtonColor: '#6b7280',
                    confirmButtonText: 'Sí, eliminar',
                    cancelButtonText: 'Cancelar'
                }).then((result) => {
                    if (result.isConfirmed) {
                        form.submit();
                    }
                });
            });
        });
    </script>
@endpush
