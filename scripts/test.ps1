$ErrorActionPreference = 'Stop'
$projectRoot = Split-Path -Parent $PSScriptRoot
$environmentFile = Join-Path $projectRoot '.env'

if (-not (Test-Path -LiteralPath $environmentFile)) {
    throw 'Crie o arquivo .env a partir de .env.example antes de executar os testes.'
}

$env:APP_ENV = 'testing'
$env:APP_DEBUG = 'false'
$env:BCRYPT_ROUNDS = '4'
$env:CACHE_STORE = 'array'
$env:DB_CONNECTION = 'pgsql'
$env:DB_DATABASE = 'demo_catalogo_test'
$env:DB_URL = ''
$env:MAIL_MAILER = 'array'
$env:QUEUE_CONNECTION = 'sync'
$env:SESSION_DRIVER = 'array'

Push-Location $projectRoot
try {
    & php -d auto_prepend_file=vendor/autoload.php vendor/phpunit/phpunit/phpunit --no-configuration tests/Feature/Api
    if ($LASTEXITCODE -ne 0) {
        exit $LASTEXITCODE
    }
} finally {
    Pop-Location
}
