# One-command setup script for TEFA Polinela E-Commerce (F161)
Write-Host "=== Setup E-Commerce TEFA Polinela ===" -ForegroundColor Cyan

Push-Location "$PSScriptRoot\..\backend"
if (-not (Test-Path ".env")) { Copy-Item ".env.example" ".env" }
composer install --no-interaction
php artisan key:generate --force
php artisan migrate:fresh --seed --force
php artisan db:seed --class=RbacSeeder --force
php artisan storage:link
Pop-Location

Push-Location "$PSScriptRoot\..\frontend"
npm install
npm run build
Pop-Location

Write-Host "=== Setup Selesai ===" -ForegroundColor Green
