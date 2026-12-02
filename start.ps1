<#
.SYNOPSIS
  Start the Ayushman DEMO on http://localhost:8081 . Stop it with Ctrl+C in this window.

  The site is being ported from PHP to Python (Django), one area at a time:
  - Django (web\) serves http://127.0.0.1:8081 : the pages already ported, and passes every other address to PHP
  - PHP (admin\, portable PHP 7.4 built-in server) runs behind it on 127.0.0.1:8082
      docroot: demo\admin, router: demo\admin\router.php
      every PHP request is wrapped by demo\admin\demo_guard.php (banner + noindex)
  - both keep the login in PHP's session files in demo\.php-sessions (Django reads them until the login pages are
    ported)
  - both bind to 127.0.0.1 only, never to the network
#>
$ErrorActionPreference = 'Stop'
$here     = Split-Path -Parent $MyInvocation.MyCommand.Path
$php      = Join-Path $here 'tools\php\php.exe'
$python   = Join-Path $here '.venv\Scripts\python.exe'
$docroot  = Join-Path $here 'admin'
$router   = Join-Path $docroot 'router.php'
$guard    = Join-Path $docroot 'demo_guard.php'
$sessions = Join-Path $here '.php-sessions'
$web      = Join-Path $here 'web'

if (-not (Test-Path $php))                    { Write-Host 'ERROR: tools\php\php.exe missing (portable PHP 7.4).' -ForegroundColor Red; exit 2 }
if (-not (Test-Path $python))                 { Write-Host 'ERROR: .venv missing. Run setup.ps1 first.' -ForegroundColor Red; exit 2 }
if (-not (Test-Path (Join-Path $here '.env'))) { Write-Host 'ERROR: .env missing. Run setup.ps1 first.' -ForegroundColor Red; exit 2 }
New-Item -ItemType Directory -Force $sessions | Out-Null

# Start-Process joins the arguments with spaces, so each one is quoted (the demo path contains a space)
$phpArgs = @('-c', (Join-Path $here 'tools\php\php.ini'), '-d', "auto_prepend_file=$guard", '-d', "session.save_path=$sessions")
# share.ps1 sets AYUSHMAN_SHARING: PHP then keeps its notices (with file paths) out of the pages your partner sees
if ($env:AYUSHMAN_SHARING -eq '1') { $phpArgs += @('-d', 'display_errors=Off') }
$phpArgs = ($phpArgs + @('-S', '127.0.0.1:8082', '-t', $docroot, $router)) | ForEach-Object { '"' + $_ + '"' }
$phpProc = Start-Process -FilePath $php -ArgumentList ($phpArgs -join ' ') -WorkingDirectory $docroot -NoNewWindow -PassThru

Write-Host 'Ayushman DEMO on http://localhost:8081/  (status: http://localhost:8081/demo-status)  Ctrl+C to stop' -ForegroundColor Cyan
Write-Host '  Django (ported pages) on 8081, PHP (everything else) on 8082' -ForegroundColor DarkCyan
$env:AYUSHMAN_PHP_UPSTREAM = '127.0.0.1:8082'
$env:AYUSHMAN_PHP_SESSION_DIR = $sessions
try {
    Push-Location $web
    & $python manage.py runserver 127.0.0.1:8081 --noreload
} finally {
    Pop-Location
    if (-not $phpProc.HasExited) { Stop-Process -Id $phpProc.Id -Force }
}
