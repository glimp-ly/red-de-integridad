<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

function csvDePrueba(array $filas): string
{
    $archivo = tempnam(sys_get_temp_dir(), 'ddjj_test_');
    $csv = fopen($archivo, 'wb');
    fputcsv($csv, [
        'CODIGO_DDJJ', 'TIPO_DOCUMENTO_FUNCIONARIO', 'APELLIDO_PATERNO',
        'APELLIDO_MATERNO', 'NOMBRES', 'ENTIDAD', 'CARGO',
        'FECHA_ELABORACION_DDJJ', 'FECHA_PRESENTACION_DDJJ',
        'FECHA_INICIO_CARGO', 'FECHA_CESE_CARGO',
    ], ',', '"', '');
    foreach ($filas as $fila) {
        fputcsv($csv, $fila, ',', '"', '');
    }
    fclose($csv);

    return $archivo;
}

test('importa solo entidades verificadas y filtra por año de presentación', function () {
    $archivo = csvDePrueba([
        ['100', 'D.N.I.', 'PEREZ', 'DIAZ', 'ANA', 'GOBIERNO REGIONAL LAMBAYEQUE', 'GERENTE', '01/01/26', '02/01/26', '', ''],
        ['101', 'D.N.I.', 'LOPEZ', 'RUIZ', 'LUIS', 'MUNICIPALIDAD PROVINCIAL DE CHICLAYO', 'ALCALDE', '01/02/25', '02/02/25', '', ''],
        ['102', 'D.N.I.', 'OTRO', 'LUGAR', 'MARIA', 'MUNICIPALIDAD PROVINCIAL DE LIMA', 'GERENTE', '01/01/26', '02/01/26', '', ''],
        ['103', 'D.N.I.', 'MALO', 'FECHA', 'ROSA', 'GOBIERNO REGIONAL LAMBAYEQUE', 'GERENTE', '01/01/26', '31/02/26', '', ''],
        ['', 'D.N.I.', 'SIN', 'CODIGO', 'ROSA', 'GOBIERNO REGIONAL LAMBAYEQUE', 'GERENTE', '01/01/26', '02/01/26', '', ''],
    ]);

    try {
        $this->artisan('declaraciones:importar', ['archivo' => $archivo])->assertSuccessful();
    } finally {
        unlink($archivo);
    }

    expect(DB::table('declaraciones_juradas')->count())->toBe(2);
    $this->getJson('/api/declaraciones?anio=2026')
        ->assertOk()
        ->assertJsonPath('paginacion.total', 1)
        ->assertJsonPath('datos.0.codigo_ddjj', '100')
        ->assertJsonPath('fuente.actualizado_al', '2026-10-28')
        ->assertJsonMissingPath('datos.0.tipo_documento_funcionario');

    $this->getJson('/api/declaraciones?entidad=MUNICIPALIDAD%20PROVINCIAL%20DE%20CHICLAYO&anio=2025')
        ->assertOk()
        ->assertJsonPath('datos.0.codigo_ddjj', '101');

    $this->getJson('/api/declaraciones?entidad=MUNICIPALIDAD%20PROVINCIAL%20DE%20LIMA')
        ->assertUnprocessable();
});

test('conserva los datos anteriores si cambia la estructura del CSV', function () {
    DB::table('declaraciones_juradas')->insert([
        'codigo_ddjj' => '200', 'apellido_paterno' => 'PEREZ', 'nombres' => 'ANA',
        'entidad' => 'GOBIERNO REGIONAL LAMBAYEQUE', 'cargo' => 'GERENTE',
        'fecha_presentacion' => '2026-01-02', 'fuente_actualizada_al' => '2026-10-28',
    ]);

    $archivo = tempnam(sys_get_temp_dir(), 'ddjj_test_');
    file_put_contents($archivo, "columna_desconocida\nvalor\n");
    try {
        $this->artisan('declaraciones:importar', ['archivo' => $archivo])->assertFailed();
    } finally {
        unlink($archivo);
    }

    expect(DB::table('declaraciones_juradas')->pluck('codigo_ddjj')->all())->toBe(['200']);
});

test('busca por varias palabras en los datos públicos de la entidad seleccionada', function () {
    $registro = [
        'apellido_paterno' => 'PEREZ', 'apellido_materno' => 'DIAZ', 'nombres' => 'ANA',
        'cargo' => 'GERENTE', 'fecha_presentacion' => '2026-01-02', 'fuente_actualizada_al' => '2026-10-28',
    ];
    DB::table('declaraciones_juradas')->insert([
        ['codigo_ddjj' => '111', 'entidad' => 'GOBIERNO REGIONAL LAMBAYEQUE'] + $registro,
        ['codigo_ddjj' => '112', 'entidad' => 'MUNICIPALIDAD PROVINCIAL DE CHICLAYO'] + $registro,
    ]);

    $this->getJson('/api/declaraciones?q=Gerente%20Ana%20Diaz&anio=2026')
        ->assertOk()
        ->assertJsonPath('paginacion.total', 1)
        ->assertJsonPath('datos.0.codigo_ddjj', '111');

    $this->getJson('/api/declaraciones?q=112')
        ->assertOk()
        ->assertJsonPath('paginacion.total', 0);

    $this->getJson('/api/declaraciones?q=%25')
        ->assertOk()
        ->assertJsonPath('paginacion.total', 0);
});

test('publica la consulta de declaraciones con el mapa y la ruta de la API', function () {
    $this->withoutVite()->get('/declaraciones')
        ->assertOk()
        ->assertSee('Buscar declaraciones')
        ->assertSee('Mapa de obras')
        ->assertSee('data-dji-api="/api/declaraciones"', false);
});
