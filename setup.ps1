<#
.SYNOPSIS
  Create / reset the isolated DEMO database for the Ayushman demo.

.DESCRIPTION
  - Creates database `ayushman_demo` and user `ayushman_demo` (random password),
    granting that user rights on ayushman_demo.* ONLY, and verifies that before
    any schema/seed SQL is run.
  - Loads db\schema.sql and db\seed.sql (streamed, no SOURCE paths) in ONE mysql session,
    with freshly generated random passwords for the demo admin and subscriber users
    (shown once, on screen).
  - Writes demo\.env (DB_HOST, DB_NAME, DB_USER, DB_PASS, APP_URL, ANTHROPIC_API_KEY).
  - Asks for the MySQL root password at run time. It is never written to disk or logged.
  - Only ever connects to a local MySQL server (127.0.0.1 / localhost / ::1).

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

# ---- hard safety rules: only ever touch ayushman_demo, only ever locally ----
if ($DbName -cne 'ayushman_demo' -or $DbUser -cne 'ayushman_demo') {
    Fail "Refusing to run: database and user must be exactly 'ayushman_demo' (got db='$DbName', user='$DbUser')."
}
if ($DbHost -notin @('127.0.0.1', 'localhost', '::1')) {
    Fail "Refusing to run: DbHost must be local (127.0.0.1 / localhost / ::1), got '$DbHost'. The demo never connects to a remote server."
}

$here       = Split-Path -Parent $MyInvocation.MyCommand.Path
$db = Join-Path $here 'db'
$schemaFile = Join-Path $db 'schema.sql'
$seedFile   = Join-Path $db 'seed.sql'
$ncCatFile  = Join-Path $db 'natural_content_categories.sql'
$muNotesFile = Join-Path $db 'medical_uses_notes.sql'
$aiImportFile = Join-Path $db 'ai_import.sql'
$hiddenFile = Join-Path $db 'demo_hidden_drugs.sql'
$envFile    = Join-Path $here '.env'
foreach ($f in @($schemaFile, $seedFile, $ncCatFile, $muNotesFile, $aiImportFile, $hiddenFile)) {
    if (-not (Test-Path $f)) { Fail "Missing $f" }
}

# ---- locate mysql.exe -------------------------------------------------------
$mysql = (Get-Command mysql -ErrorAction SilentlyContinue).Source
if (-not $mysql) {
    $candidate = Get-ChildItem 'C:\Program Files\MySQL\MySQL Server *\bin\mysql.exe' -ErrorAction SilentlyContinue |
        Sort-Object { [version]($_.Directory.Parent.Name -replace '^MySQL Server ', '') } -Descending |
        Select-Object -First 1
    if ($candidate) { $mysql = $candidate.FullName }
}
if (-not $mysql) { Fail 'mysql.exe not found. Install MySQL or add it to PATH.' }

# ---- helpers ----------------------------------------------------------------
# 64-symbol alphabet: 256 % 64 == 0, so mapping random bytes to it has no modulo bias.
$PasswordAlphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789-_'
$PasswordPattern  = '^[A-Za-z0-9_-]+$'

function New-RandomPassword([int]$Length = 20) {
    $rng = [System.Security.Cryptography.RandomNumberGenerator]::Create()
    $bytes = New-Object byte[] $Length
    $rng.GetBytes($bytes)
    -join ($bytes | ForEach-Object { $PasswordAlphabet[$_ % 64] })
}

function Get-Sha256Hex([string]$Text) {
    $sha = [System.Security.Cryptography.SHA256]::Create()
    -join ($sha.ComputeHash([Text.Encoding]::UTF8.GetBytes($Text)) | ForEach-Object { $_.ToString('x2') })
}

