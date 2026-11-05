
@extends('layouts.app')

@section('title', 'Red de Integridad - Contácto')

@section('meta_description', 'Contacta a la Red de Integridad Lambayeque. Envíanos un mensaje, conoce nuestra ubicación en Chiclayo y síguenos en redes sociales. Atención de lunes a viernes.')

@push('styles')
    @vite('resources/css/pages/style-contact.css')
@endpush

@section('content')
    <section class="contact-section">
        <div class="section-header">
            <span class="section-badge">
                <i class="fas fa-envelope-open-text"></i>
                Contáctanos
            </span>
            <h2>Envíanos un mensaje</h2>
            <p>
                ¿Listo para fortalecer la integridad de tu organización?
                Completa el formulario y nuestro equipo se pondrá en contacto contigo a la brevedad.
            </p>
        </div>

        <div class="contact-container">
            {{-- ALERTAS (ocultas, ahora usamos SweetAlert2) --}}
            @if(session('success'))
                <div class="alert alert-success" style="display: none;">
                    {{ session('success') }}
                </div>
            @endif
            @if($errors->any())
                <div class="alert alert-danger" style="display: none;">
                    {{ $errors->first() }}
                </div>
            @endif

            {{-- FORMULARIO --}}
            <form class="contact-form" id="contactForm" action="{{ route('contact.process') }}" method="POST">
                @csrf
                <div class="form-row">
                    <div class="form-group">
                        <label for="firstName">Nombre</label>
                        <input type="text" id="firstName" name="firstName" placeholder="Ingresa tu nombre" required>
                    </div>
                    <div class="form-group">
                        <label for="lastName">Apellido</label>
                        <input type="text" id="lastName" name="lastName" placeholder="Ingresa tu apellido" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="email">Correo Electrónico</label>
                    <input type="email" id="email" name="email" placeholder="tucorreo@ejemplo.com" required>
                </div>
                
                <div class="form-group">
                    <label for="subject">Asunto</label>
                    <input type="text" id="subject" name="subject" placeholder="¿Sobre qué trata tu consulta?" required>
                </div>
                
                <div class="form-group">
                    <label for="message">Mensaje</label>
                    <textarea id="message" name="message" rows="5" placeholder="Cuéntanos brevemente en qué podemos ayudarte..." required></textarea>
                </div>
                
                <div class="form-checkbox">
                    <input type="checkbox" id="agreeTerms" name="agreeTerms" required>
                    <label for="agreeTerms">
                        Acepto la política de privacidad y los términos de servicio de la Red de Integridad Lambayeque.
                    </label>
                </div>
                
                <button type="submit" class="btn-primary">
                    <i class="fas fa-paper-plane"></i>
                    Enviar mensaje
                </button>

                <p class="form-small-text">
                    Respondemos normalmente en menos de 24 horas hábiles.
                </p>
            </form>

            {{-- INFORMACIÓN DE CONTACTO --}}
            <div class="contact-info">
                <div class="info-item">
                    <div class="info-icon">
                        <i class="fas fa-at"></i>
                    </div>
                    <div>
                        <h3>Correo electrónico</h3>
                        <p>info@redintegridad.org</p>
                        <span class="info-hint">Ideal para consultas formales y coordinación institucional.</span>
                    </div>
                </div>

                <div class="info-item">
                    <div class="info-icon">
                        <i class="fas fa-phone-alt"></i>
                    </div>
                    <div>
                        <h3>Teléfono</h3>
                        <p>+51 987 456 321</p>
                        <span class="info-hint">Atención de lunes a viernes de 9:00 a.m. a 6:00 p.m.</span>
                    </div>
                </div>

                <div class="info-item">
                    <div class="info-icon">
                        <i class="fas fa-map-marker-alt"></i>
                    </div>
                    <div>
                        <h3>Ubicación</h3>
                        <p>Chiclayo, Lambayeque, Perú</p>
                        <span class="info-hint">Trabajamos con instituciones públicas y privadas de la región.</span>
                    </div>
                </div>

                <div class="info-item">
                    <div class="info-icon">
                        <i class="fas fa-share-alt"></i>
                    </div>
                    <div>
                        <h3>Conéctate con nosotros</h3>
                        <p>Síguenos en redes sociales para mantenerte al día con nuestras iniciativas.</p>
                        <div class="social-links">
                            <p class="info-email"><strong>Gmail:</strong> rintegridad2023@gmail.com</p>
                            <div class="social-buttons">
                                <a href="https://www.facebook.com/RedDeIntegridadLambayeque" target="_blank" class="social-link" aria-label="Facebook">
                                    <i class="fab fa-facebook-f"></i>
                                </a>
                                <a href="https://www.instagram.com/reddeintegridadlambayeque/" target="_blank" class="social-link" aria-label="Instagram">
                                    <i class="fab fa-instagram"></i>
                                </a>
                                <a href="https://x.com/Integridad19046" target="_blank" class="social-link" aria-label="Twitter">
                                    <i class="fab fa-x-twitter"></i>
                                </a>
                                <a href="https://www.youtube.com/@ReddeIntegridadLambayeque" target="_blank" class="social-link" aria-label="YouTube">
                                    <i class="fab fa-youtube"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    {{-- SweetAlert2 desde jsDelivr --}}
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const contactForm = document.getElementById('contactForm');
            
            // Interceptar el envío del formulario
            contactForm.addEventListener('submit', function(e) {
                e.preventDefault();
                
                // Validar que el checkbox esté marcado
                const agreeTerms = document.getElementById('agreeTerms');
                if (!agreeTerms.checked) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Atención',
                        text: 'Debes aceptar la política de privacidad y los términos de servicio.',
                        confirmButtonText: 'Entendido',
                        confirmButtonColor: '#6B8E23'
                    });
                    return;
                }
                
                // Mostrar modal de confirmación
                Swal.fire({
                    title: '¿Enviar mensaje?',
                    text: 'Tu mensaje será enviado a nuestro equipo.',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Sí, enviar',
                    cancelButtonText: 'Cancelar',
                    confirmButtonColor: '#6B8E23',
                    cancelButtonColor: '#6c757d',
                    reverseButtons: true
                }).then((result) => {
                    if (result.isConfirmed) {
                        // Mostrar loading
                        Swal.fire({
                            title: 'Enviando...',
                            text: 'Por favor espera',
                            allowOutsideClick: false,
                            allowEscapeKey: false,
                            didOpen: () => {
                                Swal.showLoading();
                            }
                        });
                        
                        // Enviar el formulario
                        contactForm.submit();
                    }
                });
            });
            
            // Mostrar modal de éxito si hay mensaje de success
            @if(session('success'))
                Swal.fire({
                    icon: 'success',
                    title: '¡Mensaje enviado!',
                    text: '{{ session('success') }}',
                    confirmButtonText: 'Perfecto',
                    confirmButtonColor: '#6B8E23'
                });
            @endif
            
            // Mostrar modal de error si hay errores
            @if($errors->any())
                Swal.fire({
                    icon: 'error',
                    title: 'Error al enviar',
                    text: '{{ $errors->first() }}',
                    confirmButtonText: 'Entendido',
                    confirmButtonColor: '#dc3545'
                });
            @endif
        });
    </script>
@endpush
