$php = "D:\tools\php\php.exe"
$mysqld = "D:\tools\mariadb\mariadb-11.4.5-winx64\bin\mysqld.exe"
$ini = "D:\tools\mariadb\my.ini"
$root = Split-Path -Parent $MyInvocation.MyCommand.Path

$busy = $false
try {
    $client = New-Object System.Net.Sockets.TcpClient
    $client.Connect("127.0.0.1", 3306)
    $client.Close()
    $busy = $true
} catch {
    $busy = $false
}

if (-not $busy) {
    Start-Process -FilePath $mysqld -ArgumentList "--defaults-file=$ini" -WindowStyle Hidden
    Start-Sleep -Seconds 3
}

Set-Location $root
Write-Host "Open http://localhost:8080"
& $php -S localhost:8080 -t public public/router.php
