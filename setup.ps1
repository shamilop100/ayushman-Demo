<#
.SYNOPSIS
  Create / reset the isolated DEMO database for the Ayushman demo.

.DESCRIPTION
  - Creates database `ayushman_demo` and user `ayushman_demo` (random password),
    granting that user rights on ayushman_demo.* ONLY.
  - Loads schema.sql and seed.sql in ONE mysql session, with freshly generated
    random passwords for the demo admin and subscriber users (shown once, on screen).
  - Writes demo\.env (DB_HOST, DB_NAME, DB_USER, DB_PASS, APP_URL, ANTHROPIC_API_KEY).
  - Asks for the MySQL root password at run time. It is never written to disk or logged.

  Safe to re-run. Re-running RESETS the demo data (schema.sql drops and recreates
  the tables) and asks first when the database already holds tables.
  Refuses to run unless the database name is exactly "ayushman_demo".

.PARAMETER Force
  Skip the "database already has tables, reset it?" confirmation.
#>
[CmdletBinding()]
param(
    [string]$DbName = 'ayushman_demo',
    [string]$DbUser = 'ayushman_demo',
    [string]$DbHost = '127.0.0.1',
    [int]$Port = 3306,
    [string]$AppUrl = 'http://localhost:8081/',
    [switch]$Force
)

$ErrorActionPreference = 'Stop'

function Fail([string]$Message) { Write-Host "ERROR: $Message" -ForegroundColor Red; exit 2 }

# ---- hard safety rule: only ever touch ayushman_demo ------------------------
if ($DbName -cne 'ayushman_demo' -or $DbUser -cne 'ayushman_demo') {
    Fail "Refusing to run: database and user must be exactly 'ayushman_demo' (got db='$DbName', user='$DbUser')."
}

$here       = Split-Path -Parent $MyInvocation.MyCommand.Path
$schemaFile = Join-Path $here 'schema.sql'
$seedFile   = Join-Path $here 'seed.sql'
$envFile    = Join-Path $here '.env'
foreach ($f in @($schemaFile, $seedFile)) {
    if (-not (Test-Path $f)) { Fail "Missing $f" }
}

# ---- locate mysql.exe -------------------------------------------------------
$mysql = (Get-Command mysql -ErrorAction SilentlyContinue).Source
if (-not $mysql) {
    $candidate = Get-ChildItem 'C:\Program Files\MySQL\MySQL Server *\bin\mysql.exe' -ErrorAction SilentlyContinue |
        Sort-Object FullName -Descending | Select-Object -First 1
    if ($candidate) { $mysql = $candidate.FullName }
}
if (-not $mysql) { Fail 'mysql.exe not found. Install MySQL or add it to PATH.' }

# ---- helpers ----------------------------------------------------------------
function New-RandomPassword([int]$Length = 20) {
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789'.ToCharArray()
    $rng = [System.Security.Cryptography.RandomNumberGenerator]::Create()
    $bytes = New-Object byte[] $Length
    $rng.GetBytes($bytes)
    -join ($bytes | ForEach-Object { $chars[$_ % $chars.Length] })
}

function Get-Sha256Hex([string]$Text) {
    $sha = [System.Security.Cryptography.SHA256]::Create()
    -join ($sha.ComputeHash([Text.Encoding]::UTF8.GetBytes($Text)) | ForEach-Object { $_.ToString('x2') })
}

