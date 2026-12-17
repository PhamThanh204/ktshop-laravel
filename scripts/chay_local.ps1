param(
    [string]$HostAddr = "127.0.0.1",
    [int]$Port = 8000,
    [switch]$ClearCache,
    [switch]$OpenBrowser
)

$ErrorActionPreference = "Stop"
$ProjectRoot = Split-Path -Parent $PSScriptRoot
Set-Location $ProjectRoot

$PhpExe = "D:\wamp64\bin\php\php8.3.14\php.exe"
if (-not (Test-Path $PhpExe)) {
    $cmd = Get-Command php -ErrorAction SilentlyContinue
    if ($null -eq $cmd) {
        Write-Host "[LOI] Khong tim thay PHP 8.3.14 tai D:\wamp64\bin\php\php8.3.14\php.exe hoac trong PATH." -ForegroundColor Red
        exit 1
    }
    $PhpExe = $cmd.Source
}

Write-Host "[KT Shop] Dang dung PHP: $PhpExe" -ForegroundColor Cyan

if ($ClearCache) {
    Write-Host "[KT Shop] Dang xoa cache Laravel..." -ForegroundColor Yellow
    & $PhpExe artisan optimize:clear
}

$Url = "http://${HostAddr}:${Port}"
if ($OpenBrowser) {
    Start-Process $Url
}

Write-Host "[KT Shop] Khoi chay server local tai $Url (nhan Ctrl+C de dung)" -ForegroundColor Green
& $PhpExe artisan serve --host=$HostAddr --port=$Port
