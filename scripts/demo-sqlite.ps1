<#
.SYNOPSIS
Menjalankan Okcek memakai cadangan database SQLite lokal untuk demo kampus offline
tanpa mengubah file .env Supabase utama maupun database Supabase live.

.DESCRIPTION
Skrip ini menggunakan environment variable proses sementara agar:
1. File .env utama (koneksi Supabase pgsql) tetap utuh tanpa tersentuh.
2. Basis data demo lokal otomatis dibuat di storage/app/demo-lokal.sqlite.
3. APP_ENV=production dan APP_DEBUG=false aktif sehingga /preview/* nonaktif dan error aman.
4. Migrasi skema + OkcekDemoSeeder (data sintetis 30 hari) otomatis terisi.
5. Build aset Vite dipastikan siap sebelum server lokal 127.0.0.1:8000 dijalankan.

.PARAMETER Port
Port server lokal Laravel (bawaan: 8000).

.PARAMETER Fresh
Buat ulang file SQLite demo dari awal sebelum migrasi dan seeding.

.PARAMETER PrepareOnly
Hanya siapkan file SQLite, migrasi, seeder, dan cek aset tanpa menjalankan php artisan serve.

.EXAMPLE
.\scripts\demo-sqlite.ps1

.EXAMPLE
.\scripts\demo-sqlite.ps1 -Fresh -Port 8000
#>
[CmdletBinding()]
param(
    [ValidateRange(1024, 65535)]
    [int]$Port = 8000,
    [switch]$Fresh,
    [switch]$PrepareOnly
)

$ErrorActionPreference = 'Stop'

$projectRoot = Split-Path -Parent $PSScriptRoot
$sqliteDir = Join-Path $projectRoot 'storage\app'
$sqlitePath = Join-Path $sqliteDir 'demo-lokal.sqlite'
$configCachePath = Join-Path $projectRoot 'bootstrap\cache\config.php'
$viteManifestPath = Join-Path $projectRoot 'public\build\manifest.json'
$envFilePath = Join-Path $projectRoot '.env'

# Simpan nilai env proses sebelumnya agar bisa dipulihkan jika skrip di-dot-source
$envKeys = @(
    'APP_ENV',
    'APP_DEBUG',
    'APP_URL',
    'APP_TIMEZONE',
    'APP_KEY',
    'DB_CONNECTION',
    'DB_DATABASE',
    'DB_URL',
    'DB_FOREIGN_KEYS',
    'SESSION_DRIVER',
    'CACHE_STORE',
    'QUEUE_CONNECTION'
)
$previousEnv = @{}
foreach ($key in $envKeys) {
    $item = Get-Item -Path "Env:$key" -ErrorAction SilentlyContinue
    $previousEnv[$key] = if ($null -ne $item) { $item.Value } else { $null }
}

Push-Location $projectRoot
try {
    if (-not (Get-Command php -ErrorAction SilentlyContinue)) {
        throw 'Perintah "php" tidak ditemukan di PATH. Pastikan PHP 8.2+ terpasang.'
    }

    if (-not (Test-Path $sqliteDir)) {
        New-Item -ItemType Directory -Path $sqliteDir -Force | Out-Null
    }

    if ($Fresh -and (Test-Path $sqlitePath)) {
        Remove-Item -Path $sqlitePath -Force
    }

    if (-not (Test-Path $sqlitePath)) {
        New-Item -ItemType File -Path $sqlitePath -Force | Out-Null
    }

    # Bersihkan cache konfigurasi lama agar override env proses terbaca penuh
    if (Test-Path $configCachePath) {
        & php artisan config:clear --no-interaction
        if ($LASTEXITCODE -ne 0) {
            throw 'Gagal membersihkan cache konfigurasi Laravel.'
        }
    }

    # Pastikan APP_KEY tersedia pada proses tanpa menulis ke file .env
    $hasEnvAppKey = $false
    if (Test-Path $envFilePath) {
        $keyMatch = Select-String -Path $envFilePath -Pattern '^APP_KEY=(.+)$' | Select-Object -First 1
        if ($keyMatch -and -not [string]::IsNullOrWhiteSpace($keyMatch.Matches[0].Groups[1].Value)) {
            $hasEnvAppKey = $true
        }
    }

    if ([string]::IsNullOrWhiteSpace($env:APP_KEY) -and -not $hasEnvAppKey) {
        $randomBytes = New-Object byte[] 32
        [System.Security.Cryptography.RandomNumberGenerator]::Create().GetBytes($randomBytes)
        $env:APP_KEY = 'base64:' + [Convert]::ToBase64String($randomBytes)
    }

    # Override env sementara hanya untuk proses ini (.env Supabase tidak diubah)
    $env:APP_ENV = 'production'
    $env:APP_DEBUG = 'false'
    $env:APP_URL = "http://127.0.0.1:$Port"
    $env:APP_TIMEZONE = 'Asia/Jakarta'
    $env:DB_CONNECTION = 'sqlite'
    $env:DB_DATABASE = $sqlitePath
    $env:DB_URL = 'null'
    $env:DB_FOREIGN_KEYS = 'true'
    $env:SESSION_DRIVER = 'file'
    $env:CACHE_STORE = 'file'
    $env:QUEUE_CONNECTION = 'sync'

    Write-Host '[1/4] Menjalankan migrasi skema pada SQLite lokal...' -ForegroundColor Cyan
    & php artisan migrate --force --no-interaction
    if ($LASTEXITCODE -ne 0) {
        throw 'Migrasi SQLite gagal dijalankan.'
    }

    Write-Host '[2/4] Mengisi data demo sintetis OkcekDemoSeeder (idempoten)...' -ForegroundColor Cyan
    & php artisan db:seed --class=OkcekDemoSeeder --force --no-interaction
    if ($LASTEXITCODE -ne 0) {
        throw 'Seeder demo gagal dijalankan.'
    }

    Write-Host '[3/4] Memastikan aset Vite tersedia...' -ForegroundColor Cyan
    if (-not (Test-Path $viteManifestPath)) {
        if (-not (Get-Command npm -ErrorAction SilentlyContinue)) {
            throw 'Berkas public/build/manifest.json belum ada dan perintah "npm" tidak ditemukan.'
        }

        if (-not (Test-Path (Join-Path $projectRoot 'node_modules'))) {
            & npm install
            if ($LASTEXITCODE -ne 0) {
                throw 'Gagal memasang dependensi npm.'
            }
        }

        & npm run build
        if ($LASTEXITCODE -ne 0) {
            throw 'Gagal membangun aset frontend Vite.'
        }
    }

    Write-Host ''
    Write-Host 'Cadangan SQLite demo kampus siap digunakan (.env utama tetap aman):' -ForegroundColor Green
    Write-Host "  Database : $sqlitePath"
    Write-Host "  URL      : http://127.0.0.1:$Port"
    Write-Host '  Pemilik  : pemilik.demo@okcek.local / password123'
    Write-Host '  Staf     : staf.demo@okcek.local / password123'
    Write-Host ''

    if ($PrepareOnly) {
        Write-Host '[4/4] Mode -PrepareOnly selesai tanpa menjalankan server.' -ForegroundColor Yellow
        return
    }

    Write-Host "[4/4] Menjalankan server Okcek di http://127.0.0.1:$Port (tekan Ctrl+C untuk berhenti)..." -ForegroundColor Cyan
    & php artisan serve --no-reload --host=127.0.0.1 --port=$Port
}
finally {
    foreach ($key in $envKeys) {
        $prev = $previousEnv[$key]
        if ($null -eq $prev) {
            Remove-Item -Path "Env:$key" -ErrorAction SilentlyContinue
        } else {
            Set-Item -Path "Env:$key" -Value $prev
        }
    }
    Pop-Location
}
