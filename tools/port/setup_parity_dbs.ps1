<#
.SYNOPSIS
  One-time setup for the save-handler comparison tests (tests/web): two empty test databases,
  ayushman_demo_parity_php and ayushman_demo_parity_py, that the demo user may use.

  The tests copy ayushman_demo into both before every case, send the same form to PHP (first copy) and to Django
  (second copy), and compare the rows. The demo database itself is never written by these tests.

  - Asks for the MySQL root password at run time; it is never stored or logged.
  - Grants the demo user (DB_USER in .env) rights on exactly these two databases, nothing else.
  - Safe to run again.
#>
$ErrorActionPreference = 'Stop'
$here = Split-Path -Parent (Split-Path -Parent (Split-Path -Parent $MyInvocation.MyCommand.Path))
$envFile = Join-Path $here '.env'
if (-not (Test-Path $envFile)) { Write-Host 'ERROR: .env missing. Run setup.ps1 first.' -ForegroundColor Red; exit 2 }
$envValues = @{}
Get-Content $envFile | ForEach-Object {
    if ($_ -match '^\s*([A-Za-z_]+)\s*=\s*(.*)$') { $envValues[$Matches[1]] = $Matches[2].Trim().Trim('"', "'") }
}
if ($envValues['DB_NAME'] -ne 'ayushman_demo') { Write-Host 'ERROR: .env DB_NAME must be ayushman_demo.' -ForegroundColor Red; exit 2 }
$dbUser = $envValues['DB_USER']
$dbHost = if ($envValues['DB_HOST']) { $envValues['DB_HOST'] } else { '127.0.0.1' }
if ($dbUser -notmatch '^[A-Za-z0-9_]+$') { Write-Host 'ERROR: unexpected DB_USER in .env.' -ForegroundColor Red; exit 2 }

$mysql = (Get-Command mysql -ErrorAction SilentlyContinue).Source
if (-not $mysql) {
    $candidate = Get-ChildItem 'C:\Program Files\MySQL\MySQL Server *\bin\mysql.exe' -ErrorAction SilentlyContinue |
        Sort-Object { [version]($_.Directory.Parent.Name -replace '^MySQL Server ', '') } -Descending | Select-Object -First 1
    if ($candidate) { $mysql = $candidate.FullName }
}
if (-not $mysql) { Write-Host 'ERROR: mysql.exe not found.' -ForegroundColor Red; exit 2 }

$secure = Read-Host 'MySQL root password (not stored)' -AsSecureString
$env:MYSQL_PWD = [Runtime.InteropServices.Marshal]::PtrToStringAuto([Runtime.InteropServices.Marshal]::SecureStringToBSTR($secure))
try {
    $hosts = @('127.0.0.1', 'localhost')
    $sql = @(
        'CREATE DATABASE IF NOT EXISTS `ayushman_demo_parity_php` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;',
        'CREATE DATABASE IF NOT EXISTS `ayushman_demo_parity_py` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;'
    )
    foreach ($h in $hosts) {
        $exists = "SELECT COUNT(*) FROM mysql.user WHERE user='$dbUser' AND host='$h';" | & $mysql "--host=$dbHost" '--user=root' '--batch' '--skip-column-names'
        if ($LASTEXITCODE -ne 0) { throw 'mysql failed (wrong root password?)' }
        if ([int]$exists -gt 0) {
            $sql += "GRANT ALL PRIVILEGES ON ``ayushman_demo_parity_php``.* TO '$dbUser'@'$h';"
            $sql += "GRANT ALL PRIVILEGES ON ``ayushman_demo_parity_py``.* TO '$dbUser'@'$h';"
        }
    }
    $sql += 'FLUSH PRIVILEGES;'
    ($sql -join "`n") | & $mysql "--host=$dbHost" '--user=root'
    if ($LASTEXITCODE -ne 0) { throw 'mysql failed' }
    Write-Host 'OK: ayushman_demo_parity_php and ayushman_demo_parity_py are ready for the comparison tests.' -ForegroundColor Green
} finally {
    Remove-Item Env:\MYSQL_PWD -ErrorAction SilentlyContinue
}
