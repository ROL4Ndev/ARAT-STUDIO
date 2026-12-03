param(
    [ValidateSet('Base', 'Preparar', 'Servir', 'Procesar', 'Verificar', 'Concurrencia')]
    [string]$Accion = 'Servir',
    [string]$MariaDbRoot = 'C:\xampp\mysql'
)
$ErrorActionPreference = 'Stop'
Set-Location (Join-Path $PSScriptRoot '..')
$private = [IO.Path]::GetFullPath((Join-Path (Get-Location) 'storage\app\private\ensayo-final'))
[IO.Directory]::CreateDirectory($private) | Out-Null
$data = Join-Path $private 'mariadb'
$key = Join-Path $private 'db.key'
if ($Accion -eq 'Base') {
    if (-not (Test-Path -LiteralPath $key)) {
        if (Test-Path -LiteralPath $data) { throw 'Directorio existente sin su clave de ensayo.' }
        [IO.File]::WriteAllText($key, [Guid]::NewGuid().ToString('N'))
    }
    if (-not (Test-Path -LiteralPath $data)) {
        & "$MariaDbRoot\bin\mysql_install_db.exe" "--datadir=$data" '--port=3317' "--password=$([IO.File]::ReadAllText($key))"
        if ($LASTEXITCODE) { throw 'Fallo al inicializar MariaDB de ensayo.' }
    }
    & "$MariaDbRoot\bin\mysqld.exe" --no-defaults "--basedir=$MariaDbRoot" "--datadir=$data" --bind-address=127.0.0.1 --port=3317 --standalone --console
    exit $LASTEXITCODE
}

. "$PSScriptRoot\use-php.ps1"
$env:APP_ENV = 'local'
$env:APP_URL = 'http://127.0.0.1:8017'
$env:APP_CONFIG_CACHE = Join-Path $private 'config-cache.php'
$env:DB_CONNECTION = 'mysql'
$env:DB_URL = ''
$env:DB_HOST = '127.0.0.1'
$env:DB_PORT = '3317'
$env:DB_USERNAME = 'root'
$env:DB_PASSWORD = [IO.File]::ReadAllText($key)
$env:DB_DATABASE = 'arat_ensayo_final'
$env:COMMERCIAL_STORAGE_ROOT = Join-Path $private 'documentos'
$env:SESSION_DRIVER = 'database'
$env:SESSION_COOKIE = 'arat_ensayo_session'
$env:CACHE_STORE = 'database'
$env:APP_MAINTENANCE_DRIVER = 'cache'
$env:APP_MAINTENANCE_STORE = 'database'
$env:QUEUE_CONNECTION = 'sync'
$env:MAIL_MAILER = 'array'
$env:CLIENT_ACCESS_DEMO_ENABLED = 'true'

php tools/preview/demo-database.php $Accion
if ($LASTEXITCODE) { throw 'No se confirmo la base local seleccionada.' }
switch ($Accion) {
    'Servir' { php artisan serve --host=127.0.0.1 --port=8017 --no-reload }
    'Concurrencia' {
        php tests/Integration/MariaDbConcurrency.php --run
        if ($LASTEXITCODE) { throw 'Fallo en concurrencia comercial.' }
        php tests/Integration/DeliverableConcurrency.php --run
    }
    'Procesar' { php artisan commercial:recover --inline }
}
exit $LASTEXITCODE
