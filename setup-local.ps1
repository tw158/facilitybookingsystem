param(
    [string]$XamppPath = 'C:\xampp',
    [string]$PhpPath,
    [string]$ComposerPath,
    [string]$AppUrl,
    [string]$DbHost = '127.0.0.1',
    [int]$DbPort = 3306,
    [string]$DbName = 'facility_booking_system',
    [string]$DbUser = 'root',
    [switch]$SeedAdmin
)

$ErrorActionPreference = 'Stop'
$project = $PSScriptRoot
Set-Location -LiteralPath $project
if (-not (Test-Path -LiteralPath (Join-Path $project 'artisan'))) { throw 'Run this script from the Laravel project containing artisan.' }
if (-not (Test-Path -LiteralPath (Join-Path $project '.htaccess')) -or
    -not (Test-Path -LiteralPath (Join-Path $project 'public\.htaccess'))) {
    throw 'Project Apache access files are missing. Restore .htaccess and public/.htaccess before setup.'
}
if (-not $PhpPath) {
    $candidate = Join-Path $XamppPath 'php\php.exe'
    if (Test-Path -LiteralPath $candidate) { $PhpPath = $candidate } else { $PhpPath = (Get-Command php -ErrorAction SilentlyContinue).Source }
}
if (-not $PhpPath -or -not (Test-Path -LiteralPath $PhpPath)) { throw 'PHP was not found. Pass -PhpPath or -XamppPath.' }
if (-not $ComposerPath) { $ComposerPath = (Get-Command composer -ErrorAction SilentlyContinue).Source }
if (-not $ComposerPath -or -not (Test-Path -LiteralPath $ComposerPath)) { throw 'Composer was not found. Install Composer 2, then pass -ComposerPath if needed.' }

