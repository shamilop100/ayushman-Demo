<#
.SYNOPSIS
  One-time setup for sharing the demo with your partner through a Cloudflare named tunnel (hosting decisions
  Q6-Q12). Run it in your own PowerShell window (it opens the browser and asks questions):

      powershell -ExecutionPolicy Bypass -File tools\hosting\setup_tunnel.ps1

  Needs: a domain of yours (not the client's) already added to your free Cloudflare account.
  It does:
    1. asks the domain; the shared address becomes review.<domain>
    2. cloudflared tunnel login       (browser: pick that domain; saves ~\.cloudflared\cert.pem)
    3. creates the tunnel "ayushman-review" and points review.<domain> at it (a DNS record in Cloudflare)
    4. writes ~\.cloudflared\ayushman-review.yml: review.<domain> -> http://127.0.0.1:8081 (this PC only)
    5. writes REVIEW_HOST (and a Django secret key, if none) into .env
  It does NOT open anything to the internet. share.ps1 does, and only after Cloudflare Access (the email check,
  set up in the Cloudflare dashboard, see the end of this script) is in front of the address.
  Safe to run again.
#>
$ErrorActionPreference = 'Stop'
$demo = Split-Path -Parent (Split-Path -Parent (Split-Path -Parent $MyInvocation.MyCommand.Path))
$envFile = Join-Path $demo '.env'
$tunnelName = 'ayushman-review'
$cfDir = Join-Path $HOME '.cloudflared'
$config = Join-Path $cfDir "$tunnelName.yml"

$cloudflared = (Get-Command cloudflared -ErrorAction SilentlyContinue).Source
if (-not $cloudflared -and (Test-Path 'C:\Program Files (x86)\cloudflared\cloudflared.exe')) {
    $cloudflared = 'C:\Program Files (x86)\cloudflared\cloudflared.exe'
}
if (-not $cloudflared) { Write-Host 'ERROR: cloudflared not installed (winget install Cloudflare.cloudflared).' -ForegroundColor Red; exit 2 }
if (-not (Test-Path $envFile)) { Write-Host 'ERROR: .env missing. Run setup.ps1 first.' -ForegroundColor Red; exit 2 }

# 1. the address
$domain = (Read-Host 'Your domain on Cloudflare (for example example.com, without www)').Trim().ToLower().TrimEnd('.')
if ($domain -notmatch '^([a-z0-9-]+\.)+[a-z]{2,}$') { Write-Host 'ERROR: that does not look like a domain.' -ForegroundColor Red; exit 2 }
if ($domain -match 'ayushman') { Write-Host 'ERROR: use your own domain, not the client''s (decision Q10).' -ForegroundColor Red; exit 2 }
$reviewHost = "review.$domain"
Write-Host "The shared address will be https://$reviewHost/review/" -ForegroundColor Cyan

# 2. login (once)
if (-not (Test-Path (Join-Path $cfDir 'cert.pem'))) {
    Write-Host 'A browser opens: log in to Cloudflare and click your domain to authorise cloudflared.' -ForegroundColor Yellow
    & $cloudflared tunnel login
    if ($LASTEXITCODE -ne 0) { throw 'cloudflared tunnel login failed' }
}

# 3. the tunnel and its DNS record
$list = & $cloudflared tunnel list --output json | ConvertFrom-Json
$tunnel = $list | Where-Object { $_.name -eq $tunnelName } | Select-Object -First 1
if (-not $tunnel) {
    & $cloudflared tunnel create $tunnelName
    if ($LASTEXITCODE -ne 0) { throw 'cloudflared tunnel create failed' }
    $tunnel = (& $cloudflared tunnel list --output json | ConvertFrom-Json) | Where-Object { $_.name -eq $tunnelName } | Select-Object -First 1
}
$id = $tunnel.id
$credentials = Join-Path $cfDir "$id.json"
if (-not (Test-Path $credentials)) { throw "Tunnel credentials $credentials missing: delete the tunnel '$tunnelName' in the Cloudflare dashboard and run this again." }
& $cloudflared tunnel route dns --overwrite-dns $tunnelName $reviewHost
if ($LASTEXITCODE -ne 0) { throw 'cloudflared tunnel route dns failed (is the domain in this Cloudflare account?)' }

# 4. the tunnel's configuration: only review.<domain>, only to this PC's Django
@"
# Written by tools\hosting\setup_tunnel.ps1. The shared address goes to Django on this PC only.
tunnel: $id
credentials-file: $credentials
ingress:
  - hostname: $reviewHost
    service: http://127.0.0.1:8081
  - service: http_status:404
"@ | Set-Content -Path $config -Encoding ascii

# 5. .env: REVIEW_HOST, and a real secret key for Django
$lines = @(Get-Content $envFile | Where-Object { $_ -notmatch '^\s*REVIEW_HOST\s*=' })
$lines += "REVIEW_HOST=$reviewHost"
if (-not ($lines | Where-Object { $_ -match '^\s*DJANGO_SECRET_KEY\s*=\s*\S' })) {
    $bytes = New-Object byte[] 48
    [Security.Cryptography.RandomNumberGenerator]::Create().GetBytes($bytes)
    $lines = @($lines | Where-Object { $_ -notmatch '^\s*DJANGO_SECRET_KEY\s*=' }) + ('DJANGO_SECRET_KEY=' + [Convert]::ToBase64String($bytes))
}
[IO.File]::WriteAllLines($envFile, [string[]]$lines, (New-Object Text.UTF8Encoding $false))   # no BOM

Write-Host ''
Write-Host 'Tunnel ready. Before the first share, put the email check in front of it (Cloudflare dashboard):' -ForegroundColor Green
Write-Host "  1. dash.cloudflare.com -> Zero Trust (first time: pick a team name, the Free plan)"
Write-Host "  2. Access -> Applications -> Add an application -> Self-hosted"
Write-Host "  3. Application domain: $reviewHost   (leave the path empty: the whole site)"
Write-Host "     Session duration: 1 week"
Write-Host "  4. Policy: Action Allow, Include -> Emails -> your email and your partner's email"
Write-Host "  5. Login method: One-time PIN (on by default). Save."
Write-Host ''
Write-Host 'Then share with:  powershell -ExecutionPolicy Bypass -File share.ps1' -ForegroundColor Cyan
Write-Host '(share.ps1 refuses to stay online if the email check is not in front of the address.)'
