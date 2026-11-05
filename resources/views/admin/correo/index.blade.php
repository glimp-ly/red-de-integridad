@extends('layouts.admin')

@section('title', 'Bandeja de Entrada')
@section('page_title', 'Bandeja de Entrada')
@section('page_subtitle', 'Correos agrupados por conversación.')

@push('styles')
    @vite('resources/css/admin/style-webmail-inbox.css')
    <style>
        .conversation-row {
            cursor: pointer;
            transition: background 0.2s ease, border-left 0.2s ease;
            border-left: 4px solid transparent;
        }
        .conversation-row:hover {
            background: rgba(123, 166, 89, 0.08);
        }
        /* Conversación NO leída */
        .conversation-row.unread {
            background: linear-gradient(135deg, rgba(123, 166, 89, 0.12), rgba(123, 166, 89, 0.05));
            border-left: 4px solid var(--ri-green);
        }
        .conversation-row.unread .conversation-subject {
            font-weight: 700;
            color: var(--ri-green-dark);
        }
        .conversation-row.unread .participant-badge:first-child {
            background: var(--ri-green);
            color: #fff;
        }
        /* Conversación leída */
        .conversation-row.read {
            opacity: 0.75;
        }
        .conversation-row.read:hover {
            opacity: 1;
        }
        
        .unread-indicator {
            width: 10px;
            height: 10px;
            background: var(--ri-green);
            border-radius: 50%;
            display: inline-block;
            margin-right: 0.5rem;
            animation: pulse 2s infinite;
        }
        @keyframes pulse {
            0%, 100% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.6; transform: scale(0.9); }
        }
        
        .conversation-count {
            background: var(--ri-green);
            color: #fff;
            padding: 0.15rem 0.5rem;
            border-radius: 999px;
            font-size: 0.75rem;
            font-weight: 600;
            margin-left: 0.5rem;
        }
        .conversation-participants {
            display: flex;
            flex-wrap: wrap;
            gap: 0.25rem;
            max-width: 280px;
        }
        .participant-badge {
            background: #f1f5f9;
            padding: 0.2rem 0.5rem;
            border-radius: 999px;
            font-size: 0.75rem;
            color: #64748b;
        }
        .participant-badge:first-child {
            background: rgba(123, 166, 89, 0.15);
            color: var(--ri-green-dark);
            font-weight: 500;
        }
        .conversation-subject {
            font-weight: 500;
            color: var(--ri-text);
        }
        .conversation-preview {
            font-size: 0.85rem;
            color: #64748b;
            margin-top: 0.25rem;
        }
    </style>
@endpush

@section('content')
<header class="admin-topbar">
    <button class="sidebar-toggle" id="sidebarToggle" aria-label="Abrir/cerrar menú">
        <i class="fas fa-bars"></i>
    </button>

    <div class="topbar-info">
        <div class="topbar-page">
            <h1>@yield('page_title', 'Bandeja de Entrada')</h1>
            <p>@yield('page_subtitle', 'Correos recientes')</p>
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

<div class="webmail-toolbar">
    <div class="webmail-toolbar-left">
        <a href="{{ route('admin.webmail.index') }}" class="btn-secondary">
            <i class="fas fa-sync"></i> Actualizar
        </a>
        <a href="{{ route('admin.webmail.compose') }}" class="btn-primary">
            <i class="fas fa-paper-plane"></i> Redactar
        </a>
    </div>
    <div class="webmail-toolbar-right">
        <form action="{{ route('admin.webmail.logout') }}" method="POST" class="form-logout-webmail">
            @csrf
            <button type="submit" class="btn-ghost" style="color: #ef4444;">
                <i class="fas fa-sign-out-alt"></i> Cerrar Sesión
            </button>
        </form>
    </div>
</div>

