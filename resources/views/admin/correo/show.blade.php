@extends('layouts.admin')

@section('title', 'Conversación')
@section('page_title', 'Conversación')
@section('page_subtitle', 'Todos los mensajes de esta conversación.')

@push('styles')
    @vite('resources/css/admin/style-webmail-show.css')
    <style>
        .conversation-header {
            background: linear-gradient(135deg, rgba(123, 166, 89, 0.1), rgba(123, 166, 89, 0.05));
            padding: 1.5rem;
            border-radius: 12px;
            margin-bottom: 1.5rem;
            border-left: 4px solid var(--ri-green);
        }
        .conversation-title {
            font-size: 1.4rem;
            font-weight: 600;
            color: var(--ri-green-dark);
            margin-bottom: 0.5rem;
        }
        .conversation-meta {
            display: flex;
            gap: 1rem;
            color: #64748b;
            font-size: 0.9rem;
        }
        .conversation-meta span {
            display: flex;
            align-items: center;
            gap: 0.3rem;
        }
        
        /* Chat Container - WhatsApp Style */
        .chat-container {
            display: flex;
            flex-direction: column;
            gap: 1rem;
            padding: 1rem;
            background: #f0f2f5;
            border-radius: 12px;
            max-height: 70vh;
            overflow-y: auto;
        }
        
        /* Mensaje base */
        .chat-message {
            display: flex;
            max-width: 75%;
            animation: slideIn 0.3s ease;
        }
        @keyframes slideIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        /* Mis mensajes - Derecha */
        .chat-message.is-me {
            align-self: flex-end;
            flex-direction: row-reverse;
        }
        .chat-message.is-me .chat-bubble {
            background: linear-gradient(135deg, #dcf8c6, #d4f5bd);
            border-radius: 12px 12px 4px 12px;
            border-left: none;
            border-right: 4px solid var(--ri-green);
        }
        
        /* Mensajes de otros - Izquierda */
        .chat-message.is-other {
            align-self: flex-start;
        }
        .chat-message.is-other .chat-bubble {
            background: #fff;
            border-radius: 12px 12px 12px 4px;
            border-left: 4px solid var(--ri-orange);
        }
        
        .chat-bubble {
            padding: 0.75rem 1rem;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            position: relative;
        }
        
        .chat-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.5rem;
            gap: 1rem;
        }
        
        .chat-sender {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .chat-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 0.85rem;
            color: #fff;
        }
        .is-me .chat-avatar {
            background: linear-gradient(135deg, var(--ri-green), var(--ri-green-dark));
        }
        .is-other .chat-avatar {
            background: linear-gradient(135deg, var(--ri-orange), #c75a1f);
        }
        .chat-sender-name {
            font-weight: 600;
            font-size: 0.9rem;
            color: var(--ri-text);
        }
        .is-me .chat-sender-name {
            color: var(--ri-green-dark);
        }
        .is-other .chat-sender-name {
            color: var(--ri-orange);
        }
        
        .chat-time {
            font-size: 0.75rem;
            color: #64748b;
            white-space: nowrap;
        }
        
        .chat-body {
            line-height: 1.6;
            color: var(--ri-text);
            word-wrap: break-word;
        }
        .chat-body img {
            max-width: 100%;
            border-radius: 8px;
        }
        
        /* Date separator */
        .date-separator {
            text-align: center;
            margin: 0.5rem 0;
        }
        .date-separator span {
            background: rgba(0, 0, 0, 0.1);
            padding: 0.3rem 0.8rem;
            border-radius: 999px;
            font-size: 0.75rem;
            color: #64748b;
        }
        
        .conversation-actions {
            display: flex;
            justify-content: space-between;
            margin-top: 1.5rem;
            padding-top: 1.5rem;
            border-top: 1px solid #e2e8f0;
        }
        
        /* Quoted text toggle */
        .quoted-toggle {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: transparent;
            border: none;
            padding: 0.2rem 0.4rem;
            font-size: 1rem;
            color: #64748b;
            cursor: pointer;
            transition: all 0.2s ease;
            margin-top: 0.5rem;
            letter-spacing: 2px;
            font-weight: bold;
        }
        .quoted-toggle:hover {
            color: var(--ri-green-dark);
        }
        .quoted-toggle.expanded {
            color: var(--ri-green);
        }
        .quoted-content {
            display: none;
            margin-top: 0.5rem;
            padding: 0.75rem;
            background: rgba(0, 0, 0, 0.03);
            border-left: 3px solid #cbd5e1;
            border-radius: 0 8px 8px 0;
            font-size: 0.9rem;
            color: #64748b;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        .quoted-content.show {
            display: block;
            animation: fadeIn 0.3s ease;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-5px); }
            to { opacity: 1; transform: translateY(0); }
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
            <h1>@yield('page_title', 'Conversación')</h1>
            <p>@yield('page_subtitle', 'Mensajes del hilo')</p>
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

