@extends('layouts.admin')

@section('title', 'Nueva Publicación')

@section('page_title', 'Nueva Publicación')
@section('page_subtitle', 'Sube un nuevo documento o imagen.')

@push('styles')
    @vite('resources/css/admin/publications.css')
@endpush

@section('content')
    <div class="pub-form-container">
        <div class="page-header">
            <div class="page-header-text">
                <h1>Nueva publicación</h1>
                <p>Sube un nuevo documento o imagen para que sea visible en la web.</p>
            </div>
            <div class="page-header-actions">
                <a href="{{ route('admin.publications.index') }}" class="btn-secondary">
                    <i class="fas fa-arrow-left"></i> Volver al listado
                </a>
            </div>
        </div>

        <div class="card">
            <form action="{{ route('admin.publications.store') }}" method="POST" enctype="multipart/form-data">
                @csrf

                <div class="form-group">
                    <label for="title">Título</label>
                    <input type="text" name="title" id="title"
                           class="form-control @error('title') is-invalid @enderror"
                           value="{{ old('title') }}" required>
                    @error('title')
                        <span class="invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="description">Descripción</label>
                    <textarea name="description" id="description" rows="3"
                              class="form-control @error('description') is-invalid @enderror">{{ old('description') }}</textarea>
                    @error('description')
                        <span class="invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="type">Tipo</label>
                        <select name="type" id="type"
                                class="form-control @error('type') is-invalid @enderror" required>
                            <option value="Reporte" {{ old('type') == 'Reporte' ? 'selected' : '' }}>Reporte</option>
                            <option value="PDF" {{ old('type') == 'PDF' ? 'selected' : '' }}>Boletín (PDF)</option>
                            <option value="Imagen" {{ old('type') == 'Imagen' ? 'selected' : '' }}>Imagen</option>
                            <option value="Informe" {{ old('type') == 'Informe' ? 'selected' : '' }}>Informe</option>
                        </select>
                        @error('type')
                            <span class="invalid-feedback">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="published_at">Fecha de publicación</label>
                        <input type="date" name="published_at" id="published_at"
                               class="form-control @error('published_at') is-invalid @enderror"
                               value="{{ old('published_at', date('Y-m-d')) }}" required>
                        @error('published_at')
                            <span class="invalid-feedback">{{ $message }}</span>
                        @enderror
                    </div>
                </div>

                <div class="form-group">
                    <label for="file">Archivo</label>
                    <input type="file" name="file" id="file"
                           class="form-control @error('file') is-invalid @enderror" required>
                    @error('file')
                        <span class="invalid-feedback">{{ $message }}</span>
                    @enderror
                    <small class="form-hint">Formatos: PDF, Imágenes. Máx: 50MB</small>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn-primary">
                        Guardar publicación
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