<div class="webmail-card">
    <div class="webmail-table-container">
        <table class="webmail-table">
            <thead>
                <tr>
                    <th>Participantes</th>
                    <th>Asunto</th>
                    <th>Fecha</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse($conversations as $conversation)
                    <tr class="conversation-row {{ $conversation['hasUnread'] ? 'unread' : 'read' }}" 
                        onclick="window.location='{{ route('admin.webmail.show', $conversation['latestUid']) }}'">
                        <td data-label="Participantes">
                            <div class="conversation-participants">
                                @if($conversation['hasUnread'])
                                    <span class="unread-indicator" title="Nuevos mensajes"></span>
                                @endif
                                @foreach(array_slice($conversation['participants'], 0, 2) as $participant)
                                    <span class="participant-badge">
                                        {{ Str::limit($participant, 20) }}
                                    </span>
                                @endforeach
                                @if(count($conversation['participants']) > 2)
                                    <span class="participant-badge">
                                        +{{ count($conversation['participants']) - 2 }} más
                                    </span>
                                @endif
                            </div>
                        </td>
                        <td data-label="Asunto">
                            <div>
                                <span class="conversation-subject">
                                    {{ Str::limit($conversation['subject'], 50) }}
                                </span>
                                @if($conversation['messageCount'] > 1)
                                    <span class="conversation-count">
                                        {{ $conversation['messageCount'] }}
                                    </span>
                                @endif
                            </div>
                        </td>
                        <td data-label="Fecha">
                            <span class="email-date">
                                {{ \Carbon\Carbon::parse($conversation['latestDate'])->format('d/m/Y H:i') }}
                            </span>
                        </td>
                        <td data-label="Acciones" onclick="event.stopPropagation();">
                            <div class="email-actions">
                                <a href="{{ route('admin.webmail.show', $conversation['latestUid']) }}" 
                                   class="btn-icon" title="Ver conversación">
                                    <i class="fas fa-comments"></i>
                                </a>
                                <form action="{{ route('admin.webmail.deleteConversation') }}" method="POST" 
                                      class="form-delete-email" style="display:inline;"
                                      data-message-count="{{ $conversation['messageCount'] }}">
                                    @csrf
                                    @foreach($conversation['messageUids'] as $msgUid)
                                        <input type="hidden" name="uids[]" value="{{ $msgUid }}">
                                    @endforeach
                                    <button type="submit" class="btn-icon btn-icon-danger" title="Eliminar conversación">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4">
                            <div class="webmail-empty-state">
                                <div class="webmail-empty-icon">
                                    <i class="fas fa-inbox"></i>
                                </div>
                                <p>No hay mensajes recientes</p>
                                <small>Tu bandeja de entrada está vacía</small>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        // Animación de carga al actualizar
        const refreshBtn = document.querySelector('a[href="{{ route('admin.webmail.index') }}"]');
        if (refreshBtn && refreshBtn.textContent.includes('Actualizar')) {
            refreshBtn.addEventListener('click', function(e) {
                e.preventDefault();
                
                Swal.fire({
                    title: 'Actualizando...',
                    text: 'Cargando correos recientes',
                    allowOutsideClick: false,
                    allowEscapeKey: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });
                
                window.location.href = this.href;
            });
        }

        // Animación de carga al hacer clic en una conversación
        const conversationRows = document.querySelectorAll('.conversation-row');
        conversationRows.forEach(row => {
            row.addEventListener('click', function() {
                Swal.fire({
                    title: 'Cargando conversación...',
                    text: 'Por favor espera',
                    allowOutsideClick: false,
                    allowEscapeKey: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });
            });
        });

        // Confirmación de cerrar sesión
        const logoutForm = document.querySelector('.form-logout-webmail');

        if (logoutForm) {
            logoutForm.addEventListener('submit', function (e) {
                e.preventDefault();

                Swal.fire({
                    title: '¿Cerrar sesión?',
                    text: 'Deberás volver a autenticarte para acceder',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: '<i class="fas fa-sign-out-alt"></i> Sí, cerrar sesión',
                    cancelButtonText: '<i class="fas fa-times"></i> Cancelar',
                    confirmButtonColor: '#7BA659',
                    cancelButtonColor: '#6b7280',
                    reverseButtons: true
                }).then((result) => {
                    if (result.isConfirmed) {
                        Swal.fire({
                            title: 'Cerrando sesión...',
                            text: 'Por favor espera',
                            allowOutsideClick: false,
                            allowEscapeKey: false,
                            didOpen: () => {
                                Swal.showLoading();
                            }
                        });
                        
                        logoutForm.submit();
                    }
                });
            });
        }

        // Confirmación de eliminar correo
        const deleteForms = document.querySelectorAll('.form-delete-email');
        deleteForms.forEach(form => {
            form.addEventListener('submit', function(e) {
                e.preventDefault();
                
                const messageCount = parseInt(this.dataset.messageCount) || 1;
                const titleText = messageCount > 1 
                    ? '¿Eliminar toda la conversación?' 
                    : '¿Eliminar correo?';
                const bodyText = messageCount > 1 
                    ? `Se eliminarán ${messageCount} mensajes de esta conversación. Esta acción no se puede deshacer.`
                    : 'Esta acción no se puede deshacer';
                
                Swal.fire({
                    title: titleText,
                    text: bodyText,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: '<i class="fas fa-trash"></i> Sí, eliminar',
                    cancelButtonText: '<i class="fas fa-times"></i> Cancelar',
                    confirmButtonColor: '#ef4444',
                    cancelButtonColor: '#6b7280',
                    reverseButtons: true
                }).then((result) => {
                    if (result.isConfirmed) {
                        Swal.fire({
                            title: 'Eliminando...',
                            text: messageCount > 1 ? `Eliminando ${messageCount} mensajes...` : 'Por favor espera',
                            allowOutsideClick: false,
                            allowEscapeKey: false,
                            didOpen: () => {
                                Swal.showLoading();
                            }
                        });
                        
                        form.submit();
                    }
                });
            });
        });
    });
</script>
@endpush
