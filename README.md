# Red de Integridad Lambayeque

Plataforma web institucional y panel administrativo de la **Red de Integridad Lambayeque**, desarrollada con **Laravel 12** bajo una arquitectura monolítica MVC con capa de servicios, renderizado en servidor mediante **Blade** y compilación de assets con **Vite** y **Tailwind CSS 4**.

---

## Stack Tecnológico

- **Backend:** PHP 8.2+ (imagen Docker PHP 8.4 CLI Alpine), Laravel Framework 12
- **Base de datos:** MariaDB 11.4 / MySQL (Eloquent ORM)
- **Frontend:** Blade, Vite 7, Tailwind CSS 4, Axios
- **Autorización y roles:** `spatie/laravel-permission`
- **Correo / Webmail:** `webklex/laravel-imap` (cliente IMAP) e integración opcional con API UAPI de cPanel
- **Pruebas:** Pest / PHPUnit
- **Contenedores:** Docker y Docker Compose (`app` + `db`)

---

## API de declaraciones juradas de intereses

La página pública `/declaraciones` está enlazada desde el Observatorio. Consulta las declaraciones por medio de `GET /api/declaraciones`, con filtros por entidad y **año de presentación** y una búsqueda opcional por nombre, cargo o código de declaración. Compila los recursos con `npm ci` y `npm run build` para abrir la página con el entorno de Laravel.

