<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Consulta Proveedor OECE</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 2rem; background: #f5f7fa; }
        .card { background: #fff; padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 6px rgba(0,0,0,.1); max-width: 900px; margin: auto; }
        h1 { color: #1f3864; }
        form { display: flex; gap: .5rem; margin-bottom: 1.5rem; }
        input { flex: 1; padding: .6rem; border: 1px solid #ccc; border-radius: 4px; }
        button { padding: .6rem 1.2rem; background: #1f3864; color: #fff; border: none; border-radius: 4px; cursor: pointer; }
        .error { color: #b00020; background: #fdecea; padding: .8rem; border-radius: 4px; }
        .success { color: #1b5e20; background: #e8f5e9; padding: .8rem; border-radius: 4px; }
        pre { background: #eee; padding: 1rem; border-radius: 4px; overflow: auto; max-height: 500px; }
        .section { margin-top: 1rem; }
        .kv { display: grid; grid-template-columns: 200px 1fr; gap: .3rem .8rem; }
        .kv dt { font-weight: bold; }
    </style>
</head>
<body>
<div class="card">
    <h1>Consulta de Proveedor (OECE)</h1>
    <p>Ingrese el CUI / RUC / identificador del proveedor:</p>
    <form method="GET" action="{{ url('/oece') }}">
        <input type="text" name="cui" placeholder="Ej: 20606551488" value="{{ $cui ?? '' }}" required>
        <button type="submit">Consultar</button>
    </form>

    @if(isset($error))
        <div class="error">{{ $error }}</div>
    @endif

    @if(isset($data))
        <div class="success">{{ $message ?? 'Consulta realizada correctamente.' }}</div>
        <div class="section">
            <h2>Proveedor</h2>
            <dl class="kv">
                <dt>Razón social</dt><dd>{{ $data['proveedor']['razon_social'] ?? '-' }}</dd>
                <dt>RUC/CUI</dt><dd>{{ $data['proveedor']['ruc'] ?? $data['cui'] }}</dd>
                <dt>Habilitado</dt><dd>{{ ($data['proveedor']['habilitado'] ?? false) ? 'Sí' : 'No' }}</dd>
                <dt>Apto a contratar</dt><dd>{{ ($data['proveedor']['apto_contratar'] ?? false) ? 'Sí' : 'No' }}</dd>
                <dt>Emails</dt><dd>{{ implode(', ', $data['proveedor']['emails'] ?? []) ?: '-' }}</dd>
                <dt>Teléfonos</dt><dd>{{ implode(', ', $data['proveedor']['telefonos'] ?? []) ?: '-' }}</dd>
            </dl>
        </div>
        @if(!empty($data['sunat']))
        <div class="section">
            <h2>Datos SUNAT</h2>
            <dl class="kv">
                <dt>Estado</dt><dd>{{ $data['sunat']['estado'] ?? '-' }}</dd>
                <dt>Condición</dt><dd>{{ $data['sunat']['condicion'] ?? '-' }}</dd>
                <dt>Tipo empresa</dt><dd>{{ $data['sunat']['tipo_empresa'] ?? '-' }}</dd>
                <dt>Ubicación</dt><dd>{{ trim(($data['sunat']['departamento'] ?? '').' / '.($data['sunat']['provincia'] ?? '').' / '.($data['sunat']['distrito'] ?? ''), ' /') }}</dd>
            </dl>
        </div>
        @endif
        @if(!empty($data['antecedentes']))
        <div class="section">
            <h2>Antecedentes</h2>
            <dl class="kv">
                <dt>Sanciones</dt><dd>{{ count($data['antecedentes']['sanciones'] ?? []) }}</dd>
                <dt>Medidas cautelares</dt><dd>{{ count($data['antecedentes']['medidas_cautelares'] ?? []) }}</dd>
                <dt>Inhab. judiciales</dt><dd>{{ count($data['antecedentes']['inhabilitaciones_judiciales'] ?? []) }}</dd>
                <dt>Inhab. administrativas</dt><dd>{{ count($data['antecedentes']['inhabilitaciones_administrativas'] ?? []) }}</dd>
                <dt>Penalidades</dt><dd>{{ count($data['antecedentes']['penalidades'] ?? []) }}</dd>
            </dl>
        </div>
        @endif
        <div class="section">
            <h2>JSON completo</h2>
            <pre>{{ json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
        </div>
    @endif
</div>
</body>
</html>
