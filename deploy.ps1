# Portfolio Network - Deployment & Mandatory 4 Health Checks Script (PowerShell)
[Console]::OutputEncoding = [System.Text.Encoding]::UTF8
$OutputEncoding = [System.Text.Encoding]::UTF8

Write-Host "Starting Portfolio Network deployment & 4 mandatory health checks..." -ForegroundColor Cyan
python "$PSScriptRoot\scripts\deploy_lolipop.py"

if ($LASTEXITCODE -eq 0) {
    Write-Host "Deployment and all health checks succeeded!" -ForegroundColor Green
} else {
    Write-Host "Error: Deployment or health check failed." -ForegroundColor Red
    exit $LASTEXITCODE
}
