@extends('layouts.admin')

@section('title', 'Editar Recurso - Observatorio')

@section('content')
    <div class="pub-form-container">
        {{-- Header --}}
        <div class="page-header">
            <div class="page-header-text">
                <h1>Editar Recurso del Observatorio</h1>
                <p>Actualiza la información del recurso</p>
            </div>
            <div class="page-header-actions">
                <a href="{{ route('admin.observatorios.index') }}" class="btn-secondary">
                    <i class="fas fa-arrow-left"></i> Volver
                </a>
            </div>
        </div>

        {{-- Formulario --}}
        <div class="card">
            <form action="{{ route('admin.observatorios.update', $observatorio) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                {{-- Tipo --}}
                <div class="form-group">
                    <label for="tipo">Tipo de Recurso <span style="color: #dc2626;">*</span></label>
                    <select name="tipo" id="tipo" class="form-control @error('tipo') is-invalid @enderror" required>
                        <option value="">Selecciona un tipo</option>
                        <option value="estadisticas" {{ old('tipo', $observatorio->tipo) == 'estadisticas' ? 'selected' : '' }}>
                            Estadísticas
                        </option>
                        <option value="fiscalizacion" {{ old('tipo', $observatorio->tipo) == 'fiscalizacion' ? 'selected' : '' }}>
                            Fiscalización
                        </option>
                        <option value="legal" {{ old('tipo', $observatorio->tipo) == 'legal' ? 'selected' : '' }}>
                            Marco Legal
                        </option>
                        <option value="instituciones" {{ old('tipo', $observatorio->tipo) == 'instituciones' ? 'selected' : '' }}>
                            Instituciones
                        </option>
                        <option value="denuncias" {{ old('tipo', $observatorio->tipo) == 'denuncias' ? 'selected' : '' }}>
                            Denuncias
                        </option>
                        <option value="sociedad-civil" {{ old('tipo', $observatorio->tipo) == 'sociedad-civil' ? 'selected' : '' }}>
                            Sociedad Civil
                        </option>
                        <option value="regional" {{ old('tipo', $observatorio->tipo) == 'regional' ? 'selected' : '' }}>
                            Regional
                        </option>
                    </select>
                    @error('tipo')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                {{-- Título --}}
                <div class="form-group">
                    <label for="titulo">Título <span style="color: #dc2626;">*</span></label>
                    <input type="text" 
                           name="titulo" 
                           id="titulo" 
                           class="form-control @error('titulo') is-invalid @enderror" 
                           value="{{ old('titulo', $observatorio->titulo) }}"
                           placeholder="Ej: INEI - Cifras de Pobreza"
                           required>
                    @error('titulo')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                {{-- Descripción --}}
                <div class="form-group">
                    <label for="descripcion">Descripción <span style="color: #dc2626;">*</span></label>
                    <textarea name="descripcion" 
                              id="descripcion" 
                              rows="4" 
                              class="form-control @error('descripcion') is-invalid @enderror" 
                              placeholder="Describe brevemente el recurso..."
                              required>{{ old('descripcion', $observatorio->descripcion) }}</textarea>
                    <small class="form-hint">Máximo 1000 caracteres</small>
                    @error('descripcion')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                {{-- URL --}}
                <div class="form-group">
                    <label for="url">URL del Recurso <span style="color: #dc2626;">*</span></label>
                    <input type="url" 
                           name="url" 
                           id="url" 
                           class="form-control @error('url') is-invalid @enderror" 
                           value="{{ old('url', $observatorio->url) }}"
                           placeholder="https://ejemplo.com/recurso"
                           required>
                    @error('url')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                {{-- Imagen --}}
                <div class="form-group">
                    <label for="imagen">Imagen</label>
                    
                    {{-- Imagen actual --}}
                    <div class="current-file">
                        <strong>Imagen actual:</strong><br>
                        <img src="{{ asset('observatorio/' . $observatorio->imagen) }}" 
                             alt="{{ $observatorio->titulo }}" 
                             style="max-width: 300px; border-radius: 12px; margin-top: 0.5rem; box-shadow: 0 4px 12px rgba(0,0,0,0.1);">
                    </div>
                    
                    <input type="file" 
                           name="imagen" 
                           id="imagen" 
                           class="form-control @error('imagen') is-invalid @enderror" 
                           accept="image/jpeg,image/jpg,image/png,image/webp"
                           onchange="previewImage(this)">
                    <small class="form-hint">Formatos: JPG, PNG, WEBP. Tamaño máximo: 2MB. Deja vacío para mantener la imagen actual.</small>
                    @error('imagen')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    
                    {{-- Preview de nueva imagen --}}
                    <div id="imagePreview" style="display: none; margin-top: 1rem;">
                        <strong>Nueva imagen:</strong><br>
                        <img id="preview" src="" alt="Preview" style="max-width: 300px; border-radius: 12px; margin-top: 0.5rem; box-shadow: 0 4px 12px rgba(0,0,0,0.1);">
                    </div>
                </div>

                {{-- Botones --}}
                <div class="form-actions">
                    <a href="{{ route('admin.observatorios.index') }}" class="btn-secondary">
                        <i class="fas fa-times"></i> Cancelar
                    </a>
                    <button type="submit" class="btn-primary">
                        <i class="fas fa-save"></i> Actualizar Recurso
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('styles')
    @vite('resources/css/admin/publications.css')
@endpush

@push('scripts')
    <script>
        function previewImage(input) {
            const preview = document.getElementById('preview');
            const previewContainer = document.getElementById('imagePreview');
            
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    preview.src = e.target.result;
                    previewContainer.style.display = 'block';
                }
                
                reader.readAsDataURL(input.files[0]);
            } else {
                previewContainer.style.display = 'none';
            }
        }
    </script>
@endpush
