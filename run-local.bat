@echo off
setlocal
cd /d "%~dp0"
if not exist .env call setup.bat
if not exist .env exit /b 1
if not exist storage\cache mkdir storage\cache
if not exist storage\uploads mkdir storage\uploads
if not exist storage\logs mkdir storage\logs
powershell -NoProfile -Command "$php = (Get-Command php.exe -ErrorAction SilentlyContinue).Source; if (-not $php) { $php = 'C:\xampp\php\php.exe' }; if (-not (Test-Path -LiteralPath $php)) { throw 'PHP was not found. Install PHP or add it to PATH.' }; $worker = Start-Process -FilePath $php -ArgumentList 'cron/worker.php','loop' -WindowStyle Hidden -RedirectStandardOutput 'storage/logs/local-worker.log' -RedirectStandardError 'storage/logs/local-worker-errors.log' -PassThru; try { & $php -d ('session.save_path=' + (Resolve-Path storage/cache)) -d ('upload_tmp_dir=' + (Resolve-Path storage/uploads)) -S localhost:8080 -t public; $serverExit = $LASTEXITCODE } finally { if (-not $worker.HasExited) { Stop-Process -Id $worker.Id } }; exit $serverExit"
