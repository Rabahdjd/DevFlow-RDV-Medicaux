@echo off
setlocal
set BACKUP_DIR=backups
if not exist "%BACKUP_DIR%" mkdir "%BACKUP_DIR%"
for /f %%a in ('powershell -Command "Get-Date -Format yyyyMMdd_HHmmss"') do set TIMESTAMP=%%a
set OUTFILE=%BACKUP_DIR%\backup_cabinet_medical_%TIMESTAMP%.sql
echo Sauvegarde de devflow_db...
docker exec devflow_db mysqldump --no-tablespaces -ucabinet_user -pcabinet_pass cabinet_medical > "%OUTFILE%"
if %ERRORLEVEL% EQU 0 (echo Sauvegarde terminee : %OUTFILE%) else (echo Echec de la sauvegarde.)
