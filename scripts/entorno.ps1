# Ejecutar en la terminal actual con: . .\scripts\entorno.ps1
$koraRoot = Split-Path -Parent $PSScriptRoot
$koraPhpDir = Join-Path 'C:\laragon\bin\php' 'php-8.4.12-nts-Win32-vs17-x64'
if (-not (Test-Path -LiteralPath (Join-Path $koraPhpDir 'php.exe'))) {
    throw 'No se encontró PHP 8.4.12 de Laragon.'
}

$env:PHP_INI_SCAN_DIR = Join-Path $koraRoot '.kora\php'
$koraNodeDir = Join-Path $koraRoot 'node_modules\node\bin'
$env:Path = "$koraNodeDir;$koraPhpDir;$env:Path"
$env:COMPOSER_HOME = Join-Path $koraRoot '.kora\local\composer'
$env:npm_config_cache = Join-Path $koraRoot '.kora\local\npm'
