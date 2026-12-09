param([string]$kind = "patch")
Set-Location $PSScriptRoot

$raw = Get-Content version.php -Raw
if ($raw -match "return\s+'([0-9]+)\.([0-9]+)\.([0-9]+)'") {
    $ma = [int]$Matches[1]; $mi = [int]$Matches[2]; $pa = [int]$Matches[3]
    if ($kind -eq "major") { $ma++; $mi = 0; $pa = 0 }
    elseif ($kind -eq "minor") { $mi++; $pa = 0 }
    else { $pa++ }
    $new = "$ma.$mi.$pa"
    $raw -replace "(return\s+')[0-9]+\.[0-9]+\.[0-9]+(')", "`${1}$new`${2}" | Set-Content version.php -NoNewline
    Write-Host ("version.php -> " + $new) -ForegroundColor Cyan
    git add version.php
    git commit -m ("bump version to v" + $new)
    git push
} else {
    Write-Host "Не могу прочитать версию из return в version.php" -ForegroundColor Red
}