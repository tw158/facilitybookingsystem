param(
    [string]$XamppPath = 'C:\xampp',
    [string]$PhpPath,
    [switch]$NoBrowser
)

$ErrorActionPreference = 'Stop'
$project = $PSScriptRoot
Set-Location -LiteralPath $project
if (-not $PhpPath) {
    $candidate = Join-Path $XamppPath 'php\php.exe'
    if (Test-Path -LiteralPath $candidate) { $PhpPath = $candidate } else { $PhpPath = (Get-Command php -ErrorAction SilentlyContinue).Source }
}
if (-not $PhpPath -or -not (Test-Path -LiteralPath $PhpPath)) { throw 'PHP was not found. Pass -PhpPath or -XamppPath.' }
if (-not (Test-Path -LiteralPath 'artisan') -or -not (Test-Path -LiteralPath 'vendor\autoload.php')) { throw 'Project dependencies are missing. Run setup-local.ps1 first.' }
if (-not (Test-Path -LiteralPath '.env')) { throw '.env is missing. Run setup-local.ps1 first.' }
$envText = [IO.File]::ReadAllText((Join-Path $project '.env'))
if ($envText -notmatch '(?m)^APP_KEY=\S+') { throw 'APP_KEY is missing from .env. Restore the original key; do not regenerate it for an existing installation.' }
$appUrlMatch = [regex]::Match($envText, '(?m)^APP_URL=(.+)$')
if (-not $appUrlMatch.Success) { throw 'APP_URL is missing from .env.' }
$appUrl = $appUrlMatch.Groups[1].Value.Trim().Trim('"', "'").TrimEnd('/')
if (-not [uri]::IsWellFormedUriString($appUrl, [UriKind]::Absolute)) { throw 'APP_URL is invalid in .env.' }
$appPath = ([uri]$appUrl).AbsolutePath.TrimEnd('/')
if ($appPath.EndsWith('/public', [StringComparison]::OrdinalIgnoreCase)) {
    $repositoryUrl = $appUrl.Substring(0, $appUrl.Length - '/public'.Length)
    $privateCheckUrl = $repositoryUrl + '/README.md'
    try {
        $privateResponse = Invoke-WebRequest -Uri $privateCheckUrl -Method Head -UseBasicParsing -MaximumRedirection 0 -TimeoutSec 10
        throw "Apache exposes non-public project files (HTTP $($privateResponse.StatusCode)). Check the project .htaccess files and Apache AllowOverride."
    } catch {
        $status = if ($_.Exception.Response) { [int]$_.Exception.Response.StatusCode } else { 0 }
        if ($status -notin @(403, 404)) {
            throw "Could not verify that Apache blocks non-public project files at $privateCheckUrl. $($_.Exception.Message)"
        }
    }
}
$cache = Join-Path $project 'bootstrap\cache\config.php'
if ((Test-Path -LiteralPath $cache) -and (Get-Item -LiteralPath $cache).LastWriteTime -lt (Get-Item -LiteralPath '.env').LastWriteTime) {
    throw 'Cached configuration predates .env. Run php artisan config:clear once, then retry.'
}

foreach ($relative in @('storage\framework\cache\data', 'storage\framework\sessions', 'storage\framework\views', 'storage\logs', 'bootstrap\cache')) {
    $directory = Join-Path $project $relative
    if (-not (Test-Path -LiteralPath $directory)) { throw "Required directory missing: $directory. Run setup-local.ps1." }
    $source = Join-Path $directory ('.startup-write-' + [guid]::NewGuid().ToString('N') + '.tmp')
    $renamed = $source + '.ok'
    try {
        [IO.File]::WriteAllText($source, 'probe')
        Move-Item -LiteralPath $source -Destination $renamed -ErrorAction Stop
        Remove-Item -LiteralPath $renamed -ErrorAction Stop
    } catch {
        throw "Cannot write, rename and remove files in $directory. Check its ACL and file locks. $($_.Exception.Message)"
    }
}

& $PhpPath artisan migrate:status --no-interaction | Out-Null
if ($LASTEXITCODE -ne 0) { throw 'Database check failed. Start the correct MariaDB instance and verify DB_HOST, DB_PORT, DB_DATABASE and DB_USERNAME in .env.' }
try {
    $response = Invoke-WebRequest -Uri ($appUrl + '/login') -UseBasicParsing -TimeoutSec 10
    if ($response.StatusCode -ne 200) { throw "HTTP $($response.StatusCode)" }
} catch {
    throw "Apache could not serve $appUrl/login. Start Apache and check APP_URL. $($_.Exception.Message)"
}
Write-Host "Project ready at $appUrl"
if (-not $NoBrowser) { Start-Process $appUrl }
