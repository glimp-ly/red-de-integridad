# Inicia la API de SEACE Geo como proceso independiente (no depende de la terminal).
$raiz = Split-Path -Parent $MyInvocation.MyCommand.Path
$python = Join-Path $raiz '.venv\Scripts\python.exe'

$existente = Get-NetTCPConnection -LocalPort 8000 -State Listen -ErrorAction SilentlyContinue |
    Select-Object -First 1 -ExpandProperty OwningProcess
if ($existente) {
    Stop-Process -Id $existente -Force
    Write-Output "Detenido proceso anterior (PID $existente)"
}

$logOut = Join-Path $env:TEMP 'seace-api.out.log'
$logErr = Join-Path $env:TEMP 'seace-api.err.log'
$proc = Start-Process -FilePath $python `
    -ArgumentList '-m', 'uvicorn', 'app.main:app', '--host', '127.0.0.1', '--port', '8000' `
    -WorkingDirectory $raiz -WindowStyle Hidden `
    -RedirectStandardOutput $logOut -RedirectStandardError $logErr -PassThru

Start-Sleep -Seconds 2
try {
    $estado = Invoke-RestMethod -Uri 'http://127.0.0.1:8000/api/health' -TimeoutSec 10
    Write-Output "API lista en http://127.0.0.1:8000 (PID $($proc.Id)) - $($estado.status)"
} catch {
    Write-Output "No se pudo verificar la API. Revisa $logErr"
}
