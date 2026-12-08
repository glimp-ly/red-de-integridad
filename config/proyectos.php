<?php

$defaultCaBundle = storage_path('app/certs/gobierno-ca-bundle.pem');

return [
    'cache_segundos' => min(86400, max(60, (int) env('PROYECTOS_CACHE_SEGUNDOS', 86400))),
    'refresh_cooldown_segundos' => max(0, (int) env('PROYECTOS_REFRESH_COOLDOWN', 0)),
    'timeout' => (int) env('PROYECTOS_TIMEOUT', 12),
    'seace_timeout' => (int) env('SEACE_TIMEOUT', 45),
    'consulta_amigable_timeout' => (int) env('PROYECTOS_CONSULTA_AMIGABLE_TIMEOUT', 35),
    'ca_bundle' => env('GOBIERNO_CA_BUNDLE') ?: (is_file($defaultCaBundle) ? $defaultCaBundle : null),
    'proxy' => trim((string) env('GOBIERNO_PROXY', '')) ?: null,
    'ssi_proxy' => trim((string) (env('MEF_SSI_PROXY') ?: env('GOBIERNO_PROXY', ''))) ?: null,
    'consulta_amigable_url' => 'https://apps5.mineco.gob.pe/transparencia',
    'ssi_url' => 'https://ofi5.mef.gob.pe',
    'datos_abiertos_url' => 'https://api.datosabiertos.mef.gob.pe/DatosAbiertos/v1/datastore_search',
    'datos_abiertos_detalle_resource_id' => 'f9cc4ba0-931a-4b70-86c9-eacbd8c68596',
    'fuentes' => [
        'mef' => ['nombre' => 'MEF · Inversión (SSI)', 'url' => 'https://ofi5.mef.gob.pe/ssi/'],
        'seace' => ['nombre' => 'SEACE · Contrataciones', 'url' => 'https://prod2.seace.gob.pe/seacebus-uiwd-pub/buscadorPublico/buscadorPublico.xhtml'],
        'infobras' => ['nombre' => 'Infobras · Ejecución de obra', 'url' => 'https://infobras.contraloria.gob.pe/infobrasweb'],
        'presupuesto' => ['nombre' => 'MEF · Consulta Amigable', 'url' => 'https://apps5.mineco.gob.pe/transparencia/Navegador/default.aspx'],
        'control' => ['nombre' => 'Contraloría · Informes de control', 'url' => 'https://appbp.contraloria.gob.pe/BuscadorCGR/Informes/Avanzado.html'],
        'proveedores' => ['nombre' => 'OECE · Proveedores', 'url' => 'https://apps.oece.gob.pe/perfilprov-ui/'],
        'dji' => ['nombre' => 'Contraloría · Declaraciones de intereses', 'url' => 'https://appdji.contraloria.gob.pe/djic/'],
        'cuaderno' => ['nombre' => 'OECE · Cuaderno de obra', 'url' => 'https://apps.osce.gob.pe/buscador-cuaderno-obra/search'],
    ],
];