<div class="webmail-show-wrapper">
    {{-- Header de la conversación --}}
    <div class="conversation-header">
        <h2 class="conversation-title">{{ $conversationSubject }}</h2>
        <div class="conversation-meta">
            <span>
                <i class="fas fa-comments"></i>
                {{ $messageCount }} {{ $messageCount === 1 ? 'mensaje' : 'mensajes' }}
            </span>
            <span>
                <i class="fas fa-users"></i>
                {{ count(array_unique(array_column($threadMessages, 'from'))) }} participantes
            </span>
        </div>
    </div>

    {{-- Chat Container - WhatsApp Style --}}
    <div class="chat-container" id="chatContainer">
        @php $lastDate = null; @endphp
        @foreach($threadMessages as $index => $message)
            @php
                $isMe = $message['isFromMe'] ?? ($message['from'] === auth()->user()->email);
                $messageDate = $message['date']->format('d/m/Y');
            @endphp
            
            {{-- Date separator --}}
            @if($lastDate !== $messageDate)
                <div class="date-separator">
                    <span>{{ $message['date']->format('d M Y') }}</span>
                </div>
                @php $lastDate = $messageDate; @endphp
            @endif
            
            <div class="chat-message {{ $isMe ? 'is-me' : 'is-other' }}">
                <div class="chat-bubble">
                    <div class="chat-header">
                        <div class="chat-sender">
                            <div class="chat-avatar">
                                {{ strtoupper(substr($message['fromName'], 0, 1)) }}
                            </div>
                            <span class="chat-sender-name">
                                {{ $isMe ? 'Yo' : $message['fromName'] }}
                            </span>
                        </div>
                        <span class="chat-time">
                            {{ $message['date']->format('H:i') }}
                        </span>
                    </div>
                    <div class="chat-body">
                        @if($message['hasHtml'])
                            {!! $message['body'] !!}
                        @else
                            <pre style="white-space: pre-wrap; font-family: inherit; margin: 0;">{{ $message['body'] }}</pre>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Acciones de la conversación --}}
    <div class="conversation-actions">
        <a href="{{ route('admin.webmail.index') }}" class="btn-back">
            <i class="fas fa-arrow-left"></i> Volver a Bandeja
        </a>
        <div style="display: flex; gap: 0.5rem;">
            @php
                $lastMessage = end($threadMessages);
                $replyTo = $lastMessage['replyTo'] !== auth()->user()->email ? $lastMessage['replyTo'] : $lastMessage['from'];
                // No agregar Re: si el asunto ya lo tiene
                $replySubject = preg_match('/^(Re|RE|re):/i', $conversationSubject) 
                    ? $conversationSubject 
                    : 'Re: ' . $conversationSubject;
            @endphp
            <a href="{{ route('admin.webmail.compose', ['to' => $replyTo, 'subject' => $replySubject]) }}" 
               class="btn-reply">
                <i class="fas fa-reply"></i> Responder
            </a>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Scroll al último mensaje
        const chatContainer = document.getElementById('chatContainer');
        if (chatContainer) {
            chatContainer.scrollTop = chatContainer.scrollHeight;
        }
        
        // Procesar texto citado en los mensajes
        const chatBodies = document.querySelectorAll('.chat-body');
        chatBodies.forEach((chatBody, index) => {
            processQuotedText(chatBody, index);
        });
        
        function processQuotedText(chatBody, index) {
            const html = chatBody.innerHTML;
            
            // Patrones para detectar texto citado
            // Captura TODO desde "El [día], [fecha]..." hasta el final del contenido citado
            const quotePatterns = [
                // Patrón español: "El mar, 6 ene 2026 a las 20:31, <email> escribió:" + todo lo que sigue
                /El\s+\w+,?\s*\d{1,2}\s+\w+\s+\d{4}\s+a\s+las?\s+\d{1,2}:\d{2},?[\s\S]*?escribi[óo]:?[\s\S]*$/gi,
                // Patrón inglés: "On Mon, 6 Jan 2026... wrote:" + todo lo que sigue
                /On\s+\w+,?\s+\w+\s+\d{1,2},?\s+\d{4}[\s\S]*?wrote:?[\s\S]*$/gi,
            ];
            
            let modified = html;
            let hasQuotes = false;
            
            // Intentar cada patrón
            for (let patternIndex = 0; patternIndex < quotePatterns.length; patternIndex++) {
                const pattern = quotePatterns[patternIndex];
                const match = html.match(pattern);
                
                if (match && match[0]) {
                    hasQuotes = true;
                    const uniqueId = `quote-${index}-${patternIndex}`;
                    const quotedContent = match[0];
                    const replacement = `
                        <button type="button" class="quoted-toggle" onclick="toggleQuote('${uniqueId}')">...</button>
                        <div id="${uniqueId}" class="quoted-content">${quotedContent}</div>
                    `;
                    modified = modified.replace(quotedContent, replacement);
                    break; // Solo procesar el primer patrón que coincida
                }
            }
            
            // Si no se detectaron patrones complejos, buscar líneas con ">"
            if (!hasQuotes) {
                const lines = modified.split(/(<br\s*\/?>|\n)/);
                let inQuote = false;
                let quoteBuffer = [];
                let newLines = [];
                
                lines.forEach(line => {
                    const isQuoteLine = line.trim().startsWith('&gt;') || line.trim().startsWith('>');
                    if (isQuoteLine) {
                        if (!inQuote) {
                            inQuote = true;
                        }
                        quoteBuffer.push(line);
                    } else {
                        if (inQuote && quoteBuffer.length > 0) {
                            const uniqueId = `quote-simple-${index}-${newLines.length}`;
                            newLines.push(`
                                <button type="button" class="quoted-toggle" onclick="toggleQuote('${uniqueId}')">...</button>
                                <div id="${uniqueId}" class="quoted-content">${quoteBuffer.join('')}</div>
                            `);
                            quoteBuffer = [];
                            hasQuotes = true;
                        }
                        inQuote = false;
                        newLines.push(line);
                    }
                });
                
                if (hasQuotes) {
                    modified = newLines.join('');
                }
            }
            
            if (hasQuotes) {
                chatBody.innerHTML = modified;
            }
        }
        
        // Animación de carga al responder
        const replyBtn = document.querySelector('.btn-reply');
        if (replyBtn) {
            replyBtn.addEventListener('click', function(e) {
                e.preventDefault();
                
                Swal.fire({
                    title: 'Cargando...',
                    text: 'Preparando respuesta',
                    allowOutsideClick: false,
                    allowEscapeKey: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });
                
                setTimeout(() => {
                    window.location.href = replyBtn.href;
                }, 300);
            });
        }
    });
    
    // Función global para toggle del contenido citado
    function toggleQuote(id) {
        const content = document.getElementById(id);
        const button = content.previousElementSibling;
        
        if (content.classList.contains('show')) {
            content.classList.remove('show');
            button.classList.remove('expanded');
        } else {
            content.classList.add('show');
            button.classList.add('expanded');
        }
    }
</script>

@vite('resources/js/admin/webmail.js')
@endpush
