<#
.SYNOPSIS
  Start the Ayushman DEMO on http://localhost:8081 . Stop it with Ctrl+C in this window.

  The site is Python (Django, in web\). It binds to 127.0.0.1 only, never to the network.
  Logins are kept in %LOCALAPPDATA%\ayushman-demo\sessions (outside OneDrive).
  The old PHP site is not part of the demo any more: it is kept in the git tag php-final
  (see docs\python-port\porting-an-area.md).
#>
$ErrorActionPreference = 'Stop'
$here   = Split-Path -Parent $MyInvocation.MyCommand.Path
$python = Join-Path $here '.venv\Scripts\python.exe'
$web    = Join-Path $here 'web'

if (-not (Test-Path $python))                 { Write-Host 'ERROR: .venv missing. Run setup.ps1 first.' -ForegroundColor Red; exit 2 }
if (-not (Test-Path (Join-Path $here '.env'))) { Write-Host 'ERROR: .env missing. Run setup.ps1 first.' -ForegroundColor Red; exit 2 }

Write-Host 'Ayushman DEMO on http://localhost:8081/  (status: http://localhost:8081/demo-status)  Ctrl+C to stop' -ForegroundColor Cyan
try {
    Push-Location $web
    & $python manage.py runserver 127.0.0.1:8081 --noreload
} finally {
    Pop-Location
}
