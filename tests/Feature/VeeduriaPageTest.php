<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function () {
    Http::preventStrayRequests();
});

test('la pagina veeduria carga correctamente y expone las franjas de consulta por CUI', function () {
    $this->get('/veeduria')
        ->assertOk()
        ->assertSee('VEEDURÍA')
        ->assertSee('veeduriaForm')
        ->assertSee('franja-proyectos')
        ->assertSee('franja-infobras')
        ->assertSee('franja-oece')
        ->assertSee('franja-declaraciones')
        ->assertSee('data-dji-entidades', false);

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
