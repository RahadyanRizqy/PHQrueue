<#
.SYNOPSIS
    Rebuild dan deploy stack PHQrueue via Podman Compose / Docker Compose.

.DESCRIPTION
    Skrip ini otomatis mendeteksi engine (podman atau docker), memeriksa .env,
    membangun ulang image (nginx + app), membersihkan rule NAT stale di Podman VM
    jika ada, menyalakan ulang seluruh container, dan memverifikasi endpoint /up.

.EXAMPLE
    .\docker\deploy.ps1
    Rebuild image & deploy (otomatis mengaktifkan Cloudflare Tunnel jika CLOUDFLARE_TUNNEL_TOKEN terisi di .env).

.EXAMPLE
    .\docker\deploy.ps1 -NoCache
    Rebuild image tanpa cache lalu deploy.

.EXAMPLE
    .\docker\deploy.ps1 -SkipBuild
    Deploy/restart ulang tanpa rebuild image.

.EXAMPLE
    .\docker\deploy.ps1 -NoCloudflare
    Rebuild & deploy tanpa container Cloudflare Tunnel.

.EXAMPLE
    .\docker\deploy.ps1 -Down
    Hentikan seluruh container stack (data volume MySQL & storage tetap aman).
#>
[CmdletBinding()]
param(
    [ValidateSet('auto', 'podman', 'docker')]
    [string]$Engine = 'auto',

    [switch]$NoCache,

    [switch]$SkipBuild,

    [switch]$WithCloudflare,

    [switch]$NoCloudflare,

    [switch]$Down,

    [switch]$SkipHealthCheck
)

Set-StrictMode -Version Latest
$ErrorActionPreference = 'Stop'

function Write-Step {
    param([string]$Message)
    Write-Host "`n==> $Message" -ForegroundColor Cyan
}

function Write-Info {
    param([string]$Message)
    Write-Host "    $Message" -ForegroundColor Gray
}

function Write-Ok {
    param([string]$Message)
    Write-Host "    [OK] $Message" -ForegroundColor Green
}

function Write-Warn {
    param([string]$Message)
    Write-Host "    [WARN] $Message" -ForegroundColor Yellow
}

function Resolve-ContainerEngine {
    param([string]$Requested)

    if ($Requested -ne 'auto') {
        if (-not (Get-Command $Requested -ErrorAction SilentlyContinue)) {
            throw "Engine '$Requested' tidak ditemukan di PATH."
        }
        return $Requested
    }

    if (Get-Command 'podman' -ErrorAction SilentlyContinue) {
        return 'podman'
    }

    if (Get-Command 'docker' -ErrorAction SilentlyContinue) {
        return 'docker'
    }

    throw "Tidak ditemukan 'podman' maupun 'docker' di PATH. Instal Podman atau Docker terlebih dahulu."
}

function Read-DotEnv {
    param([string]$Path)

    $values = @{}
    if (-not (Test-Path -LiteralPath $Path)) {
        return $values
    }

    foreach ($rawLine in (Get-Content -LiteralPath $Path)) {
        $line = $rawLine.Trim()
        if ([string]::IsNullOrWhiteSpace($line) -or $line.StartsWith('#')) {
            continue
        }

        $eqIndex = $line.IndexOf('=')
        if ($eqIndex -lt 1) {
            continue
        }

        $key = $line.Substring(0, $eqIndex).Trim()
        $val = $line.Substring($eqIndex + 1).Trim()

        if (($val.StartsWith('"') -and $val.EndsWith('"')) -or ($val.StartsWith("'") -and $val.EndsWith("'"))) {
            if ($val.Length -ge 2) {
                $val = $val.Substring(1, $val.Length - 2)
            }
        }

        $values[$key] = $val
    }

    return $values
}

function Invoke-Compose {
    param(
        [string]$ContainerEngine,
        [string[]]$ComposeFiles,
        [string[]]$ComposeArgs
    )

    $allArgs = @('compose')
    foreach ($file in $ComposeFiles) {
        $allArgs += @('-f', $file)
    }
    $allArgs += $ComposeArgs

    Write-Info ("$ContainerEngine " + ($allArgs -join ' '))
    & $ContainerEngine @allArgs
    if ($LASTEXITCODE -ne 0) {
        throw "Perintah '$ContainerEngine $($allArgs -join ' ')' gagal dengan exit code $LASTEXITCODE."
    }
}

