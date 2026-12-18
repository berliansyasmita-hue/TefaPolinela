# Single command to run all automated tests (F165)
Write-Host "=== Menjalankan Uji Otomatis Backend (Laravel) ===" -ForegroundColor Cyan
Push-Location "$PSScriptRoot\..\backend"
php artisan test
if ($LASTEXITCODE -ne 0) { Pop-Location; exit $LASTEXITCODE }
Pop-Location

Write-Host "=== Menjalankan Uji Build Frontend (Next.js) ===" -ForegroundColor Cyan
Push-Location "$PSScriptRoot\..\frontend"
npm run build
if ($LASTEXITCODE -ne 0) { Pop-Location; exit $LASTEXITCODE }
Pop-Location

Write-Host "=== Semua Uji Berhasil ===" -ForegroundColor Green
