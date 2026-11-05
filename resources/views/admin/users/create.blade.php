@extends('layouts.admin')

@section('title', 'Nuevo Usuario')

@push('styles')
    @vite('resources/css/admin/style-users-form.css')
@endpush

@section('content')
<div class="form-container">
    <div class="page-header">
        <h1>Nuevo Usuario</h1>
        <p>Registra un nuevo administrador</p>
    </div>

    <div class="card">
        @if(isset($user) && auth()->id() === $user->id)
        <div class="current-user-info">
            <h3>⚠️ Estás editando tu propio usuario</h3>
            <p>Los cambios se aplicarán inmediatamente a tu cuenta</p>
        </div>
        @endif

        <form action="{{ route('admin.users.store') }}" method="POST" id="createUserForm">
            @csrf

            <div class="form-group">
                <label for="name">Nombre</label>
                <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror" 
                       value="{{ old('name', $user->name ?? '') }}" required>
                @error('name')
                    <span class="invalid-feedback">{{ $message }}</span>
                @enderror
            </div>

            <div class="form-group">
                <label for="email_user">Correo Corporativo</label>
                <div class="input-group" style="display: flex; align-items: stretch;">
                    <input type="text" name="email_user" id="email_user" class="form-control" 
                           placeholder="nombre.apellido"
                           value="{{ old('email_user') }}" required style="border-top-right-radius: 0; border-bottom-right-radius: 0; flex: 1;">
                    <span class="input-group-text" style="background: #f1f5f9; border: 1px solid #cbd5e1; border-left: 0; padding: 0.5rem 1rem; border-top-right-radius: 0.375rem; border-bottom-right-radius: 0.375rem; display: flex; align-items: center; color: #64748b;">
                        @reddeintegridadlambayeque.org
                    </span>
                </div>
                <!-- Campo oculto que se envía al backend -->
                <input type="hidden" name="email" id="email" value="{{ old('email') }}">

                @error('email')
                    <span class="invalid-feedback" style="display:block">{{ $message }}</span>
                @enderror
                <small class="form-text text-muted" style="margin-top: 5px; display: block;">
                    Solo ingresa el nombre de usuario (ej: juan.perez).
                </small>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="password">
                        {{ isset($user) ? 'Nueva Contraseña' : 'Contraseña' }}
                        @if(isset($user))<span class="form-hint">(Opcional)</span>@endif
                    </label>
                    <div class="input-group">
                        <input type="password" name="password" id="password" 
                               class="form-control @error('password') is-invalid @enderror"
                               {{ isset($user) ? '' : 'required' }}>
                        <button type="button" class="btn-secondary" id="btnGeneratePass" title="Generar contraseña segura para cPanel" style="border-top-left-radius: 0; border-bottom-left-radius: 0;">
                            <i class="fas fa-key"></i> Generar
                        </button>
                    </div>
                    @error('password')
                        <span class="invalid-feedback" style="display:block">{{ $message }}</span>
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

            {{-- OPCIÓN PARA CREAR CORREO CORPORATIVO (Solo en creación) --}}
            @if(!isset($user))
            <div class="card" style="margin-top: 1rem; padding: 1rem; border: 1px solid #e2e8f0; border-radius: 8px;">
                <div class="form-check" style="display: flex; align-items: center; gap: 10px;">
                    <input type="checkbox" name="create_corporate_email" id="create_corporate_email" value="1" 
                           checked
                           style="width: 20px; height: 20px;">
                    <label for="create_corporate_email" style="margin: 0; font-weight: 600; cursor: pointer;">
                        Crear cuenta de correo corporativo automáticamente en cPanel
                    </label>
                </div>
                <p style="font-size: 0.9em; color: #64748b; margin-top: 0.5rem; margin-left: 2rem;">
                    Al activar esta opción, se generará automáticamente una contraseña segura para cPanel.
                </p>
            </div>
            @endif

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

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const userInput = document.getElementById('email_user');
        const hiddenEmail = document.getElementById('email');
        const domain = '@reddeintegridadlambayeque.org';
        const checkboxCpanel = document.getElementById('create_corporate_email');
        const pass1 = document.getElementById('password');
        const pass2 = document.getElementById('password_confirmation');
        const btnGen = document.getElementById('btnGeneratePass');

        // Función para actualizar el email completo
        function updateEmail() {
            const val = userInput.value.trim();
            if(val) {
                hiddenEmail.value = val + domain;
            } else {
                hiddenEmail.value = '';
            }
        }

        userInput.addEventListener('input', updateEmail);
        
        // Inicializar si hay old data
        if(hiddenEmail.value && hiddenEmail.value.includes(domain)) {
            userInput.value = hiddenEmail.value.replace(domain, '');
        }

        // Función para generar contraseña segura compatible con cPanel
        function generateSecurePassword() {
            const length = 16;
            const lowercase = "abcdefghijklmnopqrstuvwxyz";
            const uppercase = "ABCDEFGHIJKLMNOPQRSTUVWXYZ";
            const numbers = "0123456789";
            const special = "!@#$%^&*";
            
            // Garantizar al menos uno de cada tipo
            let password = "";
            password += lowercase.charAt(Math.floor(Math.random() * lowercase.length));
            password += uppercase.charAt(Math.floor(Math.random() * uppercase.length));
            password += numbers.charAt(Math.floor(Math.random() * numbers.length));
            password += special.charAt(Math.floor(Math.random() * special.length));
            
            // Rellenar resto
            const allChars = lowercase + uppercase + numbers + special;
            for (let i = password.length; i < length; i++) {
                password += allChars.charAt(Math.floor(Math.random() * allChars.length));
            }
            
            // Mezclar caracteres
            return password.split('').sort(() => Math.random() - 0.5).join('');
        }

        // Al marcar checkbox de cPanel, generar contraseña automáticamente
        if (checkboxCpanel) {
            checkboxCpanel.addEventListener('change', function() {
                if (this.checked && !pass1.value) {
                    const newPassword = generateSecurePassword();
                    pass1.value = newPassword;
                    pass2.value = newPassword;
                    pass1.type = "text";
                    pass2.type = "text";
                    
                    Swal.fire({
                        icon: 'info',
                        title: 'Contraseña generada',
                        html: `<p>Se ha generado una contraseña segura para cPanel:</p>
                               <div style="background: #f1f5f9; padding: 10px; border-radius: 5px; font-family: monospace; font-size: 1.1em; margin: 10px 0;">
                                   <strong>${newPassword}</strong>
                               </div>
                               <p style="color: #64748b; font-size: 0.9em;">⚠️ Guarda esta contraseña en un lugar seguro.</p>`,
                        confirmButtonColor: '#4e7d4e',
                        confirmButtonText: 'Entendido'
                    });
                }
            });
            
            // Auto-generar si checkbox está marcado al cargar
            if (checkboxCpanel.checked && !pass1.value) {
                const newPassword = generateSecurePassword();
                pass1.value = newPassword;
                pass2.value = newPassword;
                pass1.type = "text";
                pass2.type = "text";
            }
        }

        // --- Botón Generador de Contraseñas ---
        btnGen.addEventListener('click', function() {
            const newPassword = generateSecurePassword();
            pass1.value = newPassword;
            pass2.value = newPassword;
            pass1.type = "text";
            pass2.type = "text";
            
            Swal.fire({
                icon: 'success',
                title: 'Contraseña generada',
                html: `<div style="background: #f1f5f9; padding: 15px; border-radius: 8px; font-family: monospace; font-size: 1.2em; margin: 15px 0; word-break: break-all;">
                           <strong>${newPassword}</strong>
                       </div>
                       <p style="color: #64748b; font-size: 0.9em;"><i class="fas fa-exclamation-triangle"></i> Guarda esta contraseña en un lugar seguro antes de continuar.</p>`,
                confirmButtonColor: '#4e7d4e',
                confirmButtonText: 'Ya la copié'
            });
        });
    });
</script>
@endpush