# Start Local MMT Browser Service for Taxivaxi
$rootDir = Split-Path -Parent $PSScriptRoot
Set-Location $rootDir

$env:MMT_PHP_EXE = "C:\xampp\php\php.exe"
if (-not $env:MMT_VISIBLE) { $env:MMT_VISIBLE = "false" }
$servicePort = 49322
$env:MMT_BROWSER_PORT = [string]$servicePort

# Verify Node.js is available
if (-not (Get-Command node -ErrorAction SilentlyContinue)) {
    Write-Error "Node.js is not found in PATH. Please install Node.js (v20+)."
    exit 1
}

# Stop any existing process using the dedicated MMT worker port
$existing = Get-NetTCPConnection -LocalPort $servicePort -ErrorAction SilentlyContinue
if ($existing) {
    $existingProcesses = $existing | Select-Object -ExpandProperty OwningProcess -Unique
    foreach ($procId in $existingProcesses) {
        if ($procId -gt 0) {
            Write-Host "Stopping existing MMT browser service process (PID: $procId)..."
            Stop-Process -Id $procId -Force -ErrorAction SilentlyContinue
        }
    }
    Start-Sleep -Seconds 1
}

# Ensure data directory exists
$dataDir = Join-Path $rootDir "data\mmt-browser"
if (-not (Test-Path $dataDir)) {
    New-Item -ItemType Directory -Path $dataDir -Force | Out-Null
}

$servicePath = Join-Path $rootDir "services\mmt-browser\server.cjs"
Write-Host "Starting Local MMT Browser Service..."

# Launch via cmd /k start to keep window open and visible
Start-Process "cmd.exe" -ArgumentList "/k title Taxivaxi MMT Service && set MMT_PHP_EXE=C:\xampp\php\php.exe && node `"$servicePath`"" -WorkingDirectory $rootDir

# Wait for service to be listening on the dedicated MMT worker port
$timeout = 20
$ready = $false
while ($timeout -gt 0) {
    Start-Sleep -Milliseconds 500
    $conn = Get-NetTCPConnection -LocalPort $servicePort -ErrorAction SilentlyContinue
    if ($conn) {
        $ready = $true
        break
    }
    $timeout--
}

if ($ready) {
    Write-Host "Local MMT Browser Service is successfully running on 127.0.0.1:$servicePort." -ForegroundColor Green
} else {
    Write-Warning "Service launched. Please check if window is running."
}