$envFile = Join-Path $project '.env'
$newEnv = -not (Test-Path -LiteralPath $envFile)
if ($newEnv) {
    $template = Join-Path $project '.env.example'
    if (-not (Test-Path -LiteralPath $template)) { throw '.env.example is missing.' }
    if (-not $AppUrl) {
        $htdocs = [IO.Path]::GetFullPath((Join-Path $XamppPath 'htdocs')).TrimEnd('\') + '\'
        $fullProject = [IO.Path]::GetFullPath($project)
        if (-not $fullProject.StartsWith($htdocs, [StringComparison]::OrdinalIgnoreCase)) {
            throw 'Pass -AppUrl when the project is outside the selected XAMPP htdocs directory.'
        }
        $relative = $fullProject.Substring($htdocs.Length).Replace('\', '/')
        $AppUrl = 'http://localhost/' + $relative + '/public'
    }
    $uri = [uri]$AppUrl
    if ($uri.Scheme -notin @('http', 'https')) { throw 'AppUrl must be an HTTP or HTTPS URL.' }
    $cookiePath = $uri.AbsolutePath.TrimEnd('/')
    if (-not $cookiePath) { $cookiePath = '/' }
    $sha = [Security.Cryptography.SHA256]::Create()
    $suffix = [BitConverter]::ToString($sha.ComputeHash([Text.Encoding]::UTF8.GetBytes($AppUrl))).Replace('-', '').Substring(0, 10).ToLowerInvariant()
    $values = @{
        'APP_URL' = $AppUrl.TrimEnd('/'); 'SESSION_PATH' = $cookiePath;
        'SESSION_COOKIE' = "facility_booking_${suffix}_session";
        'DB_HOST' = $DbHost; 'DB_PORT' = [string]$DbPort;
        'DB_DATABASE' = $DbName; 'DB_USERNAME' = $DbUser
    }
    $random = [Security.Cryptography.RandomNumberGenerator]::Create()
    try {
        $userBytes = New-Object byte[] 32
        $approvalBytes = New-Object byte[] 32
        $random.GetBytes($userBytes)
        $random.GetBytes($approvalBytes)
    } finally { $random.Dispose() }
    $userToken = [BitConverter]::ToString($userBytes).Replace('-', '').ToLowerInvariant()
    $approvalToken = [BitConverter]::ToString($approvalBytes).Replace('-', '').ToLowerInvariant()
    $sha = [Security.Cryptography.SHA256]::Create()
    try {
        $approvalHash = [BitConverter]::ToString($sha.ComputeHash([Text.Encoding]::UTF8.GetBytes($approvalToken))).Replace('-', '').ToLowerInvariant()
    } finally { $sha.Dispose() }
    $values['BOOKING_API_ENDPOINT'] = $AppUrl.TrimEnd('/') + '/api/bookings'
    $values['USER_BOOKING_SERVICE_TOKEN'] = $userToken
    $values['USER_API_APPROVAL_TOKEN'] = $approvalToken
    $values['USER_API_APPROVAL_TOKEN_HASH'] = $approvalHash
    $content = [IO.File]::ReadAllText($template)
    foreach ($entry in $values.GetEnumerator()) {
        $content = [regex]::Replace($content, "(?m)^$([regex]::Escape($entry.Key))=.*$", "$($entry.Key)=$($entry.Value)")
    }
    $keyBytes = New-Object byte[] 32
    $random = [Security.Cryptography.RandomNumberGenerator]::Create()
    try { $random.GetBytes($keyBytes) } finally { $random.Dispose() }
    $newKey = 'base64:' + [Convert]::ToBase64String($keyBytes)
    $content = [regex]::Replace($content, '(?m)^APP_KEY=.*$', 'APP_KEY=' + $newKey)
    [IO.File]::WriteAllText($envFile, $content)
    Write-Host 'Created .env from the template. Review its DB_PASSWORD and other local settings.'
} else {
    Write-Host 'Using the existing .env without replacing it.'
}

$envText = [IO.File]::ReadAllText($envFile)
if (-not $newEnv -and $envText -notmatch '(?m)^APP_KEY=\S+') {
    throw 'The existing .env has no APP_KEY. Restore its original key; this script will not generate a replacement.'
}

foreach ($relative in @('storage\framework\cache\data', 'storage\framework\sessions', 'storage\framework\views', 'storage\logs', 'bootstrap\cache')) {
    $directory = Join-Path $project $relative
    New-Item -ItemType Directory -Path $directory -Force | Out-Null
    $source = Join-Path $directory ('.setup-write-' + [guid]::NewGuid().ToString('N') + '.tmp')
    $renamed = $source + '.ok'
    try {
        [IO.File]::WriteAllText($source, 'probe')
        Move-Item -LiteralPath $source -Destination $renamed -ErrorAction Stop
        Remove-Item -LiteralPath $renamed -ErrorAction Stop
    } catch {
        throw "Cannot write, rename and remove files in $directory. Check its ACL and file locks. $($_.Exception.Message)"
    }
}

if ($ComposerPath.EndsWith('.phar', [StringComparison]::OrdinalIgnoreCase)) {
    & $PhpPath $ComposerPath install --no-interaction
} else {
    & $ComposerPath install --no-interaction
}
if ($LASTEXITCODE -ne 0) { throw 'Composer install failed.' }

& $PhpPath artisan config:clear --no-interaction
if ($LASTEXITCODE -ne 0) { throw 'Could not reload environment configuration.' }
& $PhpPath artisan migrate --force --no-interaction
if ($LASTEXITCODE -ne 0) { throw 'Database connection or migration failed. Check MariaDB and the DB_ values in .env. Existing data was not reset.' }
if ($SeedAdmin) {
    $adminEmail = Read-Host 'Email for the new administrator'
    if ($adminEmail -notmatch '^[^@\s]+@[^@\s]+\.[^@\s]+$') { throw 'Enter a valid administrator email address.' }
    $securePassword = Read-Host 'Password for the new administrator' -AsSecureString
    $pointer = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($securePassword)
    try {
        $env:SEED_ADMIN_EMAIL = $adminEmail
        $env:SEED_ADMIN_PASSWORD = [Runtime.InteropServices.Marshal]::PtrToStringBSTR($pointer)
        if ($env:SEED_ADMIN_PASSWORD.Length -lt 12) { throw 'Use a password of at least 12 characters.' }
        & $PhpPath artisan db:seed --class=DatabaseSeeder --force --no-interaction
        if ($LASTEXITCODE -ne 0) { throw 'Admin seeding failed.' }
    } finally {
        Remove-Item Env:SEED_ADMIN_PASSWORD -ErrorAction SilentlyContinue
        Remove-Item Env:SEED_ADMIN_EMAIL -ErrorAction SilentlyContinue
        [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($pointer)
    }
}
Write-Host 'Setup complete. Start Apache and MariaDB in XAMPP, then run .\start-local.ps1.'
Write-Host 'start-local.ps1 checks that Apache blocks non-public project files before opening the app.'
if (-not $SeedAdmin) { Write-Host 'To create a first admin safely, run setup-local.ps1 -SeedAdmin.' }
