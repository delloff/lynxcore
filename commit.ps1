param([string]$msg = "")
[Console]::OutputEncoding = [System.Text.Encoding]::UTF8
$OutputEncoding = [System.Text.Encoding]::UTF8
Set-Location $PSScriptRoot

git add .
$diff = git status --porcelain
if (-not $diff) {
    Write-Host "Нечего коммитить - ядро не менялось" -ForegroundColor Yellow
    exit 0
}

$version = "0.0.0"
if (Test-Path version.php) {
    $raw = Get-Content version.php -Raw
    if ($raw -match "return\s+'([0-9]+\.[0-9]+\.[0-9]+)'") { $version = $Matches[1] }
}

if ($msg -eq "") { $msg = "авто-коммит ядра" }
$commitMsg = "v" + $version + ": " + $msg

git commit -m $commitMsg
git push
Write-Host ("OK: " + $commitMsg) -ForegroundColor Green