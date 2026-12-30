@echo off
REM ============================================================
REM  Pimaipi Resepi — jana satu resepi AI
REM  Jadualkan fail ini dengan Windows Task Scheduler.
REM
REM  Tukar PHP_EXE jika laluan PHP anda berbeza.
REM ============================================================

set "PHP_EXE=php"
set "APP_DIR=%~dp0.."

where "%PHP_EXE%" >nul 2>nul
if errorlevel 1 (
    echo [RALAT] PHP tidak ditemui dalam PATH.
    echo Pasang PHP atau ubah PHP_EXE dalam fail ini kepada laluan penuh php.exe.
    exit /b 1
)

"%PHP_EXE%" "%APP_DIR%\ai\generate.php" %*
exit /b %ERRORLEVEL%
