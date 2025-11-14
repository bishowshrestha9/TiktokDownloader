# PowerShell script to download cacert.pem and update php.ini curl.cainfo and openssl.cafile
# Usage: open PowerShell and run: .\scripts\update-php-cacert.ps1
# Adjust $phpIniPath below if php.ini is located elsewhere.

$phpIniPath = 'C:\Users\Dell\Downloads\php-8.4.11-nts-Win32-vs17-x64\php.ini'

if (-not (Test-Path $phpIniPath)) {
    Write-Error "php.ini not found at $phpIniPath. Please update the path in this script and rerun."
    exit 1
}

$phpDir = Split-Path -Parent $phpIniPath
$certDir = Join-Path $phpDir 'extras\ssl'
New-Item -ItemType Directory -Path $certDir -Force | Out-Null

$certFile = Join-Path $certDir 'cacert.pem'

Write-Host "Downloading cacert.pem to $certFile ..."
try {
    Invoke-WebRequest -Uri 'https://curl.se/ca/cacert.pem' -OutFile $certFile -UseBasicParsing -ErrorAction Stop
} catch {
    Write-Error "Failed to download cacert.pem: $_"
    exit 1
}

# Backup php.ini
$timestamp = Get-Date -Format yyyyMMddHHmmss
$backup = "$phpIniPath.bak.$timestamp"
Copy-Item -Path $phpIniPath -Destination $backup -Force
Write-Host "Backed up php.ini to $backup"

# Read php.ini
$content = Get-Content -Path $phpIniPath -Raw -ErrorAction Stop

# Prepare lines
$certFileEscaped = $certFile -replace "\\","\\\\"
$curlLine = "curl.cainfo = \"$certFile\""
$opensslLine = "openssl.cafile = \"$certFile\""

if ($content -match '(?mi)^\s*curl\.cainfo\s*=') {
    Write-Host "Updating existing curl.cainfo value..."
    $content = $content -replace '(?mi)^\s*curl\.cainfo\s*=.*','' + $curlLine
} else {
    Write-Host "Appending curl.cainfo setting..."
    $content = $content + "`r`n" + $curlLine
}

if ($content -match '(?mi)^\s*openssl\.cafile\s*=') {
    Write-Host "Updating existing openssl.cafile value..."
    $content = $content -replace '(?mi)^\s*openssl\.cafile\s*=.*','' + $opensslLine
} else {
    Write-Host "Appending openssl.cafile setting..."
    $content = $content + "`r`n" + $opensslLine
}

Set-Content -Path $phpIniPath -Value $content -Encoding UTF8
Write-Host "Updated php.ini to set curl.cainfo and openssl.cafile to $certFile"
Write-Host "Done. Please restart your web server or PHP service if applicable."