function Clear-StalePodmanNatRules {
    param([string]$Port)

    if ($Port -notmatch '^\d+$') {
        return
    }

    $bashCmd = @"
chains=`$(iptables -t nat -S 2>/dev/null | awk '/^-A NETAVARK-DN-.*--dport $Port / {print `$2}' | sort -u)
for c in `$chains; do
    if ! iptables -t nat -S NETAVARK-HOSTPORT-DNAT 2>/dev/null | grep -q "`$c"; then
        iptables -t nat -F "`$c" 2>/dev/null || true
        iptables -t nat -X "`$c" 2>/dev/null || true
        echo "cleaned:`$c"
    fi
done
"@
    $bashCmd = $bashCmd -replace "`r`n", "`n"

    try {
        $output = & podman machine ssh $bashCmd 2>$null
        if ($LASTEXITCODE -eq 0 -and $output) {
            foreach ($line in $output) {
                if ($line -like 'cleaned:*') {
                    Write-Warn "Membersihkan rule NAT stale Podman: $($line.Substring(8))"
                }
            }
        }
    }
    catch {
        # Abaikan jika tidak memakai podman machine (mis. remote Linux host)
    }
}

function Test-HttpHealth {
    param(
        [string]$Url,
        [int]$MaxAttempts = 15,
        [int]$DelaySeconds = 2
    )

    for ($attempt = 1; $attempt -le $MaxAttempts; $attempt++) {
        try {
            $response = Invoke-WebRequest -Uri $Url -Method Head -TimeoutSec 10 -UseBasicParsing -ErrorAction Stop
            if ($response.StatusCode -ge 200 -and $response.StatusCode -lt 400) {
                return $response.StatusCode
            }
        }
        catch {
            if ($attempt -lt $MaxAttempts) {
                Start-Sleep -Seconds $DelaySeconds
            }
        }
    }

    return $null
}

$projectRoot = Split-Path -Parent $PSScriptRoot
Push-Location -LiteralPath $projectRoot

