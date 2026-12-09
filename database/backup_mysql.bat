@echo off
REM Script sao luu CSDL MySQL tren WampServer bang mysqldump (Windows)
REM Co the dat lich chay hang ngay trong Windows Task Scheduler

set DB_HOST=localhost
set DB_USER=root
set DB_PASS=
set DB_NAME=fashion_store
set BACKUP_DIR=%~dp0..\backups

if not exist "%BACKUP_DIR%" mkdir "%BACKUP_DIR%"

for /f "tokens=2 delims==" %%I in ('wmic os get localdatetime /value') do set dt=%%I
set STAMP=%dt:~0,8%_%dt:~8,6%
set OUT_FILE=%BACKUP_DIR%\%DB_NAME%_%STAMP%.sql

REM Tim mysqldump trong PATH hoac thu muc WampServer mac dinh
where mysqldump >nul 2>nul
if %errorlevel%==0 (
  set DUMP_BIN=mysqldump
) else (
  for /d %%D in ("C:\wamp64\bin\mysql\mysql*") do set DUMP_BIN=%%D\bin\mysqldump.exe
)

if "%DB_PASS%"=="" (
  "%DUMP_BIN%" -h %DB_HOST% -u %DB_USER% --single-transaction --routines --triggers %DB_NAME% > "%OUT_FILE%"
) else (
  "%DUMP_BIN%" -h %DB_HOST% -u %DB_USER% -p%DB_PASS% --single-transaction --routines --triggers %DB_NAME% > "%OUT_FILE%"
)

if %errorlevel%==0 (
  echo Da sao luu MySQL thanh cong: %OUT_FILE%
) else (
  echo Loi khi chay mysqldump! Hay kiem tra duong dan mysqldump trong WampServer.
)
