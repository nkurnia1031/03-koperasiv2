param(
    [Parameter(Mandatory = $true)]
    [string]$Schema
)

$ErrorActionPreference = 'Stop'

if ([string]::IsNullOrWhiteSpace($env:LOCALAPPDATA)) {
    throw 'Penyimpanan lokal UAT tidak tersedia.'
}

$localRoot = Join-Path $env:LOCALAPPDATA 'KJPPT\UAT'
if (-not (Test-Path -LiteralPath $localRoot -PathType Container)) {
    throw 'Fixture lokal Payroll 28B belum diprovision.'
}

$configs = @(Get-ChildItem -LiteralPath $localRoot -File -Filter 'payroll-28b-kjppt_28b_uat_*.json')
if (-not [string]::IsNullOrWhiteSpace($Schema)) {
    if ($Schema -notmatch '^kjppt_28b_uat_[a-z0-9_]{8,48}$') {
        throw 'Nama schema tidak valid untuk fixture Payroll 28B.'
    }
    $configs = @($configs | Where-Object { $_.Name -eq "payroll-28b-$Schema.json" })
}

if ($configs.Count -eq 0) {
    throw 'Konfigurasi fixture Payroll 28B lokal tidak ditemukan.'
}

$configFile = $configs | Sort-Object LastWriteTimeUtc -Descending | Select-Object -First 1
$fixture = Get-Content -LiteralPath $configFile.FullName -Raw | ConvertFrom-Json
if (
    $fixture.task -ne 'PAYROLL-28B' -or
    $fixture.schema -notmatch '^kjppt_28b_uat_[a-z0-9_]{8,48}$' -or
    $fixture.schema -ne $Schema -or
    $configFile.Name -ne "payroll-28b-$Schema.json"
) {
    throw 'Konfigurasi fixture Payroll 28B lokal gagal diverifikasi.'
}

$requiredFields = @(
    'period_id', 'employee_id', 'component_id', 'employee_query',
    'synthetic_amount', 'synthetic_edit_amount', 'admin_auth_file',
    'bendahara_auth_file', 'denied_auth_file'
)
foreach ($field in $requiredFields) {
    if ($null -eq $fixture.$field -or [string]::IsNullOrWhiteSpace([string]$fixture.$field)) {
        throw 'Konfigurasi fixture Payroll 28B lokal belum lengkap.'
    }
}

$developmentRoot = Split-Path -Parent (Split-Path -Parent $PSScriptRoot)
$authRoot = [System.IO.Path]::GetFullPath((Join-Path $developmentRoot 'tests\browser\.auth'))
$directorySeparators = [char[]]@([System.IO.Path]::DirectorySeparatorChar, [System.IO.Path]::AltDirectorySeparatorChar)
$authRootPrefix = $authRoot.TrimEnd($directorySeparators) + [System.IO.Path]::DirectorySeparatorChar
$authEnvironmentNames = @{
    admin_auth_file = 'PAYROLL_UAT_ADMIN_AUTH_FILE'
    bendahara_auth_file = 'PAYROLL_UAT_BENDAHARA_AUTH_FILE'
    denied_auth_file = 'PAYROLL_UAT_DENIED_AUTH_FILE'
}
foreach ($field in @('admin_auth_file', 'bendahara_auth_file', 'denied_auth_file')) {
    $authPath = [System.IO.Path]::GetFullPath((Join-Path $developmentRoot $fixture.$field))
    if (-not $authPath.StartsWith($authRootPrefix, [System.StringComparison]::OrdinalIgnoreCase)) {
        throw 'Path session fixture harus berada di tests/browser/.auth.'
    }
    Set-Item -Path ('Env:' + $authEnvironmentNames[$field]) -Value $fixture.$field
}

# Do not inherit an old opt-in: the caller must confirm the active app connection separately.
Remove-Item Env:PAYROLL_UAT_CONFIRM_DISPOSABLE_SCHEMA -ErrorAction SilentlyContinue
$env:PAYROLL_UAT_PERIOD_ID = [string]$fixture.period_id
$env:PAYROLL_UAT_EMPLOYEE_ID = [string]$fixture.employee_id
$env:PAYROLL_UAT_COMPONENT_ID = [string]$fixture.component_id
$env:PAYROLL_UAT_EMPLOYEE_QUERY = [string]$fixture.employee_query
$env:PAYROLL_UAT_SYNTHETIC_AMOUNT = [string]$fixture.synthetic_amount
$env:PAYROLL_UAT_SYNTHETIC_EDIT_AMOUNT = [string]$fixture.synthetic_edit_amount

Write-Host 'Fixture Payroll 28B dimuat dari penyimpanan lokal; nilai ID dan nominal disembunyikan.'
