# Script 1 chạm: Nạp SQL Server ktshop_db -> Chạy 6 Seeder -> Mở máy chủ KT Shop
param(
    [string]$SqlServerInstance = "(localdb)\MSSQLLocalDB",
    [string]$PhpExe = "D:\wamp64\bin\php\php8.3.14\php.exe"
)

$ErrorActionPreference = "Stop"
Set-Location $PSScriptRoot

Write-Host "=== 1. Nap schema goc ktshop_v2_sqlserver.sql vao $SqlServerInstance ===" -ForegroundColor Yellow
sqlcmd -I -S $SqlServerInstance -E -C -i "$PSScriptRoot\ktshop_v2_sqlserver.sql"

Write-Host "=== 2. Nap bang bo sung banners (database/sql/bo_sung_csdl.sql) ===" -ForegroundColor Yellow
sqlcmd -I -S $SqlServerInstance -E -C -i "$PSScriptRoot\database\sql\bo_sung_csdl.sql"

Write-Host "=== 3. Chay 6 Seeder du lieu mau & tao anh SVG ===" -ForegroundColor Yellow
& $PhpExe artisan optimize:clear
& $PhpExe artisan db:seed --force

Write-Host "=== 4. Khoi dong may chu KT Shop tai http://127.0.0.1:8000 ===" -ForegroundColor Green
& $PhpExe artisan serve --host=127.0.0.1 --port=8000
