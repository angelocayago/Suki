# Runs the PHP test suite with the disposable temp directories the tests require.
# Usage (PowerShell, from the project folder):  .\scripts\run-tests.ps1   [extra phpunit args]
$ErrorActionPreference = 'Stop'
Set-Location (Join-Path $PSScriptRoot '..')
$root = Join-Path ([System.IO.Path]::GetTempPath()) ("suki-tests-" + [guid]::NewGuid().ToString('N').Substring(0, 8))
$storage = Join-Path $root 'storage'
foreach ($d in 'app/public','framework/cache/data','framework/sessions','framework/views','framework/testing','logs') {
    New-Item -ItemType Directory -Force -Path (Join-Path $storage $d) | Out-Null
}
$env:LARAVEL_STORAGE_PATH = $storage
foreach ($v in 'SELLER_COMPLAINTS_CHECK_DIR','SELLER_FORM_CHECK_DIR','SELLER_HEADER_CHECK_DIR','SELLER_INBOX_CHECK_DIR','SELLER_PROFILE_CHECK_DIR','SELLER_REPORT_CHECK_DIR','SELLER_RETURNS_CHECK_DIR','SELLER_REVIEWS_CHECK_DIR','SELLER_SALES_CHECK_DIR','SELLER_VOUCHER_CHECK_DIR','SELLER_WALLET_CHECK_DIR','INVENTORY_RENDER_DIR','STOREFRONT_RENDER_DIR') {
    $dir = Join-Path $root $v; New-Item -ItemType Directory -Force -Path $dir | Out-Null
    Set-Item -Path "env:$v" -Value $dir
}
$env:DB_CONNECTION = 'sqlite'; $env:DB_DATABASE = ':memory:'; $env:DB_URL = ''
if (-not $env:APP_KEY) { $env:APP_KEY = 'base64:' + [Convert]::ToBase64String((1..32 | ForEach-Object { Get-Random -Maximum 256 })) }
php -d memory_limit=2G -d upload_max_filesize=6M -d post_max_size=40M -d max_file_uploads=20 vendor/bin/phpunit --no-coverage @args
