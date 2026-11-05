@extends('layouts.admin')

@section('title', 'Editar Publicación')

@section('page_title', 'Editar Publicación')
@section('page_subtitle', 'Modifica los detalles de la publicación.')

@push('styles')
    @vite('resources/css/admin/publications.css')
@endpush

@section('content')
    <div class="pub-form-container">
        <div class="page-header">
            <div class="page-header-text">
                <h1>Editar publicación</h1>
                <p>Modifica los detalles del documento o imagen seleccionada.</p>
            </div>
            <div class="page-header-actions">
                <a href="{{ route('admin.publications.index') }}" class="btn-secondary">
                    <i class="fas fa-arrow-left"></i> Volver al listado
                </a>
            </div>
        </div>

        <div class="card">
            <form action="{{ route('admin.publications.update', $publication) }}"
                  method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                <div class="form-group">
                    <label for="title">Título</label>
                    <input type="text" name="title" id="title"
                           class="form-control @error('title') is-invalid @enderror"
                           value="{{ old('title', $publication->title) }}" required>
                    @error('title')
                        <span class="invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="description">Descripción (opcional)</label>
                    <textarea name="description" id="description" rows="3"
                              class="form-control @error('description') is-invalid @enderror">{{ old('description', $publication->description) }}</textarea>
                    @error('description')
                        <span class="invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="type">Tipo</label>
                        <select name="type" id="type"
                                class="form-control @error('type') is-invalid @enderror" required>
                            <option value="Reporte" {{ $publication->type == 'Reporte' ? 'selected' : '' }}>Reporte</option>
                            <option value="PDF" {{ $publication->type == 'PDF' ? 'selected' : '' }}>Boletín (PDF)</option>
                            <option value="Imagen" {{ $publication->type == 'Imagen' ? 'selected' : '' }}>Imagen</option>
                            <option value="Informe" {{ $publication->type == 'Informe' ? 'selected' : '' }}>Informe</option>
                        </select>
                        @error('type')
                            <span class="invalid-feedback">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="published_at">Fecha de publicación</label>
                        <input type="date" name="published_at" id="published_at"
                               class="form-control @error('published_at') is-invalid @enderror"
                               value="{{ old('published_at', $publication->published_at ? $publication->published_at->format('Y-m-d') : '') }}"
                               required>
                        @error('published_at')
                            <span class="invalid-feedback">{{ $message }}</span>
                        @enderror
                    </div>
                </div>

                <div class="form-group">
                    <label for="file">Archivo (dejar en blanco para mantener el actual)</label>
                    <div class="current-file">
                        Archivo actual:
                        <a href="{{ Storage::url($publication->file_path) }}" target="_blank">
                            {{ basename($publication->file_path) }}
                        </a>
                    </div>
                    <input type="file" name="file" id="file"
                           class="form-control @error('file') is-invalid @enderror">
                    @error('file')
                        <span class="invalid-feedback">{{ $message }}</span>
                    @enderror
                    <small class="form-hint">Formatos: PDF, Imágenes. Máx: 50MB</small>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn-primary">
                        Actualizar publicación
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
