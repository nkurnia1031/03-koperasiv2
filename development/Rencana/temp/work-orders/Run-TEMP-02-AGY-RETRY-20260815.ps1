$ErrorActionPreference = 'Stop'
$projectRoot = 'D:\Laragon\www\2024\panel.koperasi-ppt.com'
$workOrder = Join-Path $projectRoot 'development\Rencana\temp\work-orders\TEMP-02-AGY-RETRY-20260815.md'
$outputDir = Join-Path $projectRoot 'development\test-results\temp\18b-hris-ess\agy-retry-20260815'
$stdoutPath = Join-Path $outputDir 'agy.stdout.txt'
$logPath = Join-Path $outputDir 'agy.log'

New-Item -ItemType Directory -Path $outputDir -Force | Out-Null
$prompt = Get-Content -LiteralPath $workOrder -Raw
$agyPath = (Get-Command agy.exe).Source
& $agyPath --print $prompt --model gemini-3.7-flash-high --effort high --mode accept-edits --dangerously-skip-permissions --print-timeout 8m --log-file $logPath *> $stdoutPath
$exitCode = $LASTEXITCODE
if ($exitCode -ne 0) {
    throw "AGY exited with code $exitCode. See $stdoutPath"
}
