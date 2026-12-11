[CmdletBinding()]
param(
    # Optional explicit semantic version, for example: 1.1.4.
    # When omitted, the script increments the patch number automatically.
    [string] $Version
)

$ErrorActionPreference = 'Stop'

$projectRoot = Split-Path -Parent $PSScriptRoot
$envFile = Join-Path $projectRoot '.env'
$releaseDirectory = Join-Path $projectRoot 'release'
$appName = 'Qasr E Zauq'
$appFileName = 'qasre-zauq'

if (-not (Test-Path -LiteralPath $envFile)) {
    throw "Cannot find .env at $envFile"
}

$envContents = Get-Content -LiteralPath $envFile -Raw
if ($envContents -notmatch '(?m)^NATIVEPHP_APP_VERSION="?(?<current>\d+\.\d+\.\d+)"?\s*$') {
    throw 'NATIVEPHP_APP_VERSION must use major.minor.patch format in .env.'
}

$currentVersion = $Matches.current
if ([string]::IsNullOrWhiteSpace($Version)) {
    $parts = $currentVersion.Split('.')
    $Version = '{0}.{1}.{2}' -f $parts[0], $parts[1], ([int] $parts[2] + 1)
}

if ($Version -notmatch '^\d+\.\d+\.\d+$') {
    throw 'Version must use major.minor.patch format, for example 1.1.4.'
}

$updatedEnvContents = [regex]::Replace(
    $envContents,
    '(?m)^NATIVEPHP_APP_VERSION=.*$',
    "NATIVEPHP_APP_VERSION=`"$Version`""
)
$utf8WithoutBom = [System.Text.UTF8Encoding]::new($false)
[System.IO.File]::WriteAllText($envFile, $updatedEnvContents, $utf8WithoutBom)

Write-Host "Building $appName version $Version..." -ForegroundColor Cyan

# NativePHP prepares a complete production copy of the Laravel app, its Composer
# dependencies, compiled frontend assets, icons, and the bundled PHP runtime.
& php artisan native:build win x64
$nativeBuildExitCode = $LASTEXITCODE

$artifactName = "$appName-$Version-setup.exe"
$blockMapName = "$artifactName.blockmap"
$artifactCandidates = @(
    (Join-Path $projectRoot "nativephp\electron\dist\$artifactName"),
    (Join-Path $projectRoot "vendor\nativephp\desktop\resources\electron\dist\$artifactName")
)

$installer = $artifactCandidates | Where-Object { Test-Path -LiteralPath $_ } | Select-Object -First 1

# If NativePHP's normal handoff cannot write to its Electron output directory
# (usually because an older desktop process is holding it open), package the
# already-prepared NativePHP build workspace directly.
if (-not $installer) {
    Write-Warning "NativePHP did not produce $artifactName (exit code $nativeBuildExitCode). Retrying the final Electron packaging step."

    $electronDirectory = Join-Path $projectRoot 'vendor\nativephp\desktop\resources\electron'
    $phpArchive = Get-ChildItem -LiteralPath (Join-Path $projectRoot 'nativephp\binaries\main\win\x64') -File -Filter 'php-*.zip' |
        Select-Object -First 1
    if (-not $phpArchive -or $phpArchive.Name -notmatch '^php-(\d+\.\d+)\.zip$') {
        throw 'Cannot determine the bundled PHP version from nativephp/binaries/main/win/x64.'
    }
    $phpVersion = $Matches[1]

    $env:APP_PATH = $projectRoot
    $env:APP_URL = 'http://localhost:8000'
    $env:NATIVEPHP_BUILD_PATH = Join-Path $projectRoot 'vendor\nativephp\desktop\resources\build'
    $env:NATIVEPHP_PHP_BINARY_PATH = Join-Path $projectRoot 'nativephp\binaries\main'
    $env:NATIVEPHP_PHP_BINARY_VERSION = $phpVersion
    $env:NATIVEPHP_APP_NAME = $appName
    $env:NATIVEPHP_APP_ID = 'com.qasrezauq.desktop'
    $env:NATIVEPHP_APP_VERSION = $Version
    $env:NATIVEPHP_APP_FILENAME = $appFileName
    $env:NATIVEPHP_APP_AUTHOR = $appName
    $env:NATIVEPHP_APP_DESCRIPTION = 'Qasr E Zauq Invoice Management'
    $env:NATIVEPHP_DEEPLINK_SCHEME = 'qasre-zauq'
    $env:NATIVEPHP_UPDATER_ENABLED = 'false'
    $env:NATIVEPHP_UPDATER_CONFIG = '{}'
    $env:NATIVEPHP_NSIS_DELETE_APP_DATA = 'false'
    Remove-Item Env:NATIVEPHP_BUILDING -ErrorAction SilentlyContinue

    Push-Location $electronDirectory
    try {
        & npm.cmd run build:win-x64
        if ($LASTEXITCODE -ne 0) {
            throw "Electron packaging failed with exit code $LASTEXITCODE."
        }
    } finally {
        Pop-Location
    }

    $installer = $artifactCandidates | Where-Object { Test-Path -LiteralPath $_ } | Select-Object -First 1
}

if (-not $installer -or (Get-Item -LiteralPath $installer).Length -eq 0) {
    throw "Build finished without a usable $artifactName installer."
}

New-Item -ItemType Directory -Path $releaseDirectory -Force | Out-Null
$releaseInstaller = Join-Path $releaseDirectory $artifactName
Copy-Item -LiteralPath $installer -Destination $releaseInstaller -Force

$blockMap = Join-Path (Split-Path -Parent $installer) $blockMapName
if (Test-Path -LiteralPath $blockMap) {
    Copy-Item -LiteralPath $blockMap -Destination (Join-Path $releaseDirectory $blockMapName) -Force
}

# Keep the release folder unambiguous: only the newly verified installer and
# its optional block map remain.
Get-ChildItem -LiteralPath $releaseDirectory -File -Filter "$appName-*-setup.exe" |
    Where-Object { $_.Name -ne $artifactName } |
    ForEach-Object { Remove-Item -LiteralPath $_.FullName -Force }
Get-ChildItem -LiteralPath $releaseDirectory -File -Filter "$appName-*-setup.exe.blockmap" |
    Where-Object { $_.Name -ne $blockMapName } |
    ForEach-Object { Remove-Item -LiteralPath $_.FullName -Force }

$releaseFile = Get-Item -LiteralPath $releaseInstaller
Write-Host "Release ready: $($releaseFile.FullName) ($([math]::Round($releaseFile.Length / 1MB, 2)) MB)" -ForegroundColor Green
