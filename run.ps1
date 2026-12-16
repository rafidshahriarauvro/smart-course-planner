# Smart Course Planner - one-click setup and run (XAMPP on Windows)
# What it does:
#   1. Starts MySQL and Apache from XAMPP if they are not running
#   2. Resets the database to clean demo data (schema.sql + seed.sql)
#   3. Copies app/ and demo/ into htdocs
#   4. Opens the full app (login) and the demo search page in the browser
#
# Usage (double-click run.bat is easier):
#   powershell -NoProfile -ExecutionPolicy Bypass -File run.ps1
# Options:
#   -KeepDb     keep current database data (do not reset)
#   -NoBrowser  do not open the browser
#   -NoPause    do not wait for Enter at the end

param(
    [switch]$KeepDb,
    [switch]$NoBrowser,
    [switch]$NoPause
)

$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent $MyInvocation.MyCommand.Path
$Xampp = if ($env:XAMPP_HOME) { $env:XAMPP_HOME } else { 'C:\xampp' }
$mysql = Join-Path $Xampp 'mysql\bin\mysql.exe'
$mysqld = Join-Path $Xampp 'mysql\bin\mysqld.exe'
$httpd = Join-Path $Xampp 'apache\bin\httpd.exe'
$htdocs = Join-Path $Xampp 'htdocs'

function Test-Port([int]$Port) {
    $client = New-Object System.Net.Sockets.TcpClient
    try {
        $task = $client.ConnectAsync('127.0.0.1', $Port)
        return ($task.Wait(700) -and $client.Connected)
    } catch {
        return $false
    } finally {
        $client.Close()
    }
}

function Wait-Port([int]$Port, [int]$Seconds) {
    for ($i = 0; $i -lt $Seconds; $i++) {
        if (Test-Port $Port) { return $true }
        Start-Sleep -Milliseconds 1000
    }
    return $false
}

Write-Host ''
Write-Host '=== Smart Course Planner setup ===' -ForegroundColor Cyan
Write-Host "XAMPP folder: $Xampp"

if (-not (Test-Path $mysql) -or -not (Test-Path $mysqld) -or -not (Test-Path $httpd)) {
    Write-Host 'XAMPP was not found at C:\xampp. Install XAMPP or set XAMPP_HOME.' -ForegroundColor Red
    if (-not $NoPause) { Read-Host 'Press Enter to close' }
    exit 1
}

# 1a. MySQL
if (Test-Port 3306) {
    Write-Host '[1/4] MySQL is already running.' -ForegroundColor Green
} else {
    Write-Host '[1/4] Starting MySQL ...'
    Start-Process -FilePath $mysqld -ArgumentList "--defaults-file=`"$Xampp\mysql\bin\my.ini`"" -WindowStyle Hidden
    if (-not (Wait-Port 3306 40)) {
        Write-Host 'MySQL did not start. Open XAMPP Control Panel and start MySQL, then run again.' -ForegroundColor Red
        if (-not $NoPause) { Read-Host 'Press Enter to close' }
        exit 1
    }
    Write-Host '      MySQL started.' -ForegroundColor Green
}

# 1b. Apache
if (Test-Port 80) {
    Write-Host '[1/4] Apache is already running.' -ForegroundColor Green
} else {
    Write-Host '[1/4] Starting Apache ...'
    Start-Process -FilePath $httpd -WorkingDirectory (Join-Path $Xampp 'apache\bin') -WindowStyle Hidden
    if (-not (Wait-Port 80 20)) {
        Write-Host 'Apache did not start on port 80. Check XAMPP Control Panel (port 80 may be used by another program).' -ForegroundColor Red
        if (-not $NoPause) { Read-Host 'Press Enter to close' }
        exit 1
    }
    Write-Host '      Apache started.' -ForegroundColor Green
}

# 2. Database
$dbExists = $false
try {
    $out = & $mysql -u root -N -B -e "SHOW DATABASES LIKE 'smart_course_planner'" 2>$null
    $dbExists = ($out -eq 'smart_course_planner')
} catch {
    $dbExists = $false
}

if ($dbExists -and $KeepDb) {
    Write-Host '[2/4] Database exists. Keeping current data (-KeepDb).' -ForegroundColor Green
} else {
    Write-Host '[2/4] Loading database (schema.sql + seed.sql) ...'
    $schema = Join-Path $root 'database\schema.sql'
    $seed = Join-Path $root 'database\seed.sql'
    cmd /c "`"$mysql`" -u root < `"$schema`""
    if ($LASTEXITCODE -ne 0) { Write-Host 'schema.sql failed.' -ForegroundColor Red; if (-not $NoPause) { Read-Host 'Press Enter to close' }; exit 1 }
    cmd /c "`"$mysql`" -u root smart_course_planner < `"$seed`""
    if ($LASTEXITCODE -ne 0) { Write-Host 'seed.sql failed.' -ForegroundColor Red; if (-not $NoPause) { Read-Host 'Press Enter to close' }; exit 1 }
    Write-Host '      Database ready: 531 courses, 2060 sections, demo users.' -ForegroundColor Green
}

# 3. Copy files to htdocs
Write-Host '[3/4] Copying app and demo to htdocs ...'
robocopy (Join-Path $root 'app') (Join-Path $htdocs 'smart_course_planner') /MIR /NFL /NDL /NJH /NJS /NP | Out-Null
if ($LASTEXITCODE -ge 8) { Write-Host 'Could not copy app folder to htdocs.' -ForegroundColor Red; if (-not $NoPause) { Read-Host 'Press Enter to close' }; exit 1 }
robocopy (Join-Path $root 'demo') (Join-Path $htdocs 'demo') /MIR /NFL /NDL /NJH /NJS /NP | Out-Null
if ($LASTEXITCODE -ge 8) { Write-Host 'Could not copy demo folder to htdocs.' -ForegroundColor Red; if (-not $NoPause) { Read-Host 'Press Enter to close' }; exit 1 }
Write-Host '      Copied to C:\xampp\htdocs\smart_course_planner and C:\xampp\htdocs\demo' -ForegroundColor Green

# 4. Open browser
$appUrl = 'http://localhost/smart_course_planner/index.php'
$demoUrl = 'http://localhost/demo/search.php'
Write-Host '[4/4] Done.' -ForegroundColor Green
Write-Host ''
Write-Host 'Open these links:' -ForegroundColor Cyan
Write-Host "  Full app : $appUrl"
Write-Host "  Demo     : $demoUrl  (prerequisite page: http://localhost/demo/enroll.php)"
Write-Host ''
Write-Host 'Accounts (password: password123):'
Write-Host '  admin@bracu.ac.bd  (admin)'
Write-Host '  rafid@bracu.ac.bd  (student, has CSE221)'
Write-Host '  araby@bracu.ac.bd  (student, no CSE221)'
Write-Host ''

if (-not $NoBrowser) {
    Start-Process $appUrl
    Start-Process $demoUrl
}

if (-not $NoPause) {
    Read-Host 'Press Enter to close this window (the site stays running in XAMPP)'
}
