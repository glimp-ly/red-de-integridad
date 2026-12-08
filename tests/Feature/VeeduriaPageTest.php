<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function () {
    Http::preventStrayRequests();
});

test('la pagina veeduria carga correctamente, muestra portales oficiales y oculta endpoints internos', function () {
    $this->get('/veeduria')
        ->assertOk()
        ->assertSee('<html lang="es">', false)
        ->assertSee('Saltar al contenido principal')
        ->assertSee('VEEDURÍA')
        ->assertSee('veeduriaForm')
        ->assertSee('veeduriaPortales')
        ->assertSee('franja-proyectos')
        ->assertSee('franja-infobras')
        ->assertSee('franja-oece')
        ->assertSee('franja-seace')
        ->assertSee('franja-declaraciones')
        ->assertSee('franja-estandares')
        ->assertSee('integridad/leaflet.js')
        ->assertSee('data-dji-entidades', false)
        ->assertSee('apps5.mineco.gob.pe')
        ->assertSee('ofi5.mef.gob.pe')
        ->assertSee('infobras.contraloria.gob.pe')
        ->assertSee('apps.oece.gob.pe')
        ->assertSee('prod2.seace.gob.pe')
        ->assertSee('appdji.contraloria.gob.pe')
        ->assertSee('appbp.contraloria.gob.pe')
        ->assertSee('www.sbs.gob.pe')
        ->assertDontSee('/api/proyectos/')
        ->assertDontSee('/api/infobras/')
        ->assertDontSee('/oece/proveedor/')
        ->assertDontSee('GET /api/')
        ->assertDontSee('veeduriaYear', false)
        ->assertDontSee('veeduriaSource', false);

    Http::assertNothingSent();
});

test('que-hacemos presenta los 15 estandares oficiales, los 8 estandares con accesibilidad A120 y la lista DJI', function () {
    $this->get('/que-hacemos')
        ->assertOk()
        ->assertSee('<html lang="es">', false)
        ->assertSee('Saltar al contenido principal')
        ->assertSee('El proyecto de inversión pública cierra brechas y es de interés público')
        ->assertSee('8 Estándares de Integridad con Enfoque de Accesibilidad')
        ->assertSee('Norma Técnica Peruana A.120')
        ->assertSee('Ley N.° 32069')
        ->assertSee('Lista de 14 funcionarios clave sujetos a verificación DJI')
        ->assertDontSee('Protección de Denunciantes');

    Http::assertNothingSent();
});

test('inicio usa idioma español y texto institucional corregido', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('<html lang="es">', false)
        ->assertSee('obras públicas en Lambayeque')
        ->assertDontSee('obras públicos');

    Http::assertNothingSent();
});

test('la navegacion del sitio incluye el enlace al apartado Veeduria', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee(route('veeduria'), false)
        ->assertSee('Veeduría');

    Http::assertNothingSent();
});

test('las vistas fusionadas de las ramas responden correctamente', function () {
    $this->get('/observatorio')->assertOk();
    $this->get('/declaraciones')->assertOk();
    $this->get('/oece')->assertOk();
    $this->get('/buscar-obra')->assertOk();
    $this->get('/buscador-obras')->assertOk();

    Http::assertNothingSent();
});
