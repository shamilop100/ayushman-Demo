<#
.SYNOPSIS
  Copy this PC's ayushman_demo database into the online database (TiDB Cloud). See docs\deploy-render.md.

      powershell -ExecutionPolicy Bypass -File tools\hosting\upload_db.ps1 -DbHost <host> -DbUser <user>

  Running it again REPLACES the online tables with this PC's. This PC's database is only read.
  It asks for the online database password; the password is not stored.
#>
param(
    [Parameter(Mandatory)][string]$DbHost,
    [Parameter(Mandatory)][string]$DbUser,
    [int]$Port = 4000,
    [string]$EnvFile
)
$ErrorActionPreference = 'Stop'
$demo = (Resolve-Path (Join-Path $PSScriptRoot '..\..')).Path
if (-not $EnvFile) { $EnvFile = Join-Path $demo '.env' }
$local = @{}
Get-Content $EnvFile | ForEach-Object {
    if ($_ -match '^\s*([A-Za-z_]+)\s*=\s*(.*)$') { $local[$Matches[1]] = $Matches[2].Trim().Trim('"', "'") }
}
$bin = (Get-ChildItem 'C:\Program Files\MySQL\MySQL Server *\bin' -Directory | Select-Object -Last 1).FullName
if (-not $bin) { throw 'MySQL tools not found.' }

$ssl = @()
if ($DbHost -notin '127.0.0.1', 'localhost') {
    $ca = Join-Path $env:ProgramFiles 'Git\mingw64\etc\ssl\certs\ca-bundle.crt'
    if (-not (Test-Path $ca)) { $ca = Join-Path $env:ProgramFiles 'Git\mingw64\ssl\certs\ca-bundle.crt' }
    if (-not (Test-Path $ca)) { throw 'Certificate list not found (it comes with Git for Windows).' }
    $ssl = @('--ssl-mode=VERIFY_IDENTITY', "--ssl-ca=$ca")
}
$secure = Read-Host 'Online database password (not stored)' -AsSecureString
$online = [Net.NetworkCredential]::new('', $secure).Password

$dump = Join-Path $env:TEMP 'ayushman-upload.sql'
try {
    $env:MYSQL_PWD = $local['DB_PASS']
    & "$bin\mysqldump.exe" "--host=127.0.0.1" "-u$($local['DB_USER'])" --single-transaction --no-tablespaces --set-gtid-purged=OFF `
        --default-character-set=utf8mb4 "--result-file=$dump" ayushman_demo
    if ($LASTEXITCODE) { throw 'Reading this PC''s database failed.' }

    $env:MYSQL_PWD = $online
    $to = @("--host=$DbHost", "--port=$Port", "--user=$DbUser", '--default-character-set=utf8mb4') + $ssl
    & "$bin\mysql.exe" @to -e 'CREATE DATABASE IF NOT EXISTS ayushman_demo CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'
    if ($LASTEXITCODE) { throw 'Connecting to the online database failed.' }
    Write-Host 'Uploading (a few minutes)...'
    & "$bin\mysql.exe" @to ayushman_demo -e "source $($dump -replace '\\', '/')"
    if ($LASTEXITCODE) { throw 'Upload failed.' }
    Write-Host 'Done: the online database now matches this PC.' -ForegroundColor Green
} finally {
    Remove-Item Env:\MYSQL_PWD -ErrorAction SilentlyContinue
    Remove-Item $dump -ErrorAction SilentlyContinue
}
