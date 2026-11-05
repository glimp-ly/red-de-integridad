@extends('layouts.admin')

@section('title', 'Editar Usuario')

@push('styles')
    @vite('resources/css/admin/style-users-form.css')
@endpush

@section('content')
<div class="form-container">
    <div class="page-header">
        <h1>Editar Usuario</h1>
        <p>Actualiza los datos del administrador</p>
    </div>

    <div class="card">
        @if(isset($user) && auth()->id() === $user->id)
        <div class="current-user-info">
            <h3>⚠️ Estás editando tu propio usuario</h3>
            <p>Los cambios se aplicarán inmediatamente a tu cuenta</p>
        </div>
        @endif

        <form action="{{ route('admin.users.update', $user) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="form-group">
                <label for="name">Nombre</label>
                <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror" 
                       value="{{ old('name', $user->name ?? '') }}" required>
                @error('name')
                    <span class="invalid-feedback">{{ $message }}</span>
                @enderror
            </div>

            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" name="email" id="email" class="form-control @error('email') is-invalid @enderror" 
                       value="{{ old('email', $user->email ?? '') }}" required>
                @error('email')
                    <span class="invalid-feedback">{{ $message }}</span>
                @enderror
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="password">
                        {{ isset($user) ? 'Nueva Contraseña' : 'Contraseña' }}
                        @if(isset($user))<span class="form-hint">(Opcional)</span>@endif
                    </label>
                    <input type="password" name="password" id="password" 
                           class="form-control @error('password') is-invalid @enderror"
                           {{ isset($user) ? '' : 'required' }}>
                    @error('password')
                        <span class="invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="password_confirmation">
                        {{ isset($user) ? 'Confirmar Contraseña' : 'Confirmar Contraseña' }}
                    </label>
                    <input type="password" name="password_confirmation" id="password_confirmation" 
                           class="form-control" {{ isset($user) ? '' : 'required' }}>
                </div>
            </div>

            <div class="form-actions">
                <a href="{{ route('admin.users.index') }}" class="btn-secondary">
                    <i class="fas fa-arrow-left"></i> Volver
                </a>
                <button type="submit" class="btn-primary">
                    <i class="fas fa-save"></i>
                    {{ isset($user) ? 'Actualizar' : 'Crear Usuario' }}
                </button>
            </div>
        </form>
    </div>
</div>
@endsection