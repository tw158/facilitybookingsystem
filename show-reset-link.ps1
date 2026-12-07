$logPath = Join-Path $PSScriptRoot 'storage\logs\laravel.log'

if (-not (Test-Path -LiteralPath $logPath -PathType Leaf)) {
    Write-Output 'Laravel log not found. Submit a local Forgot Password request first.'
    exit 1
}

$contents = Get-Content -LiteralPath $logPath -Raw
$matches = [regex]::Matches($contents, 'https?://[^\s<>"'']+/reset-password/[^\s<>"'']+')
if ($matches.Count -eq 0) {
    Write-Output 'No password reset URL found in the Laravel log.'
    exit 1
}

$latestUrl = $matches[$matches.Count - 1].Value.TrimEnd('.', ',', ';')
Write-Output $latestUrl
Write-Output 'This logged URL may already be expired or used. Keep it private.'