# Run SQL text through the mysql client (stdin). The root password travels in
# MYSQL_PWD for the child process only, never on the command line.
function Invoke-Mysql([string]$Sql, [switch]$Scalar) {
    $mysqlArgs = @("--host=$DbHost", "--port=$Port", '--user=root', '--default-character-set=utf8mb4')
    if ($Scalar) { $mysqlArgs += @('--batch', '--skip-column-names') }
    # PowerShell 5.1 turns native stderr into errors under 'Stop'. Relax that for this
    # call only and rely on the exit code (mysql warnings must not abort setup).
    $previous = $ErrorActionPreference
    $ErrorActionPreference = 'Continue'
    try {
        $global:OutputEncoding = New-Object System.Text.UTF8Encoding $false
        $out = $Sql | & $mysql @mysqlArgs 2>&1
        $code = $LASTEXITCODE
    } finally {
        $ErrorActionPreference = $previous
    }
    if ($code -ne 0) { throw "mysql failed (exit $code): $(($out | ForEach-Object { "$_" }) -join "`n")" }
    $out | ForEach-Object { "$_" }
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

    # reuse the demo DB password from an existing .env (if it is the demo's), else make one
    $dbPass = $null; $anthropic = ''
    if (Test-Path $envFile) {
        foreach ($line in (Get-Content $envFile)) {
            $line = $line.TrimStart([char]0xFEFF).Trim()
            if ($line -match '^DB_NAME=(.+)$' -and $Matches[1].Trim('"', "'", ' ') -cne $DbName) {
                Fail "Existing .env points at DB_NAME='$($Matches[1])', not '$DbName'. Refusing to overwrite it; delete or fix .env first."
            }
            if ($line -match '^DB_PASS=(.+)$') { $dbPass = $Matches[1].Trim('"', "'", ' ') }
            if ($line -match '^ANTHROPIC_API_KEY=(.*)$') { $anthropic = $Matches[1] }
        }
    }
    # Only a plain alphabet is ever put into SQL; anything else (edited .env) is replaced.
    if (-not $dbPass -or $dbPass -notmatch $PasswordPattern) { $dbPass = New-RandomPassword 24 }

    $adminPlain = New-RandomPassword 16
    $subPlain   = New-RandomPassword 16

    # 1) database + user + grants (ayushman_demo.* only)
    $userStatements = foreach ($h in @('localhost', '127.0.0.1')) {
        "CREATE USER IF NOT EXISTS '$DbUser'@'$h' IDENTIFIED BY '$dbPass';"
        "ALTER USER '$DbUser'@'$h' IDENTIFIED BY '$dbPass';"
        "GRANT ALL PRIVILEGES ON ``$DbName``.* TO '$DbUser'@'$h';"
    }
    Invoke-Mysql ((@("CREATE DATABASE IF NOT EXISTS ``$DbName`` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;") + $userStatements + 'FLUSH PRIVILEGES;') -join "`n") | Out-Null

    # 2) verify isolation BEFORE any schema/seed SQL runs as root:
    #    for both host variants, every grant except USAGE must be on ayushman_demo.* or on one of the two test
    #    copies tools\port\setup_parity_dbs.ps1 makes for the comparison tests (exact names; never production)
    $allowedDbs = @($DbName, 'ayushman_demo_parity_php', 'ayushman_demo_parity_py')
    foreach ($h in @('localhost', '127.0.0.1')) {
        $offGrants = @(Invoke-Mysql "SHOW GRANTS FOR '$DbUser'@'$h';" -Scalar) |
            Where-Object { $grant = $_; $grant -notmatch '^GRANT USAGE ON \*\.\*' -and
                -not ($allowedDbs | Where-Object { $grant -match ('ON `' + [regex]::Escape($_) + '`\.\*') }) }
        if ($offGrants) { throw "Isolation check failed for '$DbUser'@'$h': unexpected grants: $($offGrants -join '; ')" }
    }

    # 3) schema + seed in ONE session so @admin_hash / @subscriber_hash survive
    $schemaText = [IO.File]::ReadAllText($schemaFile, [Text.Encoding]::UTF8)
    $seedText   = [IO.File]::ReadAllText($seedFile,   [Text.Encoding]::UTF8)
    $ncCatText  = [IO.File]::ReadAllText($ncCatFile,  [Text.Encoding]::UTF8)
    $muNotesText = [IO.File]::ReadAllText($muNotesFile, [Text.Encoding]::UTF8)
    $aiImportText = [IO.File]::ReadAllText($aiImportFile, [Text.Encoding]::UTF8)
    $hiddenText = [IO.File]::ReadAllText($hiddenFile, [Text.Encoding]::UTF8)
    Invoke-Mysql @"
USE ``$DbName``;
SET @admin_hash      = '$(Get-Sha256Hex $adminPlain)';
SET @subscriber_hash = '$(Get-Sha256Hex $subPlain)';
$schemaText
$seedText
$ncCatText
$muNotesText
$aiImportText
$hiddenText
"@ | Out-Null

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
    Write-Host 'Demo logins (shown ONCE, not saved anywhere - to change one: .venv\Scripts\python web\manage.py set_password demo_admin):' -ForegroundColor Yellow
    Write-Host "  admin      demo_admin       $adminPlain"
    Write-Host "  subscriber demo_subscriber  $subPlain"
    Write-Host ''
}
finally {
    Remove-Item Env:\MYSQL_PWD -ErrorAction SilentlyContinue
}
