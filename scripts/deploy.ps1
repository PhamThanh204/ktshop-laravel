param(
    [Alias("m")]
    [string]$Message = ""
)

$ErrorActionPreference = "Stop"
$ProjectRoot = Split-Path -Parent $PSScriptRoot
Set-Location $ProjectRoot

$PhpExe = "D:\wamp64\bin\php\php8.3.14\php.exe"
if (-not (Test-Path $PhpExe)) {
    $cmd = Get-Command php -ErrorAction SilentlyContinue
    if ($null -ne $cmd) { $PhpExe = $cmd.Source } else { $PhpExe = "" }
}

# 1. Kiem tra cu phap tat ca file PHP da sua / moi tao
if ($PhpExe -ne "") {
    $changedPhp = git status --porcelain | ForEach-Object {
        if ($_.Length -gt 3) { $_.Substring(3).Trim('"') }
    } | Where-Object { $_ -like "*.php" -and (Test-Path $_) }

    if ($changedPhp) {
        Write-Host "[KT Shop] Dang kiem tra cu phap PHP..." -ForegroundColor Cyan
        $hasErr = $false
        foreach ($f in $changedPhp) {
            $out = & $PhpExe -l $f 2>&1
            if ($LASTEXITCODE -ne 0) {
                Write-Host $out -ForegroundColor Red
                $hasErr = $true
            }
        }
        if ($hasErr) {
            Write-Host "[LOI] Co loi cu phap PHP. Da dung deploy." -ForegroundColor Red
            exit 1
        }
        Write-Host "[KT Shop] Kiem tra cu phap PHP: OK" -ForegroundColor Green
    }
}

# 2. Hien thi thay doi & stage file
$status = git status --porcelain
if (-not $status) {
    Write-Host "[KT Shop] Khong co thay doi nao can commit. Kiem tra push..." -ForegroundColor Yellow
    git push origin main
    exit $LASTEXITCODE
}

git status -sb
git add -A

# 3. Chan tuyet doi .env hoac .vercel bi day len GitHub
$staged = git diff --cached --name-only
$blocked = $staged | Where-Object { $_ -match '^(\.env(\.|$)|\.vercel/)' -and $_ -ne '.env.example' }
if ($blocked) {
    Write-Host "[CANH BAO] Phat hien file nhay cam trong staged: $($blocked -join ', '). Da huy stage!" -ForegroundColor Red
    git reset HEAD -- $blocked
    exit 1
}

# 4. Nhap commit message & push len GitHub (Vercel tu dong build & deploy)
if ([string]::IsNullOrWhiteSpace($Message)) {
    $Message = Read-Host "Nhap noi dung cap nhat (Enter de dung mac dinh)"
    if ([string]::IsNullOrWhiteSpace($Message)) {
        $Message = "chore: cap nhat KT Shop ($(Get-Date -Format 'yyyy-MM-dd HH:mm'))"
    }
}

git commit -m $Message
if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }

Write-Host "[KT Shop] Dang day code len GitHub (origin main)..." -ForegroundColor Cyan
git push origin main
if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }

Write-Host ""
Write-Host "[THANH CONG] Da day len GitHub! Vercel se tu dong build & cap nhat sau ~2-3 phut." -ForegroundColor Green
Write-Host "  - Web live : https://ktshop-topaz.vercel.app"
Write-Host "  - Vercel   : https://vercel.com/phamthanh204/ktshop"
Write-Host "  - GitHub   : https://github.com/PhamThanh204/ktshop-laravel"
