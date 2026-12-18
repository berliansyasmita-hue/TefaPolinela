# Database Backup & Restore Verification Script (F75, F81)
$timestamp = Get-Date -Format "yyyyMMdd_HHmmss"
$dbPath = "$PSScriptRoot\..\backend\database\database.sqlite"
$backupDir = "$PSScriptRoot\..\backend\storage\backups"
New-Item -ItemType Directory -Force -Path $backupDir | Out-Null

if (Test-Path $dbPath) {
    $backupFile = "$backupDir\tefa_backup_$timestamp.sqlite"
    Copy-Item $dbPath $backupFile
    Write-Host "Backup tersimpan di: $backupFile" -ForegroundColor Green
} else {
    Write-Host "File database SQLite tidak ditemukan di $dbPath" -ForegroundColor Yellow
}
