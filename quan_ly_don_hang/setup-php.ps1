$ErrorActionPreference = 'Stop'
[Net.ServicePointManager]::SecurityProtocol = [Net.SecurityProtocolType]::Tls12

$runtimeDirectory = Join-Path $PSScriptRoot '.runtime\php'
$archivePath = Join-Path $env:TEMP ("orderly-php-8.3-{0}.zip" -f $PID)
$downloadUrl = 'https://windows.php.net/downloads/releases/latest/php-8.3-Win32-vs16-x64-latest.zip'

try {
    New-Item -ItemType Directory -Path $runtimeDirectory -Force | Out-Null
    Write-Host 'Downloading PHP 8.3 from the official PHP for Windows site...'
    Invoke-WebRequest -Uri $downloadUrl -OutFile $archivePath -UseBasicParsing
    Expand-Archive -LiteralPath $archivePath -DestinationPath $runtimeDirectory -Force
    if (-not (Test-Path -LiteralPath (Join-Path $runtimeDirectory 'php.exe'))) {
        throw 'The downloaded PHP archive did not contain php.exe.'
    }
} finally {
    if (Test-Path -LiteralPath $archivePath) {
        Remove-Item -LiteralPath $archivePath -Force
    }
}