El mapa inicial incluye dos proyectos documentados en Lambayeque, con CUI y coordenadas de la ficha técnica del [Informe 047-2024-OCI/5304-SCC de la Contraloría](https://apps8.contraloria.gob.pe/SPIC/srvDownload/ViewPDF?CRES_CODIGO=2024CSI530400046&TIPOARCHIVO=ADJUNTO#page=15). Los proyectos que se muestran se definen en `resources/js/pages/declaraciones.js`. La API de declaraciones no contiene relaciones entre declarantes y obras. La cartografía base usa límites de [Natural Earth](https://www.naturalearthdata.com/) y [geoBoundaries](https://www.geoboundaries.org/api/current/gbOpen/PER/ADM1/), de dominio público. Leaflet se incluye con su licencia en `public/integridad/leaflet-LICENSE.txt`.

Fuente: [Plataforma Nacional de Datos Abiertos](https://www.datosabiertos.gob.pe/dataset/declaraciones-juradas-de-intereses-presentadas-ante-la-contralor%C3%ADa). El CSV configurado corresponde al corte del **28 de octubre de 2026**. Se importan solamente las entidades que figuran en `config/declaraciones.php`; por ahora son el Gobierno Regional de Lambayeque y las municipalidades provinciales de Chiclayo, Ferreñafe y Lambayeque.

### Preparar e importar

```bash
docker compose up --build -d
docker compose exec app php artisan migrate
docker compose exec app php artisan declaraciones:importar
```

```text
GET /api/declaraciones?anio=2026
GET /api/declaraciones?entidad=MUNICIPALIDAD%20PROVINCIAL%20DE%20CHICLAYO&anio=2026&pagina=1
GET /api/declaraciones?q=Ana%20P%C3%A9rez&anio=2026
```

---

## Arquitectura y Módulos

El proyecto sigue el patrón **MVC + Capa de Servicios (`app/Services`)**:

### Sitio Público (`routes/web.php` / `PageController`)
- **`/`** — Página de inicio (`home`)
- **`/quienes-somos`** — Información institucional
- **`/que-hacemos`** — Servicios y líneas de acción
- **`/publicaciones`** — Repositorio de publicaciones y últimos videos del canal de YouTube (vía feed RSS en `App\Services\YoutubeRss`)
- **`/actividades`** — Agenda y registro paginado de actividades
- **`/observatorio`** — Publicaciones y recursos del observatorio
- **`/contacto`** — Formulario de contacto con envío por correo (`Mail`)

### Panel Administrativo (protegido por middleware `admin`)
- **`/login`** y **`/logout`** — Autenticación de usuarios
- **`/dashboard`** — Resumen de publicaciones, registros recientes y usuarios administradores
- **`/publications`** — CRUD de publicaciones y sincronización de videos (`POST /publications/refresh-videos`, `/videos`)
- **`/users`** — Gestión de usuarios administradores
- **`/admin/actividades`** — CRUD de actividades
- **`/admin/observatorios`** — CRUD de recursos del observatorio
- **`/correo`** — Cliente webmail integrado sobre IMAP (`/correo/login`, `/correo/compose`, `/correo/send`, lectura y eliminación de mensajes/conversaciones)

---

## Estructura del Proyecto

```text
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Admin/          # Dashboard, Publications, Users, Actividades, Observatorios, Correo
│   │   │   ├── AuthController.php
│   │   │   ├── PageController.php
│   │   │   └── YoutubeController.php
│   │   └── Requests/Auth/
│   ├── Models/                 # User, Publication, Actividad, Observatory
│   ├── Providers/
│   └── Services/               # YoutubeRss, CPanelService
├── bootstrap/                  # Configuración de rutas y middlewares (alias/grupo admin)
├── config/                     # Configuración de Laravel y servicios externos
├── database/
│   ├── migrations/             # Tablas base, permisos Spatie, publications, actividades, observatorios
│   └── seeders/                # RolesAndAdminSeeder, RoleSeeder
├── docker/php/Dockerfile       # Imagen PHP 8.4 Alpine con extensiones y Composer
├── resources/
│   ├── css/                    # Estilos por módulo (público, admin, webmail)
│   ├── js/                     # Scripts por página y panel admin
│   └── views/                  # Plantillas Blade (pages, admin, layouts, partials)
├── routes/
│   ├── web.php                 # Rutas públicas y administrativas
│   └── console.php             # Comandos Artisan
├── docker-compose.yml
├── package.json
└── vite.config.js
```

---

## Instalación y Puesta en Marcha

### Opción 1: Con Docker (Recomendado)

1. **Configurar variables de entorno:**
   ```bash
   cp .env.example .env
   ```

2. **Construir y levantar los contenedores:**
   ```bash
   docker compose up -d --build
   ```
   - La aplicación queda expuesta en `http://localhost:8000` (configurable con `APP_PORT`).
   - MariaDB 11.4 queda accesible desde el host en el puerto `3307` (`FORWARD_DB_PORT`) y internamente en `db:3306`.

3. **Instalar dependencias, migrar base de datos y compilar assets:**
   ```bash
   docker exec -it red_integridad_app composer install
   docker exec -it red_integridad_app php artisan key:generate
   docker exec -it red_integridad_app php artisan migrate --seed
   docker exec -it red_integridad_app php artisan storage:link
   npm install && npm run build
   ```

> El seeder (`RolesAndAdminSeeder`) crea el rol `admin` y el usuario administrador inicial usando `ADMIN_EMAIL` y `ADMIN_PASSWORD` definidos en `.env`.

### Opción 2: Entorno Local (sin Docker)

Requisitos: PHP 8.2+, Composer, Node.js/NPM y MySQL/MariaDB.

```bash
cp .env.example .env
# Ajustar DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME y DB_PASSWORD en .env
composer run setup
php artisan db:seed
composer run dev
```

---

## Variables de Entorno Relevantes (`.env.example`)

| Variable | Descripción |
|---|---|
| `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Conexión a MariaDB/MySQL |
| `ADMIN_EMAIL`, `ADMIN_PASSWORD` | Credenciales del administrador generado por `RolesAndAdminSeeder` |
| `YOUTUBE_CHANNEL_ID`, `YOUTUBE_FEED_TTL` | ID del canal y TTL de caché (en minutos) para `YoutubeRss` |
| `IMAP_HOST`, `IMAP_PORT`, `IMAP_ENCRYPTION`, `IMAP_PROTOCOL` | Configuración del cliente Webmail IMAP (`/correo`) |
| `CPANEL_HOST`, `CPANEL_USER`, `CPANEL_TOKEN` | Credenciales opcionales para gestión de cuentas vía `CPanelService` |

---

## Comandos Útiles y Pruebas

- **Compilar assets en desarrollo / producción:**
  ```bash
  npm run dev
  npm run build
  ```
- **Ejecutar pruebas automatizadas:**
  ```bash
  docker exec -it red_integridad_app php artisan test
  ```
- **Formateo de código PHP (Laravel Pint):**
  ```bash
  docker exec -it red_integridad_app ./vendor/bin/pint
  ```
