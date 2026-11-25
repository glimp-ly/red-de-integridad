<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

## API de declaraciones juradas de intereses

La página pública `/declaraciones` está enlazada desde el Observatorio. Consulta las declaraciones por medio de `GET /api/declaraciones`, con filtros por entidad y **año de presentación** y una búsqueda opcional por nombre, cargo o código de declaración. Compila los recursos con `npm ci` y `npm run build` para abrir la página con el entorno de Laravel.

El mapa inicial incluye dos proyectos documentados en Lambayeque, con CUI y coordenadas de la ficha técnica del [Informe 047-2024-OCI/5304-SCC de la Contraloría](https://apps8.contraloria.gob.pe/SPIC/srvDownload/ViewPDF?CRES_CODIGO=2024CSI530400046&TIPOARCHIVO=ADJUNTO#page=15). Los proyectos que se muestran se definen en `resources/js/pages/declaraciones.js`. La API de declaraciones no contiene relaciones entre declarantes y obras. La cartografía base usa límites de [Natural Earth](https://www.naturalearthdata.com/) y [geoBoundaries](https://www.geoboundaries.org/api/current/gbOpen/PER/ADM1/), de dominio público. Leaflet se incluye con su licencia en `public/integridad/leaflet-LICENSE.txt`.

Fuente: [Plataforma Nacional de Datos Abiertos](https://www.datosabiertos.gob.pe/dataset/declaraciones-juradas-de-intereses-presentadas-ante-la-contralor%C3%ADa). El CSV configurado corresponde al corte del **28 de octubre de 2026**. Se importan solamente las entidades que figuran en `config/declaraciones.php`; por ahora son el Gobierno Regional de Lambayeque y las municipalidades provinciales de Chiclayo, Ferreñafe y Lambayeque. La lista no representa todavía a todas las entidades de la región. Para ampliarla, comprueba primero el nombre exacto de cada entidad en el CSV oficial.

### Preparar e importar

Con el entorno Docker del proyecto:

```bash
docker compose up --build -d
docker compose exec app php artisan migrate
docker compose exec app php artisan declaraciones:importar
```

El último comando descarga el CSV oficial (aproximadamente 285 MB), lo lee por filas, valida las 11 columnas y las fechas, y reemplaza los registros anteriores solo después de terminar la lectura. Si falla la descarga, baja el archivo desde el enlace de la fuente y usa `php artisan declaraciones:importar /ruta/al/ListadoDDJJ.csv`. El CSV y `.env` no se suben al repositorio. El proceso informa cuántas filas se importaron y cuántas se descartaron por errores.

Cuando la Contraloría publique un nuevo corte, actualiza la URL y la fecha en `config/declaraciones.php` antes de volver a importar. Si cambia el formato de columnas, la importación se detiene y conserva los datos previos.

### Consultar

```text
GET /api/declaraciones?anio=2026
GET /api/declaraciones?entidad=MUNICIPALIDAD%20PROVINCIAL%20DE%20CHICLAYO&anio=2026&pagina=1
GET /api/declaraciones?q=Ana%20P%C3%A9rez&anio=2026
```

Por defecto se consulta `GOBIERNO REGIONAL LAMBAYEQUE`; cada página contiene hasta 20 resultados. La respuesta incluye el código de declaración, datos públicos del declarante, entidad, cargo, fechas, fuente, corte del archivo y paginación. Una entidad fuera de la lista o un parámetro inválido devuelve HTTP 422. No se consultan el login, CAPTCHA ni endpoints privados de SIDJI.

---

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

You may also try the [Laravel Bootcamp](https://bootcamp.laravel.com), where you will be guided through building a modern Laravel application from scratch.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
