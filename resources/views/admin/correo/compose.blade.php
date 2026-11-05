@extends('layouts.admin')

@section('title', 'Redactar Correo')
@section('page_title', 'Redactar Nuevo Correo')
@section('page_subtitle', 'Envía un correo desde tu cuenta corporativa.')

@push('styles')
    @vite('resources/css/admin/style-webmail-compose.css')
@endpush

@section('content')
<header class="admin-topbar">
    <button class="sidebar-toggle" id="sidebarToggle" aria-label="Abrir/cerrar menú">
        <i class="fas fa-bars"></i>
    </button>

    <div class="topbar-info">
        <div class="topbar-page">
            <h1>@yield('page_title', 'Redactar Correo')</h1>
            <p>@yield('page_subtitle', 'Nuevo mensaje')</p>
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

<div class="webmail-compose-wrapper">
    <div class="webmail-compose-card">
        <div class="webmail-compose-header">
            <div class="webmail-compose-icon">
                <i class="fas fa-pen"></i>
            </div>
            <h3>Nuevo Mensaje</h3>
        </div>

        @if($errors->any())
            <div class="webmail-compose-alert-danger">
                <i class="fas fa-exclamation-triangle"></i>
                <span>{{ $errors->first() }}</span>
            </div>
        @endif

        <form action="{{ route('admin.webmail.send') }}" method="POST" id="webmail-compose-form">
            @csrf
            
            <!-- <div class="webmail-compose-form-group">
                <label for="to">Para:</label>
                <input type="email" name="to" id="to" required 
                       value="{{ old('to', request('to')) }}" 
                       placeholder="destinatario@ejemplo.com">
            </div>

            <div class="webmail-compose-form-group">
                <label for="subject">Asunto:</label>
                <input type="text" name="subject" id="subject" required 
                       value="{{ old('subject', request('subject')) }}" 
                       placeholder="Asunto del mensaje">
                <div class="webmail-char-counter" id="subject-char-counter"></div>
            </div>

            <div class="webmail-compose-form-group">
                <label for="body">Mensaje:</label>
                <textarea name="body" id="body" rows="12" required 
                          placeholder="Escribe tu mensaje aquí...">{{ old('body') }}</textarea>
            </div> -->

                <div class="webmail-compose-grid">
        <div class="webmail-compose-form-group">
            <label for="to">Para:</label>
            <input type="email" name="to" id="to" required
                value="{{ old('to', request('to')) }}"
                placeholder="destinatario@ejemplo.com">
        </div>

        <div class="webmail-compose-form-group">
            <label for="subject">Asunto:</label>
            <input type="text" name="subject" id="subject" required
                value="{{ old('subject', request('subject')) }}"
                placeholder="Asunto del mensaje">
            <div class="webmail-char-counter" id="subject-char-counter"></div>
        </div>

        <div class="webmail-compose-form-group webmail-span-2">
            <label for="body">Mensaje:</label>
            <textarea name="body" id="body" rows="12" required
                placeholder="Escribe tu mensaje aquí...">{{ old('body') }}</textarea>
        </div>
    </div>

            <div class="webmail-compose-actions">
                <div class="webmail-compose-actions-left">
                    <a href="{{ route('admin.webmail.index') }}" class="btn-cancel">
                        <i class="fas fa-times"></i> Cancelar
                    </a>
                </div>
                <div class="webmail-compose-actions-right">
                    <button type="submit" class="btn-send">
                        <i class="fas fa-paper-plane"></i> Enviar Correo
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
    {{-- SweetAlert2 desde jsDelivr --}}
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const composeForm = document.getElementById('webmail-compose-form');
            
            if (composeForm) {
                composeForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    
                    // Validación básica
                    const toField = document.getElementById('to');
                    const subjectField = document.getElementById('subject');
                    const bodyField = document.getElementById('body');
                    
                    if (!toField.value.trim() || !subjectField.value.trim() || !bodyField.value.trim()) {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Campos incompletos',
                            text: 'Por favor completa todos los campos',
                            confirmButtonText: 'Entendido',
                            confirmButtonColor: '#7BA659'
                        });
                        return;
                    }
                    
                    // Mostrar animación de carga
                    Swal.fire({
                        title: 'Enviando correo...',
                        text: 'Por favor espera',
                        allowOutsideClick: false,
                        allowEscapeKey: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });
                    
                    // Enviar el formulario
                    composeForm.submit();
                });
            }
        });
    </script>
    
    @vite('resources/js/admin/webmail.js')
@endpush

