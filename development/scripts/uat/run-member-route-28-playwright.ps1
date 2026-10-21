[CmdletBinding()]
param(
    [ValidateRange(1024, 65535)]
    [int] $Port = 8765,
    [string] $Schema = 'kjppt_auth_2_member_route_28_test_20261016',
    [switch] $OnlyImpersonation,
    [switch] $OnlySignature
)

$ErrorActionPreference = 'Stop'
$repoRoot = (Resolve-Path (Join-Path $PSScriptRoot '..\..\..')).Path
$php = (Get-Command php -ErrorAction Stop).Source
$credentialFile = Join-Path $repoRoot 'development\tests\browser\.auth\member-route-28-credentials.json'
$authFile = Join-Path $repoRoot 'development\tests\browser\.auth\member-route-28-admin.json'
$provisioner = Join-Path $repoRoot 'development\scripts\uat\PrepareMemberRoute28PlaywrightFixture.php'
$permissionSeeder = Join-Path $repoRoot 'development\tests\Access\fixtures\SeedRoleUiPlaywrightFixture.php'
$memberImpersonationSeeder = Join-Path $repoRoot 'development\tests\Access\fixtures\SeedMemberImpersonationPlaywrightFixture.php'
$hrdRouteSeeder = Join-Path $repoRoot 'development\tests\Access\fixtures\SeedHrdRoutePlaywrightFixture.php'
$devServerRouter = Join-Path $repoRoot 'development\scripts\uat\member-route-28-dev-server-router.php'
$serverLogDirectory = Join-Path $repoRoot 'development\test-results\uat'

$fixtureArgs = @("--schema=$Schema")
& $php $provisioner @fixtureArgs
if ($LASTEXITCODE -ne 0) {
    throw 'Validasi fixture disposable gagal.'
}

if (-not (Test-Path -LiteralPath $credentialFile -PathType Leaf)) {
    & $php $provisioner "--schema=$Schema" --apply --confirm=UAT-MEMBER-ROUTE-28-APPLY
    if ($LASTEXITCODE -ne 0) {
        throw 'Fixture disposable gagal disiapkan.'
    }
    & $php $provisioner @fixtureArgs
    if ($LASTEXITCODE -ne 0) {
        throw 'Validasi fixture yang baru disiapkan gagal.'
    }
}

& $php $permissionSeeder "--schema=$Schema"
if ($LASTEXITCODE -ne 0) {
    throw 'Seed permission sintetis untuk suite Role & Akses gagal.'
}

& $php $memberImpersonationSeeder "--schema=$Schema"
if ($LASTEXITCODE -ne 0) {
    throw 'Seed role anggota sintetis untuk Login-as gagal.'
}

if (-not $OnlyImpersonation -and -not $OnlySignature) {
    & $php $hrdRouteSeeder "--schema=$Schema"
    if ($LASTEXITCODE -ne 0) {
        throw 'Seed akun sintetis HRD untuk route test gagal.'
    }
}

$fixtureCredentials = Get-Content -LiteralPath $credentialFile -Raw | ConvertFrom-Json
if (-not ($fixtureCredentials.member_id -match '^\d+$')) {
    throw 'File fixture tidak berisi ID anggota sintetis yang valid.'
}

$listener = [System.Net.Sockets.TcpListener]::new([System.Net.IPAddress]::Loopback, $Port)
try {
    $listener.Start()
} catch {
    throw "Port localhost:$Port sedang digunakan; pilih port lain dengan -Port."
} finally {
    $listener.Stop()
}

$environmentNames = @(
    'DB_NAME',
    'ENV',
    'AUTH_BYPASS_LOGIN_CHALLENGES',
    'baseURL',
    'E2E_BASE_URL',
    'E2E_ADMIN_AUTH_FILE',
    'E2E_ADMIN_CREDENTIALS_FILE',
    'MEMBER_ROUTE_FIXTURE_MEMBER_ID',
    'E2E_NO_PROXY'
)
$previousEnvironment = @{}
foreach ($name in $environmentNames) {
    $previousEnvironment[$name] = [Environment]::GetEnvironmentVariable($name, 'Process')
}

