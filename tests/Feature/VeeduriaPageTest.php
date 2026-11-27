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
        ->assertSee('VEEDURÍA')
        ->assertSee('veeduriaForm')
        ->assertSee('veeduriaPortales')
        ->assertSee('franja-proyectos')
        ->assertSee('franja-infobras')
        ->assertSee('franja-oece')
        ->assertSee('franja-declaraciones')
        ->assertSee('data-dji-entidades', false)
        ->assertSee('apps5.mineco.gob.pe')
        ->assertSee('ofi5.mef.gob.pe')
        ->assertSee('infobras.contraloria.gob.pe')
        ->assertSee('apps.oece.gob.pe')
        ->assertSee('prod2.seace.gob.pe')
        ->assertSee('appdji.contraloria.gob.pe')
        ->assertDontSee('/api/proyectos/')
        ->assertDontSee('/api/infobras/')
        ->assertDontSee('/oece/proveedor/')
        ->assertDontSee('GET /api/')
        ->assertDontSee('veeduriaYear', false)
        ->assertDontSee('veeduriaSource', false);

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
