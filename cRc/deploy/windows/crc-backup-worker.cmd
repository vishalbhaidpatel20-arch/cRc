@echo off
rem cRc backup queue worker for a Windows dev PC: runs the backups asked for on /db-backup ("Back up now").
rem Separate from crc-worker.cmd because backups use their own queue connection (longer retry_after).
rem Started at logon by the "cRc backup worker" scheduled task (install-tasks.ps1). Output: storage\logs\backup.log.
setlocal
cd /d "%~dp0..\.."
if "%CRC_PHP%"=="" set "CRC_PHP=php"
:loop
"%CRC_PHP%" artisan queue:work db-backup --queue=backups --tries=1 --timeout=960 --sleep=5 --max-time=3600 >> "storage\logs\backup.log" 2>&1
timeout /t 5 /nobreak > nul
goto loop
