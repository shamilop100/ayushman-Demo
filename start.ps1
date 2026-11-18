<#
.SYNOPSIS
  Start the Ayushman DEMO on http://localhost:8081 (PHP built-in server).
  Stop it with Ctrl+C in this window.

  - docroot: demo\admin, router: demo\admin\router.php
  - every PHP request is wrapped by demo\admin\demo_guard.php (banner + noindex)
  - binds to 127.0.0.1 only, never to the network
#>
$ErrorActionPreference = 'Stop'
$here    = Split-Path -Parent $MyInvocation.MyCommand.Path
$php     = Join-Path $here 'tools\php\php.exe'
$docroot = Join-Path $here 'admin'
$router  = Join-Path $docroot 'router.php'
$guard   = Join-Path $docroot 'demo_guard.php'

if (-not (Test-Path $php))                    { Write-Host 'ERROR: tools\php\php.exe missing (portable PHP 7.4).' -ForegroundColor Red; exit 2 }
if (-not (Test-Path (Join-Path $here '.env'))) { Write-Host 'ERROR: .env missing. Run setup.ps1 first.' -ForegroundColor Red; exit 2 }

Write-Host 'Ayushman DEMO on http://localhost:8081/  (status: http://localhost:8081/demo-status)  Ctrl+C to stop' -ForegroundColor Cyan
& $php -c (Join-Path $here 'tools\php\php.ini') -d "auto_prepend_file=$guard" -S 127.0.0.1:8081 -t $docroot $router
