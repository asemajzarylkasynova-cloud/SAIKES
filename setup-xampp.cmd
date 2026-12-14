@echo off
setlocal
if "%XAMPP_HOME%"=="" set "XAMPP_HOME=C:\xampp"
if not exist "%XAMPP_HOME%\php\php.exe" (
 echo XAMPP PHP not found. Set XAMPP_HOME to your XAMPP folder.
 pause
 exit /b 1
)
"%XAMPP_HOME%\php\php.exe" "%~dp0bin\setup-xampp.php"
if errorlevel 1 (
 pause
 exit /b 1
)
echo Open http://localhost/saikes/
pause

