@echo off
setlocal
cd /d "%~dp0"
if not exist .env (
  copy .env.example .env >nul
  powershell -NoProfile -Command "$rng=[Security.Cryptography.RandomNumberGenerator]::Create(); $appBytes=New-Object byte[] 32; $tokenBytes=New-Object byte[] 32; $rng.GetBytes($appBytes); $rng.GetBytes($tokenBytes); $rng.Dispose(); $app=[BitConverter]::ToString($appBytes).Replace('-','').ToLowerInvariant(); $token=[Convert]::ToBase64String($tokenBytes); (Get-Content .env) -replace 'replace-with-64-character-random-secret',$app -replace 'replace-with-base64-32-byte-key',$token | Set-Content -Encoding ascii .env"
  if errorlevel 1 exit /b 1
  echo .env created with secure random keys. Configure your database and integration credentials.
) else (
  echo .env already exists, leaving it unchanged.
)
if not exist storage\logs mkdir storage\logs
if not exist storage\cache mkdir storage\cache
if not exist storage\uploads mkdir storage\uploads
if not exist storage\generated-images mkdir storage\generated-images
endlocal
