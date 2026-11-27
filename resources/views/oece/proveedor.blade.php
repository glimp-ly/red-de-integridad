<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Consulta Proveedor OECE</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 2rem; background: #f5f7fa; color: #1e293b; }
        .card { background: #fff; padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 6px rgba(0,0,0,.08); max-width: 960px; margin: auto; }
        h1 { color: #1f3864; margin-top: 0; }
        h2 { color: #1f3864; font-size: 1.12rem; border-bottom: 1px solid #e2e8f0; padding-bottom: .35rem; }
        form { display: flex; gap: .5rem; margin-bottom: 1.5rem; }
        input { flex: 1; padding: .6rem; border: 1px solid #cbd5e1; border-radius: 4px; }
        button, .portal-btn { display: inline-block; padding: .6rem 1.1rem; background: #1f3864; color: #fff; border: none; border-radius: 4px; cursor: pointer; text-decoration: none; font-size: .95rem; font-weight: 600; }
        .portal-btn { background: #5a7a2f; margin-top: .75rem; }
        .portal-btn:hover { background: #496524; }
        .error { color: #b00020; background: #fdecea; padding: .8rem; border-radius: 4px; }
        .success { color: #1b5e20; background: #e8f5e9; padding: .8rem; border-radius: 4px; }
        .section { margin-top: 1.25rem; }
        .kv { display: grid; grid-template-columns: 220px 1fr; gap: .35rem .8rem; }
        .kv dt { font-weight: bold; color: #475569; }
        .kv dd { margin: 0; word-break: break-word; }
        table { width: 100%; border-collapse: collapse; margin-top: .75rem; font-size: .92rem; }
        th, td { border: 1px solid #e2e8f0; padding: .5rem .65rem; text-align: left; }
        th { background: #f8fafc; color: #1f3864; }
        .link { color: #1f3864; font-weight: 600; text-decoration: none; }
        .link:hover { text-decoration: underline; }
    </style>
</head>
<body>
<div class="card">
    <h1>Consulta de Proveedor (OECE)</h1>
    <p>Ingrese el RUC, código de proveedor o CUI asociado:</p>
    <form method="GET" action="{{ url('/oece') }}">
        <input type="text" name="cui" placeholder="Ej: 20481446326" value="{{ $cui ?? '' }}" maxlength="30" pattern="[A-Za-z0-9\-]{3,30}" required>
        <button type="submit">Consultar</button>
    </form>

    @if(!empty($error))
        <div class="error">{{ $error }}</div>
    @endif

    @if(isset($data) && is_array($data))
        @php
            $esLista = ($data['tipo_resultado'] ?? 'ficha') === 'lista';
            $rucPrincipal = $esLista
                ? ($data['proveedores'][0]['ruc'] ?? $data['proveedores'][0]['codigo_proveedor'] ?? null)
                : ($data['proveedor']['ruc'] ?? $data['proveedor']['codigo'] ?? $data['cui'] ?? $cui ?? null);
            $rucValido = is_string($rucPrincipal) && (preg_match('/^\d{11}$/', $rucPrincipal) || (preg_match('/^[A-Za-z0-9\-]{8,30}$/', $rucPrincipal) && !preg_match('/^\d{7}$/', $rucPrincipal)));
            $portalOeceUrl = $rucValido
                ? 'https://apps.oece.gob.pe/perfilprov-ui/ficha/' . rawurlencode($rucPrincipal)
                : 'https://apps.oece.gob.pe/perfilprov-ui/';
        @endphp

        <div class="success">{{ $message ?? 'Consulta realizada correctamente.' }}</div>

        @if($esLista)
            <div class="section">
                <h2>Proveedores relacionados ({{ count($data['proveedores'] ?? []) }})</h2>
                <table>
                    <thead>
                        <tr>
                            <th>RUC / Código</th>
                            <th>Razón social</th>
                            <th>Habilitado</th>
                            <th>Apto contratar</th>
                            <th>Entidad</th>
                            <th>Monto</th>
                            <th>Enlaces</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach(($data['proveedores'] ?? []) as $prov)
                            @php
                                $idProv = $prov['ruc'] ?? $prov['codigo_proveedor'] ?? null;
                                $idValido = is_string($idProv) && preg_match('/^[A-Za-z0-9\-]{3,30}$/', $idProv);
                            @endphp
                            <tr>
                                <td>{{ $idProv ?: '-' }}</td>
                                <td>{{ $prov['razon_social'] ?? '-' }}</td>
                                <td>{{ ($prov['habilitado'] ?? false) ? 'Sí' : 'No' }}</td>
                                <td>{{ ($prov['apto_contratar'] ?? false) ? 'Sí' : 'No' }}</td>
                                <td>{{ $prov['entidad_contratante'] ?? '-' }}</td>
                                <td>{{ $prov['monto'] ?? '-' }}</td>
                                <td>
                                    @if($idValido)
                                        <a class="link" href="{{ url('/oece?cui=' . urlencode($idProv)) }}">Ver ficha</a>
                                        @if(!preg_match('/^\d{7}$/', $idProv))
                                            · <a class="link" href="https://apps.oece.gob.pe/perfilprov-ui/ficha/{{ rawurlencode($idProv) }}" target="_blank" rel="noopener noreferrer">Portal OECE</a>
                                        @endif
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="section">
                <h2>Proveedor</h2>
                <dl class="kv">
                    <dt>Razón social</dt><dd>{{ $data['proveedor']['razon_social'] ?? '-' }}</dd>
                    <dt>RUC / Código</dt><dd>{{ $rucPrincipal ?? '-' }}</dd>
                    <dt>Habilitado</dt><dd>{{ ($data['proveedor']['habilitado'] ?? false) ? 'Sí' : 'No' }}</dd>
                    <dt>Apto a contratar</dt><dd>{{ ($data['proveedor']['apto_contratar'] ?? false) ? 'Sí' : 'No' }}</dd>
                    <dt>Emails</dt><dd>{{ implode(', ', $data['proveedor']['emails'] ?? []) ?: '-' }}</dd>
                    <dt>Teléfonos</dt><dd>{{ implode(', ', $data['proveedor']['telefonos'] ?? []) ?: '-' }}</dd>
                    @if(!empty($data['actualizado']))
                        <dt>Actualizado al</dt><dd>{{ $data['actualizado'] }}</dd>
                    @endif
                </dl>
                <a class="portal-btn" href="{{ $portalOeceUrl }}" target="_blank" rel="noopener noreferrer">
                    Ir al portal oficial OECE
                </a>
            </div>

            @if(!empty($data['sunat']))
            <div class="section">
                <h2>Datos SUNAT</h2>
                <dl class="kv">
                    <dt>Estado</dt><dd>{{ $data['sunat']['estado'] ?? '-' }}</dd>
                    <dt>Condición</dt><dd>{{ $data['sunat']['condicion'] ?? '-' }}</dd>
                    <dt>Tipo empresa</dt><dd>{{ $data['sunat']['tipo_empresa'] ?? '-' }}</dd>
                    <dt>Ubicación</dt><dd>{{ trim(($data['sunat']['departamento'] ?? '').' / '.($data['sunat']['provincia'] ?? '').' / '.($data['sunat']['distrito'] ?? ''), ' /') ?: '-' }}</dd>
                </dl>
            </div>
            @endif

            @if(!empty($data['conformacion']))
            <div class="section">
                <h2>Conformación societaria y representantes</h2>
                <dl class="kv">
                    <dt>Código de registro</dt><dd>{{ $data['conformacion']['codigo_registro'] ?? '-' }}</dd>
                    <dt>Personería</dt><dd>{{ $data['conformacion']['personeria'] ?? '-' }}</dd>
                    <dt>Es ejecutor</dt><dd>{{ ($data['conformacion']['es_ejecutor'] ?? false) ? 'Sí' : 'No' }}</dd>
                    <dt>Socios</dt><dd>{{ count($data['conformacion']['socios'] ?? []) }}</dd>
                    <dt>Representantes</dt><dd>{{ count($data['conformacion']['representantes'] ?? []) }}</dd>
                    <dt>Órganos de administración</dt><dd>{{ count($data['conformacion']['organos_administracion'] ?? []) }}</dd>
                </dl>
            </div>
            @endif

            @if(!empty($data['antecedentes']))
            <div class="section">
                <h2>Antecedentes y Sanciones</h2>
                <dl class="kv">
                    <dt>Sanciones</dt><dd>{{ count($data['antecedentes']['sanciones'] ?? []) }}</dd>
                    <dt>Medidas cautelares</dt><dd>{{ count($data['antecedentes']['medidas_cautelares'] ?? []) }}</dd>
                    <dt>Inhab. judiciales</dt><dd>{{ count($data['antecedentes']['inhabilitaciones_judiciales'] ?? []) }}</dd>
                    <dt>Inhab. administrativas</dt><dd>{{ count($data['antecedentes']['inhabilitaciones_administrativas'] ?? []) }}</dd>
                    <dt>Penalidades</dt><dd>{{ count($data['antecedentes']['penalidades'] ?? []) }}</dd>
                </dl>
            </div>
            @endif

            @if(!empty($data['grupos_economicos']))
            <div class="section">
                <h2>Grupos Económicos (SMV)</h2>
                <p>Grupos registrados: {{ count($data['grupos_economicos']) }}</p>
            </div>
            @endif
        @endif
    @endif
</div>
</body>
</html>
