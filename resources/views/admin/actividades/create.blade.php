@extends('layouts.admin')

@section('title', 'Nueva Actividad')

@section('page_title', 'Nueva Actividad')
@section('page_subtitle', 'Sube un nuevo flyer de actividad.')

@push('styles')
    @vite('resources/css/admin/publications.css')
@endpush

@section('content')
    <div class="pub-form-container">
        <div class="page-header">
            <div class="page-header-text">
                <h1>Nueva Actividad</h1>
                <p>Carga el flyer y define la fecha para determinar el estado automáticamente.</p>
            </div>
            <div class="page-header-actions">
                <a href="{{ route('admin.actividades.index') }}" class="btn-secondary">
                    <i class="fas fa-arrow-left"></i> Volver al listado
                </a>
            </div>
        </div>

        <div class="card">
            <form action="{{ route('admin.actividades.store') }}" method="POST" enctype="multipart/form-data">
                @csrf

                <div class="form-group">
                    <label for="title">Título (Opcional)</label>
                    <input type="text" name="title" id="title"
                           class="form-control @error('title') is-invalid @enderror"
                           value="{{ old('title') }}">
                    @error('title')
                        <span class="invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="description">Descripción / ¿Qué se va a hacer?</label>
                    <textarea name="description" id="description" rows="4"
                              class="form-control @error('description') is-invalid @enderror" required>{{ old('description') }}</textarea>
                    @error('description')
                        <span class="invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="activity_date">Fecha de la actividad</label>
                        <input type="date" name="activity_date" id="activity_date"
                               class="form-control @error('activity_date') is-invalid @enderror"
                               value="{{ old('activity_date', date('Y-m-d')) }}" required>
                        @error('activity_date')
                            <span class="invalid-feedback">{{ $message }}</span>
                        @enderror
                        <small class="form-hint">El estado se calculará según esta fecha.</small>
                    </div>
                </div>

                <div class="form-group">
                    <label for="image">Flyer / Imagen</label>
                    <input type="file" name="image" id="image"
                           class="form-control @error('image') is-invalid @enderror" required accept="image/*">
                    @error('image')
                        <span class="invalid-feedback">{{ $message }}</span>
                    @enderror
                    <small class="form-hint">Formatos: JPG, PNG, WEBP. Máx: 5MB</small>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn-primary">
                        Guardar Actividad
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
