<#
.SYNOPSIS
  Share the demo with your partner (hosting decision Q9): starts the site and the Cloudflare tunnel together,
  checks that Cloudflare Access (the email check) is in front of the shared address, prints the link, keeps this PC
  awake, and stops everything when you press Ctrl+C.

      powershell -ExecutionPolicy Bypass -File share.ps1          (your domain, with the email check)
      powershell -ExecutionPolicy Bypass -File share.ps1 -Quick   (a random trycloudflare.com link, no email check)

  For the first, run tools\hosting\setup_tunnel.ps1 once and set up Access as it explains. -Quick needs no setup
  and no domain, but anyone who has the link can open it: only the site's own login protects the Drug pages.
  The link changes every time.
  Through the link your partner sees the public site and /review/; the Admin panel answers "Not found" there
  (on this PC, http://localhost:8081 works as always).
#>
param([switch]$Quick)
$ErrorActionPreference = 'Stop'
$here = Split-Path -Parent $MyInvocation.MyCommand.Path
$tunnelName = 'ayushman-review'
$config = Join-Path (Join-Path $HOME '.cloudflared') "$tunnelName.yml"
$logFile = Join-Path $env:TEMP 'ayushman-review-tunnel.log'

$envValues = @{}
Get-Content (Join-Path $here '.env') | ForEach-Object {
    if ($_ -match '^\s*([A-Za-z_]+)\s*=\s*(.*)$') { $envValues[$Matches[1]] = $Matches[2].Trim().Trim('"', "'") }
}
$reviewHost = $envValues['REVIEW_HOST']
if (-not $Quick -and (-not $reviewHost -or -not (Test-Path $config))) {
    Write-Host 'Not set up yet: run  powershell -ExecutionPolicy Bypass -File tools\hosting\setup_tunnel.ps1' -ForegroundColor Red; exit 2
}
$cloudflared = (Get-Command cloudflared -ErrorAction SilentlyContinue).Source
if (-not $cloudflared) { $cloudflared = 'C:\Program Files (x86)\cloudflared\cloudflared.exe' }
if (Get-NetTCPConnection -LocalPort 8081, 8082 -State Listen -ErrorAction SilentlyContinue) {
    Write-Host 'The site is already running (port 8081/8082). Stop it first (Ctrl+C in its window), then run share.ps1.' -ForegroundColor Red
    exit 2
}

Add-Type -Namespace Ayushman -Name Power -MemberDefinition @'
[DllImport("kernel32.dll")] public static extern int SetThreadExecutionState(int flags);
'@
[Net.ServicePointManager]::SecurityProtocol = [Net.SecurityProtocolType]::Tls12

function Get-Status($url) {
    # status code and Location of one request, without following redirects (0 = no answer yet).
    # The host is looked up through Cloudflare's DNS (1.1.1.1): some internet providers' DNS
    # never answers for new trycloudflare.com names, which made a working link look dead.
    $name = ([Uri]$url).Host
    $curlArgs = @('-s', '-o', 'NUL', '-m', '15', '-w', '%{http_code} %{redirect_url}')
    $ip = Resolve-DnsName $name -Server 1.1.1.1 -Type A -DnsOnly -ErrorAction SilentlyContinue |
        Where-Object IPAddress | Select-Object -First 1 -ExpandProperty IPAddress
    if ($ip) { $curlArgs += @('--resolve', "${name}:443:$ip") }
    $out = (& curl.exe @curlArgs $url) -split ' ', 2
    return @([int]$out[0], [string]$out[1])
}

$site = $null; $tunnel = $null
try {
    [void][Ayushman.Power]::SetThreadExecutionState(0x80000001)   # ES_CONTINUOUS | ES_SYSTEM_REQUIRED: no sleep
    $env:AYUSHMAN_SHARING = '1'
    if ($Quick) {
        # the quick tunnel first: its random address must be known before the site starts (pages print it)
        $tunnel = Start-Process $cloudflared -ArgumentList @('tunnel', '--no-autoupdate', '--url', 'http://127.0.0.1:8081') `
            -NoNewWindow -PassThru -RedirectStandardError $logFile
        Write-Host 'Asking Cloudflare for a quick link...' -ForegroundColor DarkCyan
        $reviewHost = $null
        foreach ($i in 1..60) {
            Start-Sleep -Milliseconds 500
            if ($tunnel.HasExited) { throw "cloudflared stopped. Its log: $logFile" }
            $found = Select-String -Path $logFile -Pattern 'https://([a-z0-9-]+\.trycloudflare\.com)' -ErrorAction SilentlyContinue |
                Select-Object -First 1
            if ($found) { $reviewHost = $found.Matches[0].Groups[1].Value; break }
        }
        if (-not $reviewHost) { throw "No quick link from Cloudflare in 30 seconds. Log: $logFile" }
        $env:AYUSHMAN_REVIEW_HOST = $reviewHost
    }
    $site = Start-Process powershell -ArgumentList @('-ExecutionPolicy', 'Bypass', '-File', ('"' + (Join-Path $here 'start.ps1') + '"')) `
        -NoNewWindow -PassThru
    $up = $false
    foreach ($i in 1..60) {
        if ((Get-Status 'http://127.0.0.1:8081/review/')[0] -eq 200) { $up = $true; break }
        Start-Sleep -Milliseconds 500
    }
    if (-not $up) { throw 'The site did not start (see the messages above).' }

    if (-not $Quick) {
        $tunnel = Start-Process $cloudflared -ArgumentList @('tunnel', '--config', ('"' + $config + '"'), 'run', $tunnelName) `
            -NoNewWindow -PassThru -RedirectStandardError $logFile
    }
    Write-Host 'Connecting the tunnel and checking it...' -ForegroundColor DarkCyan
    $verdict = $null
    foreach ($i in 1..40) {
        Start-Sleep -Seconds 3
        if ($tunnel.HasExited) { throw "cloudflared stopped. Its log: $logFile" }
        $status, $location = Get-Status "https://$reviewHost/review/"
        if ($status -in 301, 302, 303, 307 -and $location -match 'cloudflareaccess\.com') { $verdict = 'protected'; break }
        if ($status -eq 200) { $verdict = 'open'; break }
    }
    if ($Quick -and $verdict -eq 'open') {
        # no email check by choice: at least the Admin panel must be closed through the link
        if ((Get-Status "https://$reviewHost/Admin/index.php")[0] -ne 404) { throw 'The Admin panel is reachable through the link. Stopped.' }
        $verdict = 'quick'
    }
    if ($verdict -eq 'open') {
        throw "https://$reviewHost answers WITHOUT the email check. Set up Cloudflare Access first (see tools\hosting\setup_tunnel.ps1). Stopped."
    }
    if ($verdict -notin 'protected', 'quick') { throw "https://$reviewHost did not answer in 2 minutes. Tunnel log: $logFile" }

    Write-Host ''
    Write-Host "SHARING:  https://$reviewHost/review/" -ForegroundColor Green
    if ($Quick) {
        Write-Host '  QUICK LINK: no email check, anyone with the link can open it. Send it only to your partner.' -ForegroundColor Yellow
        Write-Host '  The link changes each time you run share.ps1 -Quick.'
    } else {
        Write-Host '  Only the emails in your Cloudflare Access policy can open it (a one-time code by email).'
    }
    Write-Host '  The site itself then asks for its subscriber login: send your partner the reviewer login.'
    Write-Host '  This PC stays awake while sharing. Press Ctrl+C to stop sharing.' -ForegroundColor Cyan
    while ($true) {
        Start-Sleep -Seconds 2
        if ($tunnel.HasExited) { throw "cloudflared stopped. Its log: $logFile" }
        if ($site.HasExited) { throw 'The site stopped.' }
    }
} catch {
    Write-Host $_.Exception.Message -ForegroundColor Red
} finally {
    if ($tunnel -and -not $tunnel.HasExited) { Stop-Process -Id $tunnel.Id -Force -ErrorAction SilentlyContinue }
    Get-NetTCPConnection -LocalPort 8081, 8082 -State Listen -ErrorAction SilentlyContinue |
        ForEach-Object { Stop-Process -Id $_.OwningProcess -Force -ErrorAction SilentlyContinue }
    if ($site -and -not $site.HasExited) { Stop-Process -Id $site.Id -Force -ErrorAction SilentlyContinue }
    Remove-Item Env:\AYUSHMAN_SHARING, Env:\AYUSHMAN_REVIEW_HOST -ErrorAction SilentlyContinue
    [void][Ayushman.Power]::SetThreadExecutionState(0x80000000)
    Write-Host 'Sharing stopped: the link no longer works.' -ForegroundColor Yellow
}
