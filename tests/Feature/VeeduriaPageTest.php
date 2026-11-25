<?php

use Illuminate\Support\Facades\Http;

beforeEach(function () {
    Http::preventStrayRequests();
});

test('la pagina veeduria carga correctamente y expone el formulario de consulta por CUI', function () {
    $this->get('/veeduria')
        ->assertOk()
        ->assertSee('VEEDURÍA')
        ->assertSee('veeduriaForm')
        ->assertSee('Código Único de Inversión');

    Http::assertNothingSent();
});

test('la navegacion del sitio incluye el enlace al apartado Veeduria', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee(route('veeduria'), false)
        ->assertSee('Veeduría');

    Http::assertNothingSent();
});
