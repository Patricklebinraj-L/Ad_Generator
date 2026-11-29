@echo off
setlocal
cd /d "%~dp0"
if not exist .env (
  copy .env.example .env >nul
  powershell -NoProfile -Command "$a=[Convert]::ToHexString([Security.Cryptography.RandomNumberGenerator]::GetBytes(32)).ToLower(); $b=[Convert]::ToBase64String([Security.Cryptography.RandomNumberGenerator]::GetBytes(32)); (Get-Content .env) -replace 'replace-with-64-character-random-secret',$a -replace 'replace-with-base64-32-byte-key',$b | Set-Content .env"
  echo .env created with secure random keys. Configure your database and integration credentials.
) else (
  echo .env already exists, leaving it unchanged.
)
if not exist storage\logs mkdir storage\logs
if not exist storage\cache mkdir storage\cache
if not exist storage\uploads mkdir storage\uploads
if not exist storage\generated-images mkdir storage\generated-images
endlocal
