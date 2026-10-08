param(
    [string]$Route = 'HRD-Karyawan',
    [string]$BaseUrl = 'http://localhost/2024/panel.koperasi-ppt.com'
)

$ErrorActionPreference = 'Stop'
$developmentRoot = Resolve-Path (Join-Path $PSScriptRoot '..\..')
$stateFile = Join-Path $developmentRoot 'tests\browser\.auth\admin.json'

if (-not (Test-Path -LiteralPath $stateFile)) {
    throw "Sesi Admin belum tersedia. Dari root project, jalankan npm --prefix development run browser:auth setelah mengisi E2E_ADMIN_USERNAME dan E2E_ADMIN_PASSWORD."
}

agent-browser --session kjppt-admin state load $stateFile
agent-browser --session kjppt-admin open ("{0}/{1}" -f $BaseUrl.TrimEnd('/'), $Route.TrimStart('/'))
agent-browser --session kjppt-admin wait --load networkidle
agent-browser --session kjppt-admin snapshot -i
