<!-- HEADER -->
<header class="header">
    <div class="header-container">
        <!-- LOGO + NOMBRE -->
        <a href="{{ route('home') }}" class="header-brand">
            <img src="{{ asset('images/LOGO-PRINCIPAL-INTEGRIDAD.webp') }}" alt="Logo Red de Integridad" class="header-logo" width="36" height="40">
            <span class="header-title">
                <span class="header-title-line">Red de Integridad</span>
                <span class="header-title-highlight">LAMBAYEQUE</span>
            </span>
        </a>

        <!-- MENÚ DE NAVEGACIÓN -->
        <nav class="header-nav" aria-label="Menú principal">
            <!-- BOTÓN TOGGLE (menú responsive) -->
            <button class="header-toggle" id="navbarToggle" aria-label="Abrir menú">
                <span class="header-toggle-line"></span>
                <span class="header-toggle-line"></span>
                <span class="header-toggle-line"></span>
            </button>

            <!-- ENLACES DEL MENÚ -->
            <div class="header-menu" id="navbarMenu">
                <a href="{{ route('home') }}" class="header-link {{ request()->routeIs('home') ? 'active' : '' }}">Inicio</a>
                <a href="{{ route('home') }}#buscador-infobras" class="header-link">Buscador INFOBRAS</a>
                <a href="{{ route('about') }}" class="header-link {{ request()->routeIs('about') ? 'active' : '' }}">¿Quiénes somos?</a>
                <a href="{{ route('services') }}" class="header-link {{ request()->routeIs('services') ? 'active' : '' }}">¿Qué hacemos?</a>
                <a href="{{ route('publications') }}" class="header-link {{ request()->routeIs('publications') ? 'active' : '' }}">Publicaciones</a>
                <a href="{{ route('actividades') }}" class="header-link {{ request()->routeIs('actividades') ? 'active' : '' }}">Actividades</a>
                <a href="{{ route('observatory') }}" class="header-link {{ request()->routeIs('observatory') ? 'active' : '' }}">Observatorio</a>
                <a href="{{ route('veeduria') }}" class="header-link {{ request()->routeIs('veeduria') ? 'active' : '' }}">Veeduría</a>
                <a href="{{ route('contact') }}" class="header-link {{ request()->routeIs('contact') ? 'active' : '' }}">Contacto</a>

                <!-- MODAL DE CONTACTO -->
                <div class="modal-contacto" id="contactModal">
                    <h2 class="contacto-title">Cuentas de contacto</h2>

                    <p>
                        <strong>Gmail:</strong>
                    <p>rintegridad2023@gmail.com</p>
                    </p>

                    <h3 class="contacto-subtitle">Redes sociales</h3>

                    <ul class="social-links">
                        <li>
                            <a href="https://www.facebook.com/RedDeIntegridadLambayeque" target="_blank"
                                class="social-link">
                                <i class="fab fa-facebook-f"></i> Facebook
                            </a>
                        </li>
                        <li>
                            <a href="https://www.instagram.com/reddeintegridadlambayeque/" target="_blank"
                                class="social-link">
                                <i class="fab fa-instagram"></i> Instagram
                            </a>
                        </li>
                        <li>
                            <a href="https://x.com/Integridad19046" target="_blank" class="social-link">
                                <i class="fab fa-x-twitter"></i> Twitter
                            </a>
                        </li>
                        <li>
                            <a href="https://www.youtube.com/@ReddeIntegridadLambayeque" target="_blank"
                                class="social-link">
                                <i class="fab fa-youtube"></i> YouTube
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </nav>
    </div>
</header>