try {
    if ($WithCloudflare -and $NoCloudflare) {
        throw 'Tidak dapat menggunakan -WithCloudflare dan -NoCloudflare bersamaan.'
    }

    $resolvedEngine = Resolve-ContainerEngine -Requested $Engine
    Write-Step "Menggunakan engine: $resolvedEngine"

    if ($resolvedEngine -eq 'podman') {
        & podman info *> $null
        if ($LASTEXITCODE -ne 0) {
            Write-Warn 'Podman Machine belum aktif, mencoba menyalakan podman machine...'
            & podman machine start
            if ($LASTEXITCODE -ne 0) {
                throw 'Gagal menyalakan Podman Machine. Jalankan "podman machine start" secara manual.'
            }
        }
    }

    $envPath = Join-Path $projectRoot '.env'
    $envExamplePath = Join-Path $projectRoot '.env.docker.example'

    if (-not (Test-Path -LiteralPath $envPath)) {
        if (-not (Test-Path -LiteralPath $envExamplePath)) {
            throw 'File .env maupun .env.docker.example tidak ditemukan.'
        }
        Copy-Item -LiteralPath $envExamplePath -Destination $envPath
        Write-Warn 'File .env belum ada — disalin dari .env.docker.example. Sesuaikan password DB & APP_URL di .env bila perlu.'
    }

    $envMap = Read-DotEnv -Path $envPath
    $appPort = if ($envMap.ContainsKey('APP_PORT') -and -not [string]::IsNullOrWhiteSpace($envMap['APP_PORT'])) { $envMap['APP_PORT'] } else { '8080' }
    $appUrl = if ($envMap.ContainsKey('APP_URL')) { $envMap['APP_URL'].TrimEnd('/') } else { '' }
    $cfToken = if ($envMap.ContainsKey('CLOUDFLARE_TUNNEL_TOKEN')) { $envMap['CLOUDFLARE_TUNNEL_TOKEN'] } else { '' }

    $useCloudflare = $false
    if ($WithCloudflare) {
        if ([string]::IsNullOrWhiteSpace($cfToken)) {
            throw 'CLOUDFLARE_TUNNEL_TOKEN di .env masih kosong. Isi token terlebih dahulu atau jalankan tanpa -WithCloudflare.'
        }
        $useCloudflare = $true
    }
    elseif (-not $NoCloudflare -and -not [string]::IsNullOrWhiteSpace($cfToken)) {
        $useCloudflare = $true
    }

    $composeFiles = @('compose.yml')
    if ($useCloudflare) {
        $composeFiles += 'compose.cloudflare.yml'
    }

    $allComposeFiles = @('compose.yml')
    if (Test-Path -LiteralPath (Join-Path $projectRoot 'compose.cloudflare.yml')) {
        $allComposeFiles += 'compose.cloudflare.yml'
    }

    if ($Down) {
        Write-Step 'Menghentikan seluruh stack PHQrueue'
        Invoke-Compose -ContainerEngine $resolvedEngine -ComposeFiles $allComposeFiles -ComposeArgs @('down')
        if ($resolvedEngine -eq 'podman') {
            Clear-StalePodmanNatRules -Port $appPort
        }
        Write-Ok 'Stack berhasil dihentikan (volume data tetap aman).'
        exit 0
    }

    if (-not $SkipBuild) {
        Write-Step 'Membangun ulang image aplikasi (app & nginx)'
        $buildArgs = @('build')
        if ($NoCache) {
            $buildArgs += '--no-cache'
        }
        Invoke-Compose -ContainerEngine $resolvedEngine -ComposeFiles @('compose.yml') -ComposeArgs $buildArgs
    }
    else {
        Write-Step 'Melewati tahap build image (-SkipBuild)'
    }

    $appKey = if ($envMap.ContainsKey('APP_KEY')) { $envMap['APP_KEY'] } else { '' }
    if ([string]::IsNullOrWhiteSpace($appKey)) {
        Write-Step 'APP_KEY masih kosong — membuat APP_KEY baru secara otomatis'
        $generatedKey = (& $resolvedEngine compose -f compose.yml run --rm --no-deps app php artisan key:generate --show | Select-Object -Last 1).Trim()
        if ($LASTEXITCODE -ne 0 -or -not $generatedKey.StartsWith('base64:')) {
            throw 'Gagal membuat APP_KEY otomatis.'
        }

        $envContent = Get-Content -LiteralPath $envPath -Raw
        if ($envContent -match '(?m)^APP_KEY=.*$') {
            $envContent = [regex]::Replace($envContent, '(?m)^APP_KEY=.*$', "APP_KEY=$generatedKey")
        }
        else {
            $envContent = "APP_KEY=$generatedKey`n$envContent"
        }
        Set-Content -LiteralPath $envPath -Value $envContent -NoNewline
        Write-Ok 'APP_KEY berhasil dibuat dan disimpan ke .env'
    }

    Write-Step 'Menghentikan container lama dengan bersih'
    Invoke-Compose -ContainerEngine $resolvedEngine -ComposeFiles $allComposeFiles -ComposeArgs @('down')

    if ($resolvedEngine -eq 'podman') {
        Clear-StalePodmanNatRules -Port $appPort
    }

    $modeLabel = if ($useCloudflare) { 'App + Nginx + MySQL + Cloudflare Tunnel' } else { 'App + Nginx + MySQL (tanpa Cloudflare Tunnel)' }
    Write-Step "Menjalankan stack ($modeLabel)"
    Invoke-Compose -ContainerEngine $resolvedEngine -ComposeFiles $composeFiles -ComposeArgs @('up', '-d')

    Write-Step 'Status container'
    Invoke-Compose -ContainerEngine $resolvedEngine -ComposeFiles $composeFiles -ComposeArgs @('ps')

    if (-not $SkipHealthCheck) {
        Write-Step 'Verifikasi endpoint kesehatan (/up)'
        $localUrl = "http://127.0.0.1:$appPort/up"
        $localStatus = Test-HttpHealth -Url $localUrl -MaxAttempts 15 -DelaySeconds 2
        if ($localStatus) {
            Write-Ok "Lokal ($localUrl) -> HTTP $localStatus"
        }
        else {
            Write-Warn "Endpoint lokal ($localUrl) belum merespons 200 OK. Cek log: $resolvedEngine compose logs -f"
        }

        if ($useCloudflare -and $appUrl -match '^https?://') {
            $publicUrl = "$appUrl/up"
            $publicStatus = Test-HttpHealth -Url $publicUrl -MaxAttempts 10 -DelaySeconds 2
            if ($publicStatus) {
                Write-Ok "Cloudflare ($publicUrl) -> HTTP $publicStatus"
            }
            else {
                Write-Warn "Endpoint publik ($publicUrl) belum merespons 200 OK. Cek log: $resolvedEngine logs --tail 50 phqrueue-cloudflared"
            }
        }
    }

    Write-Host "`nDeploy PHQrueue selesai!" -ForegroundColor Green
    Write-Info "Akses lokal  : http://localhost:$appPort"
    if ($useCloudflare -and -not [string]::IsNullOrWhiteSpace($appUrl)) {
        Write-Info "Akses publik : $appUrl"
    }
}
finally {
    Pop-Location
}
