@echo off
cd /d "%~dp0"
set PORT=8080
netstat -ano | findstr /R /C:":8080 .*LISTENING" >nul
if %errorlevel%==0 set PORT=8081
set MSU_PORT=%PORT%
echo Starting MSU Curriculum Search on port %PORT%...
where py >nul 2>nul
if %errorlevel%==0 (
  start "" cmd /c "timeout /t 2 >nul & start http://127.0.0.1:%PORT%"
  py server.py
) else (
  where python >nul 2>nul
  if %errorlevel%==0 (
    start "" cmd /c "timeout /t 2 >nul & start http://127.0.0.1:%PORT%"
    python server.py
  ) else (
    echo Python was not found. Install Python 3 to run the local Excel reader.
    pause
  )
)