# Run SQL text through the mysql client (stdin). Password travels in MYSQL_PWD
# for the child process only, never on the command line.
function Invoke-Mysql([string]$Sql, [switch]$Scalar) {
    $mysqlArgs = @("--host=$DbHost", "--port=$Port", '--user=root', '--default-character-set=utf8mb4')
    if ($Scalar) { $mysqlArgs += @('--batch', '--skip-column-names') }
    $out = $Sql | & $mysql @mysqlArgs 2>&1
    if ($LASTEXITCODE -ne 0) { throw "mysql failed: $($out -join "`n")" }
    $out
}

# ---- root password (runtime only) -------------------------------------------
Write-Host "DEMO setup -> database '$DbName' on ${DbHost}:$Port" -ForegroundColor Cyan
$secure = Read-Host 'MySQL root password (not stored)' -AsSecureString
$bstr   = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($secure)
try {
    $env:MYSQL_PWD = [Runtime.InteropServices.Marshal]::PtrToStringBSTR($bstr)
} finally {
    [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($bstr)
}

try {
    # connectivity + look at what else lives on this server
    $dbs = @(Invoke-Mysql 'SHOW DATABASES;' -Scalar)
    if ($dbs -contains 'ayushman') {
        Write-Warning "A database named 'ayushman' exists on this server. The demo user gets NO rights on it, and this script never touches it."
    }

    # existing demo tables? ask before resetting
    $existing = [int](@(Invoke-Mysql "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='$DbName';" -Scalar)[0])
    if ($existing -gt 0 -and -not $Force) {
        $answer = Read-Host "'$DbName' already has $existing table(s). Re-seeding RESETS all demo data. Continue? (y/N)"
        if ($answer -notmatch '^(y|yes)$') { Write-Host 'Cancelled. Nothing changed.'; exit 1 }
    }

    # reuse the existing demo DB password when .env is already there, else make one
    $dbPass = $null; $anthropic = ''
    if (Test-Path $envFile) {
        foreach ($line in (Get-Content $envFile)) {
            $line = $line.TrimStart([char]0xFEFF).Trim()
            if ($line -match '^DB_PASS=(.+)$') { $dbPass = $Matches[1].Trim('"', "'", ' ') }
            if ($line -match '^ANTHROPIC_API_KEY=(.*)$') { $anthropic = $Matches[1] }
        }
    }
    if (-not $dbPass) { $dbPass = New-RandomPassword 24 }

    $adminPlain = New-RandomPassword 16
    $subPlain   = New-RandomPassword 16

    # 1) database + user + grants (ayushman_demo.* only)
    $q = $dbPass.Replace("'", "''")
    Invoke-Mysql @"
CREATE DATABASE IF NOT EXISTS ``$DbName`` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '$DbUser'@'localhost' IDENTIFIED BY '$q';
CREATE USER IF NOT EXISTS '$DbUser'@'127.0.0.1' IDENTIFIED BY '$q';
ALTER USER '$DbUser'@'localhost' IDENTIFIED BY '$q';
ALTER USER '$DbUser'@'127.0.0.1' IDENTIFIED BY '$q';
GRANT ALL PRIVILEGES ON ``$DbName``.* TO '$DbUser'@'localhost';
GRANT ALL PRIVILEGES ON ``$DbName``.* TO '$DbUser'@'127.0.0.1';
FLUSH PRIVILEGES;
"@ | Out-Null

    # 2) schema + seed in ONE session so @admin_hash / @subscriber_hash survive
    $schemaPath = $schemaFile.Replace('\', '/')
    $seedPath   = $seedFile.Replace('\', '/')
    Invoke-Mysql @"
USE ``$DbName``;
SET @admin_hash      = '$(Get-Sha256Hex $adminPlain)';
SET @subscriber_hash = '$(Get-Sha256Hex $subPlain)';
SOURCE $schemaPath
SOURCE $seedPath
"@ | Out-Null

    # 3) verify the demo user cannot see anything but ayushman_demo
    $grants = @(Invoke-Mysql "SHOW GRANTS FOR '$DbUser'@'localhost';" -Scalar)
    $bad = $grants | Where-Object { $_ -match 'ON \*\.\*' -and $_ -notmatch 'GRANT USAGE ON \*\.\*' }
    if ($bad) { throw "Isolation check failed, demo user has global grants: $($bad -join '; ')" }

    # 4) .env (UTF-8 without BOM)
    $envText = @"
DB_HOST=$DbHost
DB_NAME=$DbName
DB_USER=$DbUser
DB_PASS=$dbPass
APP_URL=$AppUrl
ANTHROPIC_API_KEY=$anthropic
"@
    [IO.File]::WriteAllText($envFile, $envText, (New-Object Text.UTF8Encoding $false))

    $drugCount = (@(Invoke-Mysql "SELECT COUNT(*) FROM ``$DbName``.drug___single_drug;" -Scalar))[0]

    Write-Host ''
    Write-Host "Demo database ready: $DbName ($drugCount drugs seeded). .env written." -ForegroundColor Green
    Write-Host ''
    Write-Host "User site : ${AppUrl}user/"
    Write-Host "Admin site: ${AppUrl}Admin/"
    Write-Host "Status    : ${AppUrl}demo-status"
    Write-Host ''
    Write-Host 'Demo logins (shown ONCE, not saved anywhere - re-run setup.ps1 to get new ones):' -ForegroundColor Yellow
    Write-Host "  admin      demo_admin       $adminPlain"
    Write-Host "  subscriber demo_subscriber  $subPlain"
    Write-Host ''
    if (-not (Get-Command php -ErrorAction SilentlyContinue) -and -not (Test-Path (Join-Path $here 'tools\php\php.exe'))) {
        Write-Host 'PHP is not installed yet (portable PHP 7.4 goes in demo\tools\php).' -ForegroundColor Yellow
    }
}
finally {
    Remove-Item Env:\MYSQL_PWD -ErrorAction SilentlyContinue
}
