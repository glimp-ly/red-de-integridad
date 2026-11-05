@extends('layouts.admin')

@section('title', 'Editar Actividad')

@section('page_title', 'Editar Actividad')
@section('page_subtitle', 'Modifica los datos del flyer.')

@push('styles')
    @vite('resources/css/admin/publications.css')
@endpush

@section('content')
    <div class="pub-form-container">
        <div class="page-header">
            <div class="page-header-text">
                <h1>Editar Actividad</h1>
                <p>Estás editando: {{ $actividad->title ?? 'Actividad #'.$actividad->id }}</p>
            </div>
            <div class="page-header-actions">
                <a href="{{ route('admin.actividades.index') }}" class="btn-secondary">
                    <i class="fas fa-arrow-left"></i> Volver al listado
                </a>
            </div>
        </div>

        <div class="card">
            <form action="{{ route('admin.actividades.update', $actividad) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                <div class="form-group">
                    <label for="title">Título (Opcional)</label>
                    <input type="text" name="title" id="title"
                           class="form-control @error('title') is-invalid @enderror"
                           value="{{ old('title', $actividad->title) }}">
                    @error('title')
                        <span class="invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="description">Descripción / ¿Qué se va a hacer?</label>
                    <textarea name="description" id="description" rows="4"
                              class="form-control @error('description') is-invalid @enderror" required>{{ old('description', $actividad->description) }}</textarea>
                    @error('description')
                        <span class="invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="activity_date">Fecha de la actividad</label>
                        <input type="date" name="activity_date" id="activity_date"
                               class="form-control @error('activity_date') is-invalid @enderror"
                               value="{{ old('activity_date', $actividad->activity_date->format('Y-m-d')) }}" required>
                        @error('activity_date')
                            <span class="invalid-feedback">{{ $message }}</span>
                        @enderror
                    </div>
                </div>

                <div class="form-group">
                    <label>Flyer Actual</label>
                    <div style="margin-bottom: 15px;">
                        <img src="{{ asset($actividad->image_path) }}" alt="Flyer actual" style="width: 150px; border: 1px solid #ddd; border-radius: 4px;">
                    </div>
                    
                    <label for="image">Cambiar Flyer (Opcional)</label>
                    <input type="file" name="image" id="image"
                           class="form-control @error('image') is-invalid @enderror" accept="image/*">
                    @error('image')
                        <span class="invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn-primary">
                        Actualizar Actividad
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