$phpServer = $null
try {
    $env:DB_NAME = $Schema
    $env:ENV = 'development'
    $env:AUTH_BYPASS_LOGIN_CHALLENGES = 'true'
    $env:E2E_BASE_URL = "http://127.0.0.1:$Port"
    $env:baseURL = $env:E2E_BASE_URL
    $env:E2E_ADMIN_AUTH_FILE = $authFile
    $env:E2E_ADMIN_CREDENTIALS_FILE = $credentialFile
    $env:MEMBER_ROUTE_FIXTURE_MEMBER_ID = [string] $fixtureCredentials.member_id
    $env:E2E_NO_PROXY = 'true'

    New-Item -ItemType Directory -Path $serverLogDirectory -Force | Out-Null
    $serverLogStem = Join-Path $serverLogDirectory ('member-route-28-server-' + (Get-Date -Format 'yyyyMMdd-HHmmss'))

    $phpServer = Start-Process -FilePath $php `
        -ArgumentList @('-S', "127.0.0.1:$Port", $devServerRouter) `
        -WorkingDirectory $repoRoot `
        -WindowStyle Hidden `
        -PassThru `
        -RedirectStandardOutput "$serverLogStem.stdout.log" `
        -RedirectStandardError "$serverLogStem.stderr.log"

    $ready = $false
    for ($attempt = 0; $attempt -lt 30; $attempt++) {
        try {
            $response = Invoke-WebRequest -Uri "$env:E2E_BASE_URL/Login" -UseBasicParsing -TimeoutSec 2
            if ($response.StatusCode -eq 200) {
                $ready = $true
                break
            }
        } catch {
            Start-Sleep -Milliseconds 500
        }
    }
    if (-not $ready) {
        throw 'Server PHP lokal tidak siap pada waktu tunggu yang ditentukan.'
    }

    foreach ($assetPath in @('assets/mine/vue.global.js', 'assets/mine/axios.min.js')) {
        $assetResponse = Invoke-WebRequest -Uri "$env:E2E_BASE_URL/$assetPath" -UseBasicParsing -TimeoutSec 5
        if ($assetResponse.StatusCode -ne 200 -or $assetResponse.Headers['Content-Type'] -notmatch 'javascript|ecmascript') {
            throw "Asset JavaScript lokal tidak tersaji dengan benar: $assetPath."
        }
    }

    Write-Host 'Starting Playwright auth setup.'
    & npm.cmd run browser:auth
    $authExitCode = $LASTEXITCODE
    if ($authExitCode -ne 0) {
        throw 'Setup session Playwright Admin sintetis gagal.'
    }

    if ($OnlyImpersonation) {
        Write-Host 'Starting Playwright cooperative member impersonation suite.'
        & npm.cmd run browser:member-impersonation
        if ($LASTEXITCODE -ne 0) {
            throw 'Suite Playwright Login-as anggota gagal.'
        }
        return
    }

    if ($OnlySignature) {
        Write-Host 'Starting Playwright member signature self-service suite.'
        & npm.cmd run browser:member-signature
        if ($LASTEXITCODE -ne 0) {
            throw 'Suite Playwright tanda tangan profil anggota gagal.'
        }
        return
    }

    Write-Host 'Starting Playwright access-role suite.'
    & npm.cmd run browser:access-role
    $roleSuiteExitCode = $LASTEXITCODE
    if ($roleSuiteExitCode -ne 0) {
        throw 'Suite Playwright access-role gagal.'
    }

    Write-Host 'Starting Playwright access-security suite.'
    & npm.cmd run browser:access-security
    $suiteExitCode = $LASTEXITCODE
    if ($suiteExitCode -ne 0) {
        throw 'Suite Playwright access-security gagal.'
    }
} finally {
    if ($null -ne $phpServer -and -not $phpServer.HasExited) {
        Stop-Process -Id $phpServer.Id -Force
    }
    foreach ($name in $environmentNames) {
        [Environment]::SetEnvironmentVariable($name, $previousEnvironment[$name], 'Process')
    }
}
